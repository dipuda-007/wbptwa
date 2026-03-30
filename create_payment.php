<?php
// Create a Razorpay Payment Link for an application using API key/secret.
// Expects POST or GET param: id (application id)
header('Content-Type: application/json');
@include_once __DIR__ . '/payment_config.php';
@include_once __DIR__ . '/includes/db.php';
if (!function_exists('db')) { echo json_encode(['ok'=>0,'error'=>'db missing']); exit; }

$id = isset($_REQUEST['id']) ? (int)$_REQUEST['id'] : 0;
if ($id <= 0) { echo json_encode(['ok'=>0,'error'=>'missing id']); exit; }

if (empty($RAZORPAY_KEY) || empty($RAZORPAY_SECRET)) {
  echo json_encode(['ok'=>0,'error'=>'payment credentials not configured']); exit;
}

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM applications WHERE applicationid = ? LIMIT 1');
$stmt->execute([$id]);
$app = $stmt->fetch();
if (!$app) { echo json_encode(['ok'=>0,'error'=>'application not found']); exit; }

// Build callback URL so gateway can redirect back (best-effort)
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$dir = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$callback = $scheme . '://' . $host . $dir . '/idcard.php?id=' . $id . '&paid=1';

// Prepare payload for Payment Links API
$amount = isset($PAYMENT_AMOUNT) ? (int)$PAYMENT_AMOUNT : 10000;
$payload = [
  'amount' => $amount,
  'currency' => $PAYMENT_CURRENCY ?? 'INR',
  'accept_partial' => false,
  'description' => $PAYMENT_DESCRIPTION ?? 'Application fee',
  'customer' => [
    'name' => $app['name'] ?? '',
    'email' => $app['email'] ?? '',
    'contact' => $app['mobile'] ?? ''
  ],
  'notify' => ['sms' => false, 'email' => true],
  'callback_url' => $callback,
  'callback_method' => 'get',
  'reference_id' => 'app_' . $id,
  'notes' => ['application_id' => (string)$id]
];
// If we already saved a payment_link_id for this application, try to reuse it
$existingLinkId = isset($app['payment_link_id']) ? trim($app['payment_link_id']) : '';
if ($existingLinkId !== '') {
  $ch = curl_init('https://api.razorpay.com/v1/payment_links/' . urlencode($existingLinkId));
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_USERPWD, $RAZORPAY_KEY . ':' . $RAZORPAY_SECRET);
  curl_setopt($ch, CURLOPT_HTTPGET, true);
  $resp = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  if ($resp !== false && $code >= 200 && $code < 300) {
    $data = json_decode($resp, true);
    // if link exists and is not paid, return it
    $status = isset($data['status']) ? strtolower($data['status']) : '';
    $url = $data['short_url'] ?? $data['payment_url'] ?? $data['long_url'] ?? null;
    if ($url && $status !== 'paid') {
      echo json_encode(['ok'=>1,'url'=>$url,'detail'=>$data]); exit;
    }
    // otherwise fall through to create a new link
  } else {
    // log lookup failure but continue to create new link
    @file_put_contents(__DIR__ . '/payment_debug.log', date('c') . " LOOKUP_ERROR id={$id} code={$code} resp=" . ($resp?:'') . "\n", FILE_APPEND);
  }
}

// attempt to create a new payment link; if a duplicate reference_id error occurs,
// retry with a timestamped reference_id
$tryReference = 'app_' . $id;
$maxRetries = 2;
$attempt = 0;
while ($attempt < $maxRetries) {
  $attempt++;
  $payload['reference_id'] = $tryReference . ($attempt>1 ? '_' . time() : '');
  $ch = curl_init('https://api.razorpay.com/v1/payment_links');
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_USERPWD, $RAZORPAY_KEY . ':' . $RAZORPAY_SECRET);
  curl_setopt($ch, CURLOPT_POST, true);
  curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
  curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
  $resp = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  if ($resp === false) {
    $err = curl_error($ch); curl_close($ch);
    @file_put_contents(__DIR__ . '/payment_debug.log', date('c') . " CURL_ERROR id={$id} attempt={$attempt} err={$err}\n", FILE_APPEND);
    echo json_encode(['ok'=>0,'error'=>'curl error: '.$err]); exit;
  }
  curl_close($ch);
  $data = json_decode($resp, true);
  if (!is_array($data) || $code < 200 || $code >= 300) {
    @file_put_contents(__DIR__ . '/payment_debug.log', date('c') . " API_ERROR id={$id} attempt={$attempt} code={$code} resp=" . ($resp ?: 'empty') . "\n", FILE_APPEND);
    // if error is duplicate reference_id, retry with new reference
    $errCode = $data['error']['code'] ?? '';
    $errDesc = $data['error']['description'] ?? '';
    if ($errCode === 'BAD_REQUEST_ERROR' && stripos($errDesc, 'reference_id') !== false && $attempt < $maxRetries) {
      continue; // retry with timestamped reference_id
    }
    echo json_encode(['ok'=>0,'error'=>'api error','detail'=>$data]); exit;
  }
  $url = $data['short_url'] ?? $data['payment_url'] ?? $data['long_url'] ?? null;
  if (!$url) { echo json_encode(['ok'=>0,'error'=>'no url returned','detail'=>$data]); exit; }

  // save payment link id to DB for later
  try {
      if (isset($data['id'])) {
      $col = $pdo->prepare("SHOW COLUMNS FROM applications LIKE 'payment_link_id'"); $col->execute();
      if (!$col->fetch()) { $pdo->exec("ALTER TABLE applications ADD COLUMN payment_link_id VARCHAR(128) NULL"); }
      $stmt = $pdo->prepare("UPDATE applications SET payment_link_id = ? WHERE applicationid = ? LIMIT 1");
      $stmt->execute([$data['id'], $id]);
    }
  } catch (Exception $e) { @file_put_contents(__DIR__ . '/payment_debug.log', date('c') . " SAVE_ERROR id={$id} err=" . $e->getMessage() . "\n", FILE_APPEND); }

  echo json_encode(['ok'=>1,'url'=>$url,'detail'=>$data]); exit;
}
if (!$url) { echo json_encode(['ok'=>0,'error'=>'no url returned','detail'=>$data]); exit; }

// Optionally save payment link id to DB for later reconciliation
try {
  if (isset($data['id'])) {
    $stmt = $pdo->prepare("UPDATE applications SET payment_link_id = ? WHERE applicationid = ? LIMIT 1");
    // add column if missing
    $col = $pdo->prepare("SHOW COLUMNS FROM applications LIKE 'payment_link_id'"); $col->execute();
    if (!$col->fetch()) { $pdo->exec("ALTER TABLE applications ADD COLUMN payment_link_id VARCHAR(128) NULL"); }
    $stmt->execute([$data['id'], $id]);
  }
} catch (Exception $e) { /* non-fatal */ }

echo json_encode(['ok'=>1,'url'=>$url,'detail'=>$data]);
