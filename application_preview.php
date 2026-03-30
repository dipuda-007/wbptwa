<?php
session_start();
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
@include_once __DIR__ . '/includes/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { echo 'Invalid preview id.'; exit; }

if (!function_exists('db')) { echo 'DB not available.'; exit; }
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM applications WHERE applicationid = ? LIMIT 1');
$stmt->execute([$id]);
$app = $stmt->fetch();
if (!$app) { echo 'Application not found.'; exit; }

$needsRenew = false;
$validUntil = '';
if (!empty($app['created_at'])) {
  $createdTs = strtotime($app['created_at']);
  if ($createdTs) {
    $validTs = strtotime('+730 days', $createdTs);
    $validUntil = date('d-m-Y', $validTs);
    $needsRenew = time() > $validTs;
  }
}
$isPaid = (!empty($app['payment_success']) && (int)$app['payment_success'] === 1) || (strtolower((string)($app['status'] ?? '')) === 'paid');
$actionLabel = $needsRenew ? 'Renew Application' : ($isPaid ? 'Paid' : 'Pay');
$actionDisabled = (!$needsRenew && $isPaid) ? 'disabled' : '';

$siteTitle = 'Application Preview';
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Application Preview</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .preview-card{max-width:900px;margin:28px auto;padding:24px;background:#fff;border-radius:12px;border:1px solid #eef5ff}
    .preview-grid{display:grid;grid-template-columns:1fr 300px;gap:18px}
    .preview-grid img{width:100%;height:auto;border-radius:8px}
    .field{margin-bottom:10px}
    .label{font-weight:700;color:#07304a}
      .preview-actions .btn{ text-decoration:none; display:inline-block; padding:10px 18px; border-radius:8px; box-shadow:0 8px 20px rgba(2,6,23,.06); border:0; font-weight:600 }
      .preview-actions .btn:hover{ transform:translateY(-2px); }
      .preview-actions .btn.edit{ background:#0066ff; color:#fff; }
      .preview-actions .btn.pay{ background:#0a7; color:#fff; }
      .preview-actions .btn.pay[disabled]{ opacity:.7; cursor:not-allowed; pointer-events:none; }
      .validity-note{margin-top:14px;padding:10px 12px;border-radius:8px;background:#f8fbff;border:1px solid #e6eefc;color:#07304a}
  </style>
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>
<div class="container">
  <div class="preview-card">
    <h2>Application Preview</h2>
    <div class="preview-grid">
      <div>
        <div class="field"><div class="label">Registration ID</div><div><?=htmlspecialchars($app['registrationid'] ?? '')?></div></div>
        <div class="field"><div class="label">Name</div><div><?=htmlspecialchars($app['name'] ?? '')?></div></div>
        <div class="field"><div class="label">Father's Name</div><div><?=htmlspecialchars($app['fname'] ?? '')?></div></div>
        <div class="field"><div class="label">Sex</div><div><?=htmlspecialchars($app['sex'] ?? '')?></div></div>
        <div class="field"><div class="label">Address</div><div><?=nl2br(htmlspecialchars($app['address'] ?? ''))?></div></div>
        <div class="field"><div class="label">Coaching Centre</div><div><?=nl2br(htmlspecialchars($app['coachingcenter'] ?? ''))?></div></div>
        <div class="field"><div class="label">Block</div><div><?=htmlspecialchars($app['block'] ?? '')?></div></div>
        <div class="field"><div class="label">Unit</div><div><?=htmlspecialchars($app['unit'] ?? '')?></div></div>
        <div class="field"><div class="label">DOB</div><div><?=htmlspecialchars($app['dob'] ?? '')?></div></div>
        <div class="field"><div class="label">Qualification</div><div><?=htmlspecialchars($app['qualification'] ?? '')?></div></div>
        <div class="field"><div class="label">Subject</div><div><?=htmlspecialchars($app['subject'] ?? '')?></div></div>
        <div class="field"><div class="label">Mobile</div><div><?=htmlspecialchars($app['mobile'] ?? '')?></div></div>
        <div class="field"><div class="label">Email</div><div><?=htmlspecialchars($app['email'] ?? '')?></div></div>
        <?php if ($validUntil): ?>
          <div class="validity-note">
            <strong>Valid Until:</strong> <?=htmlspecialchars($validUntil)?>
            <?php if ($needsRenew): ?>
              <span style="color:#b91c1c;font-weight:700;display:block;margin-top:4px;">Application expired. Renewal payment is required.</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <div>
        <div class="field"><div class="label">Photo</div>
        <?php if (!empty($app['photo']) && is_file(__DIR__ . '/' . $app['photo'])): ?>
          <img src="<?=htmlspecialchars($app['photo'])?>" alt="Photo">
        <?php else: ?>
          <div style="width:100%;height:220px;border:1px dashed #e6eefc;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#6b7280">No photo uploaded</div>
        <?php endif; ?>
        </div>
        <div class="field"><div class="label">Aadhar</div>
        <?php if (!empty($app['aadharcard']) && is_file(__DIR__ . '/' . $app['aadharcard'])): ?>
          <img src="<?=htmlspecialchars($app['aadharcard'])?>" alt="Aadhar">
        <?php else: ?>
          <div style="width:100%;height:140px;border:1px dashed #e6eefc;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#6b7280">No aadhar uploaded</div>
        <?php endif; ?>
        </div>
      </div>
    </div>
      <div class="preview-actions" style="margin-top:18px;text-align:center">
        <a href="application_update.php?id=<?= (int)$app['applicationid'] ?>" class="btn edit" style="margin-right:12px">Edit</a>
        <?php if (!$needsRenew): ?>
          <?php if ($isPaid): ?>
            <span class="btn" style="background:#0a7;padding:10px 18px;border-radius:8px;color:#fff;font-weight:600;">Paid — ID will be delivered after payment</span>
          <?php else: ?>
            <a href="#" class="btn pay" data-appid="<?= (int)$app['applicationid'] ?>" style="background:#0a7;padding:10px 18px;border-radius:8px;color:#fff;font-weight:600;">Pay</a>
          <?php endif; ?>
        <?php else: ?>
          <a href="#" class="btn pay renew-pay" data-appid="<?= (int)$app['applicationid'] ?>" style="background:#f39c12;color:#fff;padding:10px 18px;border-radius:8px;font-weight:600;">Renew Application</a>
        <?php endif; ?>
      </div>
      <script>
      (function(){
        var payBtn = document.querySelector('.btn.pay');
        if (!payBtn) return;
        if (payBtn.disabled) return;
        payBtn.addEventListener('click', function(){
          var appId = this.dataset.appid;
          // Create a server-side payment link using configured API key/secret
          fetch('create_payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(appId)
          }).then(function(resp){ return resp.json(); }).then(function(j){
            if (!j || !j.ok) {
              try { console.error('create_payment response:', JSON.stringify(j, null, 2)); } catch(e){ console.error('create_payment response (raw):', j); }
              var detail = j && j.detail ? JSON.stringify(j.detail, null, 2) : '';
              alert('Payment creation failed: ' + (j && j.error ? j.error : 'unknown') + '\n' + detail);
              return;
            }
            // navigate to the payment URL in same tab so gateway flow proceeds
            window.location.href = j.url;
          }).catch(function(err){ console.error(err); alert('Payment creation error'); });
        });
      })();
      </script>
        <!-- Manual download option removed: ID is delivered automatically after payment -->
  </div>
</div>
<script src="assets/js/main.js"></script>
<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
