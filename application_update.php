<?php
session_start();
if (empty($_SESSION['user'])) { header('Location: login.php'); exit; }
@include_once __DIR__ . '/includes/db.php';
if (!function_exists('db')) { die('DB helper missing.'); }
$pdo = db();

$username = $_SESSION['user']['username'] ?? '';
$district = $_SESSION['user']['district'] ?? '';

$sessionUserId = $_SESSION['user']['user_id'] ?? null;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { echo 'Invalid id.'; exit; }

// fetch application for the current district; applicationid is the edit key
$stmt = $pdo->prepare('SELECT * FROM applications WHERE applicationid = ? AND district = ? LIMIT 1');
$stmt->execute([$id, $district]);
$app = $stmt->fetch();
if (!$app) { echo 'Application not found or access denied.'; exit; }

$flash_msg = '';
$flash_error = '';

// helper: ensure uploads dir
$uploadsDir = __DIR__ . '/assets/uploads';
if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);

// fetch user numeric id if exists
$userId = null;
$u = $pdo->prepare('SELECT * FROM district_user WHERE username = ? AND district = ? LIMIT 1');
$u->execute([$username, $district]);
$userRow = $u->fetch();
if ($userRow) $userId = $userRow['id'] ?? $userRow['user_id'] ?? null;

// upload helper
$allowed = ['jpg','jpeg','png'];
$maxSize = 5 * 1024 * 1024;
$uploadErrors = [];
$handleUpload = function($fileField, $prefix) use ($uploadsDir, $username, $allowed, $maxSize, &$uploadErrors) {
  if (empty($_FILES[$fileField]) || !isset($_FILES[$fileField]['name']) || $_FILES[$fileField]['name']==='') return null;
  $file = $_FILES[$fileField];
  if ($file['error'] === UPLOAD_ERR_NO_FILE) return null;
  if ($file['error'] !== UPLOAD_ERR_OK) { $uploadErrors[] = "$fileField: upload error code {$file['error']}"; return null; }
  if (!is_uploaded_file($file['tmp_name'])) { $uploadErrors[] = "$fileField: temp file missing"; return null; }
  $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
  if (!in_array($ext, $allowed)) { $uploadErrors[] = "$fileField: invalid file type ($ext)"; return null; }
  if ($file['size'] > $maxSize) { $uploadErrors[] = "$fileField: file too large"; return null; }
  $safe = preg_replace('/[^a-z0-9_-]/i','', $username ?: 'user');
  $name = $prefix . '_' . $safe . '_' . time() . '.' . $ext;
  $path = $uploadsDir . DIRECTORY_SEPARATOR . $name;
  if (!is_dir($uploadsDir)) { if (!mkdir($uploadsDir, 0755, true) && !is_dir($uploadsDir)) { $uploadErrors[] = "failed to create uploads directory"; return null; } }
  if (!is_writable($uploadsDir)) { @chmod($uploadsDir, 0777); if (!is_writable($uploadsDir)) { $uploadErrors[] = "uploads directory not writable"; return null; } }
  if (move_uploaded_file($file['tmp_name'], $path)) {
    return 'assets/uploads/' . $name;
  }
  $uploadErrors[] = "$fileField: failed to move uploaded file";
  return null;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $photo = $handleUpload('photo', 'photo');
  $aadhar_photo = $handleUpload('aadhar_photo', 'aadhar');

  if (!empty($uploadErrors)) {
    $flash_error = implode('. ', $uploadErrors);
  } else {
    // build fields to update
    $fields = [
      'name' => $_POST['name'] ?? null,
      'fname' => $_POST['fname'] ?? null,
      'sex' => $_POST['sex'] ?? null,
      'address' => $_POST['address'] ?? null,
      'coachingcenter' => $_POST['coachingcenter'] ?? null,
      'block' => $_POST['block'] ?? null,
      'unit' => $_POST['unit'] ?? null,
      'dob' => $_POST['dob'] ?? null,
      'qualification' => $_POST['qualification'] ?? null,
      'subject' => $_POST['subject'] ?? null,
      'mobile' => $_POST['mobile'] ?? null,
      'bloodgroup' => $_POST['bloodgroup'] ?? null,
      'experience' => $_POST['experience'] ?? null,
      'email' => $_POST['email'] ?? null,
      'eshramno' => $_POST['eshramno'] ?? null,
      'aadharno' => $_POST['aadharno'] ?? null,
    ];
    if ($photo) $fields['photo'] = $photo;
    if ($aadhar_photo) $fields['aadharcard'] = $aadhar_photo;

    // preserve existing image paths if no new upload
    if (!isset($fields['photo']) && !empty($app['photo'])) $fields['photo'] = $app['photo'];
    if (!isset($fields['aadharcard']) && !empty($app['aadharcard'])) $fields['aadharcard'] = $app['aadharcard'];

    // do not overwrite registrationid unless explicitly provided (keep original)
    // but if userRow has numeric id and registrationid empty, keep that numeric id
    if (empty($app['registrationid']) && !empty($userId)) {
      $fields['registrationid'] = $userId;
    }

    // prepare update
    $set = []; $params = [];
    foreach ($fields as $c => $v) { $set[] = "`$c` = ?"; $params[] = $v; }
    $params[] = $id;
    $sql = 'UPDATE applications SET ' . implode(', ', $set) . ' WHERE applicationid = ? LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $flash_msg = 'Application updated.';

    // reload app data
    $r = $pdo->prepare('SELECT * FROM applications WHERE applicationid = ? LIMIT 1');
    $r->execute([$id]);
    $app = $r->fetch();

    if (isset($_POST['preview'])) {
      header('Location: application_preview.php?id=' . (int)$id);
      exit;
    }
  }
}

// render form prefilled from $app
?><!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Application</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    body{font-family:Arial,Helvetica,sans-serif;background:#f6f9ff;color:#0b1220;margin:0}
    .container{max-width:1000px;margin:24px auto;padding:24px}
    .card{background:#fff;border:1px solid #e6eefc;border-radius:12px;padding:20px;box-shadow:0 8px 20px rgba(2,6,23,.04)}
    input,textarea,select{width:100%;padding:10px;margin:6px 0;border:1px solid #e6eefc;border-radius:8px}
    img{max-width:140px;border:1px solid #e6eefc;border-radius:6px}
    .row{display:flex;gap:12px;flex-wrap:wrap}
    .col{flex:1 1 48%}
    .btn{padding:10px 14px;background:#0066ff;color:#fff;border:none;border-radius:8px;cursor:pointer}
    @media(max-width:800px){.col{flex:1 1 100%}}
    .note{padding:10px;border-radius:6px;margin-bottom:12px}
    .note.ok{background:#e6ffed;border:1px solid #c6f6d5;color:#063}
    .note.err{background:#fff1f0;border:1px solid #f5c6cb;color:#7a2a00}
  </style>
</head>
<body>
<?php include __DIR__ . '/header.php'; ?>

<div class="container">
  <div class="card">
    <h3>Edit Application</h3>
    <?php if ($flash_msg): ?><div class="note ok"><?=htmlspecialchars($flash_msg)?></div><?php endif; ?>
    <?php if ($flash_error): ?><div class="note err"><?=htmlspecialchars($flash_error)?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <input type="hidden" name="edit_id" value="<?= (int)$id ?>">

      <div class="row">
        <div class="col">
          <label>Registration ID</label>
          <input name="registrationid" value="<?=htmlspecialchars($app['registrationid'] ?? ($userId ?? ''))?>" readonly>
        </div>
        <div class="col">
          <label>Private Tutor's Name</label>
          <input name="name" placeholder="Name" value="<?=htmlspecialchars($app['name'] ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Father's Name</label>
          <input name="fname" placeholder="Father Name" value="<?=htmlspecialchars($app['fname'] ?? '')?>">
        </div>
        <div class="col">
          <label>Sex</label>
          <select name="sex">
            <option value="male" <?=isset($app['sex']) && strtolower($app['sex'])==='male' ? 'selected' : ''?>>Male</option>
            <option value="female" <?=isset($app['sex']) && strtolower($app['sex'])==='female' ? 'selected' : ''?>>Female</option>
          </select>
        </div>
      </div>

      <label>Permanent Address</label>
      <textarea name="address"><?=htmlspecialchars($app['address'] ?? '')?></textarea>

      <label>Coaching Centre</label>
      <textarea name="coachingcenter"><?=htmlspecialchars($app['coachingcenter'] ?? '')?></textarea>

      <div class="row">
        <div class="col">
          <label>Block</label>
          <input name="block" value="<?=htmlspecialchars($app['block'] ?? '')?>">
        </div>
        <div class="col">
          <label>Unit</label>
          <input name="unit" value="<?=htmlspecialchars($app['unit'] ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>DOB</label>
          <input type="date" name="dob" value="<?=htmlspecialchars($app['dob'] ?? '')?>">
        </div>
        <div class="col">
          <label>Qualification</label>
          <input name="qualification" value="<?=htmlspecialchars($app['qualification'] ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Subject/Group</label>
          <input name="subject" value="<?=htmlspecialchars($app['subject'] ?? '')?>">
        </div>
        <div class="col">
          <label>Mobile/Whatsapp</label>
          <input name="mobile" value="<?=htmlspecialchars($app['mobile'] ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Blood Group</label>
          <input name="bloodgroup" value="<?=htmlspecialchars($app['bloodgroup'] ?? '')?>">
        </div>
        <div class="col">
          <label>Experience</label>
          <input name="experience" value="<?=htmlspecialchars($app['experience'] ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Email</label>
          <input name="email" value="<?=htmlspecialchars($app['email'] ?? '')?>">
        </div>
        <div class="col">
          <label>E-SHRAM (UAN)</label>
          <input name="eshramno" value="<?=htmlspecialchars($app['eshramno'] ?? '')?>">
        </div>
      </div>

      <div style="margin-top:12px;display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap">
        <div>
          <label>Photo</label><br>
          <?php $photoFull = !empty($app['photo']) ? __DIR__ . '/' . ltrim($app['photo'], '/\\') : ''; if ($photoFull && is_file($photoFull)): ?>
            <img src="<?=htmlspecialchars($app['photo'])?>" alt="photo">
          <?php else: ?>
            <div style="width:140px;height:100px;border:1px dashed #e6eefc;display:flex;align-items:center;justify-content:center;color:#6b7280">No image</div>
          <?php endif; ?>
          <div style="margin-top:6px"><input type="file" name="photo"></div>
        </div>

        <div>
          <label>Aadhar</label><br>
          <?php $aadharFull = !empty($app['aadharcard']) ? __DIR__ . '/' . ltrim($app['aadharcard'], '/\\') : ''; if ($aadharFull && is_file($aadharFull)): ?>
            <img src="<?=htmlspecialchars($app['aadharcard'])?>" alt="aadhar">
          <?php else: ?>
            <div style="width:140px;height:100px;border:1px dashed #e6eefc;display:flex;align-items:center;justify-content:center;color:#6b7280">No image</div>
          <?php endif; ?>
          <div style="margin-top:6px"><input type="file" name="aadhar_photo"></div>
        </div>
      </div>

      <div style="margin-top:18px">
        <button type="submit" name="preview" class="btn" style="background:#333">Preview (Save & View)</button>
        <button type="submit" class="btn">Save</button>
      </div>

    </form>
  </div>
</div>

<?php if (file_exists(__DIR__ . '/footer.php')) { include __DIR__ . '/footer.php'; } else { ?>
  <footer style="text-align:center;padding:18px;color:#666">&copy; <?=date('Y')?> West Bengal Private Tutor's Welfare Association</footer>
<?php } ?>

</body>
</html>
