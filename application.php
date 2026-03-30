<?php
session_start();
if (empty($_SESSION['user'])) {
  header('Location: login.php');
  exit;
}

@include_once __DIR__ . '/includes/db.php';
if (!function_exists('db')) {
  die('Database helper missing.');
}
$pdo = db();

$username = $_SESSION['user']['username'] ?? '';
$district = $_SESSION['user']['district'] ?? '';
// numeric id from session (logged-in user)
$sessionUserId = $_SESSION['user']['user_id'] ?? null;

$editId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$myinfo = new stdClass();
$myinfo->registrationid = $sessionUserId;
$myinfo->name = '';
$myinfo->fname = '';
$myinfo->sex = '';
$myinfo->address = '';
$myinfo->coachingcenter = '';
$myinfo->district = $district;
$myinfo->block = '';
$myinfo->unit = '';
$myinfo->dob = '';
$myinfo->qualification = '';
$myinfo->subject = '';
$myinfo->mobile = '';
$myinfo->bloodgroup = '';
$myinfo->experience = '';
$myinfo->email = '';
$myinfo->eshramno = '';
$myinfo->aadharno = '';
$myinfo->aadharcard = '';
$myinfo->photo = '';

$flash_msg = '';
$flash_error = '';
  // helper: ensure uploads dir
  $uploadsDir = __DIR__ . '/assets/uploads';
  if (!is_dir($uploadsDir)) mkdir($uploadsDir, 0755, true);

  // fetch numeric user id from district_user (if exists)
  $dbUserId = null;
  $stmtUser = $pdo->prepare('SELECT * FROM district_user WHERE username = ? AND district = ? LIMIT 1');
  $stmtUser->execute([$username, $district]);
  $userRow = $stmtUser->fetch();
  if ($userRow) {
    $dbUserId = $userRow['id'] ?? $userRow['user_id'] ?? null;
  }

  // POST handling
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postEditId = isset($_POST['edit_id']) ? (int)$_POST['edit_id'] : 0;
    // robust upload helper with error reporting
    $allowed = ['jpg','jpeg','png'];
    $uploadPath = [];
    $uploadErrors = [];
    $maxSize = 5 * 1024 * 1024; // 5MB
    $handleUpload = function($fileField, $prefix) use ($uploadsDir, $username, $allowed, $maxSize, &$uploadPath, &$uploadErrors) {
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
      if (!is_dir($uploadsDir)) {
        if (!mkdir($uploadsDir, 0755, true) && !is_dir($uploadsDir)) { $uploadErrors[] = "failed to create uploads directory"; return null; }
      }
      if (!is_writable($uploadsDir)) {
        @chmod($uploadsDir, 0777);
        if (!is_writable($uploadsDir)) { $uploadErrors[] = "uploads directory not writable"; return null; }
      }
      if (move_uploaded_file($file['tmp_name'], $path)) {
        $rel = 'assets/uploads/' . $name;
        $uploadPath[$fileField] = $rel;
        return $rel;
      }
      $uploadErrors[] = "$fileField: failed to move uploaded file";
      return null;
    };

    $photo = $handleUpload('photo', 'photo');
    $aadhar_photo = $handleUpload('aadhar_photo', 'aadhar');

    // if upload errors occurred, show them and do not save
    if (!empty($uploadErrors)) {
      $flash_error = implode('. ', $uploadErrors);
      // don't proceed with DB save; render form with error
    } else {

      // if uploads exist, update district_user so profile shows images immediately
      // but only update columns that actually exist in the table to avoid SQL errors
      $updates = [];
      $params = [];
      // fetch district_user columns once
      $existingCols = [];
      try {
        $colStmt = $pdo->query("DESCRIBE district_user");
        $cols = $colStmt->fetchAll(PDO::FETCH_COLUMN);
        if (is_array($cols)) $existingCols = $cols;
      } catch (Exception $e) {
        // ignore; we'll simply avoid updating if schema can't be read
        $existingCols = [];
      }
      if ($photo && in_array('photo', $existingCols)) { $updates[] = "`photo` = ?"; $params[] = $photo; }
      if ($aadhar_photo && in_array('aadharcard', $existingCols)) { $updates[] = "`aadharcard` = ?"; $params[] = $aadhar_photo; }
      if (!empty($updates) && $username !== '' && $district !== '') {
        $sql = 'UPDATE district_user SET ' . implode(', ', $updates) . ' WHERE username = ? AND district = ? LIMIT 1';
        $params[] = $username; $params[] = $district;
        $stmtUp = $pdo->prepare($sql);
        $stmtUp->execute($params);
      }

      // ensure applications table exists
      $pdo->exec("CREATE TABLE IF NOT EXISTS `applications` (
      `applicationid` INT UNSIGNED NOT NULL AUTO_INCREMENT,
      `district` VARCHAR(191) NOT NULL,
      `registrationid` VARCHAR(191) DEFAULT NULL,
      `name` VARCHAR(255) DEFAULT NULL,
      `fname` VARCHAR(255) DEFAULT NULL,
      `sex` VARCHAR(10) DEFAULT NULL,
      `address` TEXT DEFAULT NULL,
      `coachingcenter` TEXT DEFAULT NULL,
      `block` VARCHAR(255) DEFAULT NULL,
      `unit` VARCHAR(255) DEFAULT NULL,
      `dob` DATE DEFAULT NULL,
      `qualification` VARCHAR(255) DEFAULT NULL,
      `subject` VARCHAR(255) DEFAULT NULL,
      `mobile` VARCHAR(50) DEFAULT NULL,
      `bloodgroup` VARCHAR(20) DEFAULT NULL,
      `experience` VARCHAR(50) DEFAULT NULL,
      `email` VARCHAR(255) DEFAULT NULL,
      `eshramno` VARCHAR(100) DEFAULT NULL,
      `aadharno` VARCHAR(100) DEFAULT NULL,
      `aadharcard` VARCHAR(255) DEFAULT NULL,
      `photo` VARCHAR(255) DEFAULT NULL,
      `payment_link_id` VARCHAR(128) DEFAULT NULL,
      `payment_success` TINYINT(1) DEFAULT 0,
      `status` VARCHAR(50) DEFAULT 'pending',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`applicationid`),
      INDEX `idx_registration_district` (`registrationid`, `district`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // prepare fields
    $fields = [
      // prefer session user id, then POST value
      'registrationid' => $sessionUserId ?: ($_POST['registrationid'] ?? ''),
      'name' => $_POST['name'] ?? '',
      'fname' => $_POST['fname'] ?? '',
      'sex' => $_POST['sex'] ?? '',
      'address' => $_POST['address'] ?? '',
      'coachingcenter' => $_POST['coachingcenter'] ?? '',
      'block' => $_POST['block'] ?? '',
      'unit' => $_POST['unit'] ?? '',
      'dob' => $_POST['dob'] ?? '',
      'qualification' => $_POST['qualification'] ?? '',
      'subject' => $_POST['subject'] ?? '',
      'mobile' => $_POST['mobile'] ?? '',
      'bloodgroup' => $_POST['bloodgroup'] ?? '',
      'experience' => $_POST['experience'] ?? '',
      'email' => $_POST['email'] ?? '',
      'eshramno' => $_POST['eshramno'] ?? '',
      'aadharno' => $_POST['aadharno'] ?? '',
    ];

    if ($photo) $fields['photo'] = $photo;
    if ($aadhar_photo) $fields['aadharcard'] = $aadhar_photo;

    // preserve existing image paths if no new upload
    if (!$photo && $userRow && !empty($userRow['photo'])) $fields['photo'] = $userRow['photo'];
    if (!$aadhar_photo && $userRow && !empty($userRow['aadharcard'])) $fields['aadharcard'] = $userRow['aadharcard'];

    // If an edit id was provided in the form, update that application (and ensure it belongs to current user)
    if ($postEditId > 0) {
      // verify ownership
      $vstmt = $pdo->prepare('SELECT applicationid FROM applications WHERE applicationid = ? AND registrationid = ? AND district = ? LIMIT 1');
      $vstmt->execute([$postEditId, $sessionUserId, $district]);
      $vrow = $vstmt->fetch();
      if ($vrow) {
        $set = []; $params = [];
        foreach ($fields as $c => $v) { $set[] = "`$c` = ?"; $params[] = $v; }
        $params[] = $postEditId;
        $sql = 'UPDATE applications SET ' . implode(', ', $set) . ' WHERE applicationid = ? LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $appId = $postEditId;
        $flash_msg = 'Successfully updated. (id=' . (int)$appId . ')';
      } else {
        $flash_error = 'Invalid application for editing.';
      }
    } else {
      // Always create a new application for new registrations
      $insertFields = $fields;
      unset($insertFields['registrationid']);
      $cols = array_keys($insertFields);
      $place = array_fill(0, count($cols), '?');
      $sql = 'INSERT INTO applications (registrationid,district,' . implode(',', $cols) . ') VALUES (?,?,' . implode(',', $place) . ')';
      $params = array_merge([$sessionUserId, $district], array_values($insertFields));
      $stmt = $pdo->prepare($sql);
      $stmt->execute($params);
      $appId = $pdo->lastInsertId();
        // Generate registration id in format: WB/<logged-in-username>/<6-digit-random>
        $userForReg = trim((string)$username);
        if ($userForReg === '') $userForReg = 'unknown';
        $userForReg = strtoupper(preg_replace('/[^A-Za-z0-9_\-\.]/', '', $userForReg));

        $maxAttempts = 6;
        $reg = '';
        for ($i = 0; $i < $maxAttempts; $i++) {
          $rand = str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
          $candidate = 'WB/' . $userForReg . '/' . $rand;
          $check = $pdo->prepare('SELECT COUNT(*) AS cnt FROM applications WHERE registrationid = ? LIMIT 1');
          $check->execute([$candidate]);
          $c = (int)$check->fetchColumn();
          if ($c === 0) { $reg = $candidate; break; }
        }
        if ($reg === '') {
          // fallback: use app id to guarantee uniqueness
          $reg = 'WB/' . $userForReg . '/' . str_pad((string)$appId, 6, '0', STR_PAD_LEFT);
        }
        $u = $pdo->prepare('UPDATE applications SET registrationid = ? WHERE applicationid = ? LIMIT 1');
        $u->execute([$reg, $appId]);
      $flash_msg = 'Successfully saved. (id=' . (int)$appId . ')';
      // ensure $fields reflect saved registrationid for immediate preview/edit
      $fields['registrationid'] = $reg;
    }

      // on preview, redirect there
      if (isset($_POST['preview'])) {
        header('Location: application_preview.php?id=' . (int)$appId);
        exit;
      }

      // otherwise reload to show saved data and include id so registrationid appears
      header('Location: application.php?id=' . (int)$appId . '&success=1');
      exit;
    }

  // load district_user and application to populate form
  if ($userRow) {
    // fill myinfo from district_user
    foreach ($userRow as $k => $v) { $myinfo->$k = $v; }
    // if no application registrationid yet, show the numeric user id (prefer session id)
    if (empty($myinfo->registrationid)) {
      if (!empty($sessionUserId)) {
        $myinfo->registrationid = $sessionUserId;
      } elseif (!empty($dbUserId)) {
        $myinfo->registrationid = $dbUserId;
      }
    }
  }

  // load application: prefer explicit ?id= for editing, otherwise fallback to latest by username/district
  $appData = false;
  if ($editId > 0) {
    $s = $pdo->prepare('SELECT * FROM applications WHERE applicationid = ? AND registrationid = ? AND district = ? LIMIT 1');
    $s->execute([$editId, $sessionUserId, $district]);
    $appData = $s->fetch();
  }
  if (!$appData) {
    $stmtApp = $pdo->prepare('SELECT * FROM applications WHERE registrationid = ? AND district = ? ORDER BY applicationid DESC LIMIT 1');
    $stmtApp->execute([$sessionUserId, $district]);
    $appData = $stmtApp->fetch();
  }
  if ($appData) {
    foreach ($appData as $k => $v) { $myinfo->$k = $v; }
    // ensure id and registrationid are explicitly set on the object
    if (isset($appData['applicationid'])) $myinfo->id = $appData['applicationid'];
    if (isset($appData['registrationid'])) $myinfo->registrationid = $appData['registrationid'];
    // if registrationid missing, set to session id or db id (if available) and persist
    if (empty($myinfo->registrationid) && isset($appData['applicationid'])) {
      $setReg = null;
      if (!empty($sessionUserId)) $setReg = $sessionUserId;
      elseif (!empty($dbUserId)) $setReg = $dbUserId;
      if ($setReg) {
        $myinfo->registrationid = $setReg;
        try {
          $upd = $pdo->prepare('UPDATE applications SET registrationid = ? WHERE applicationid = ? LIMIT 1');
          $upd->execute([$setReg, $appData['applicationid']]);
        } catch (Exception $e) {
          // ignore persistence errors
        }
      }
    }
  }

  // Final fallback: if still empty, use session user id so the form shows something
  if (empty($myinfo->registrationid)) {
    if (!empty($sessionUserId)) $myinfo->registrationid = $sessionUserId;
    elseif (!empty($dbUserId)) $myinfo->registrationid = $dbUserId;
  }

}

// Render HTML
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>WBPTWA - Application</title>
  <?php $base = dirname($_SERVER['SCRIPT_NAME']); if ($base=='/'|| $base=='\\') $base = ''; ?>
  <link rel="stylesheet" href="<?= $base ?>/assets/css/style.css">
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
    <h3>Application Form</h3>
    <?php if ($flash_msg): ?>
      <div class="note ok"><?=htmlspecialchars($flash_msg)?></div>
    <?php endif; ?>
    <?php if ($flash_error): ?>
      <div class="note err"><?=htmlspecialchars($flash_error)?></div>
    <?php endif; ?>

    <?php if (isset($_GET['debug'])): ?>
      <div style="background:#fff7cc;padding:10px;border:1px solid #ffe58f;margin-bottom:12px;white-space:pre-wrap;font-family:monospace;font-size:13px">
        Debug:
        sessionUserId: <?=htmlspecialchars((string)$sessionUserId)?>
        \ndbUserRow: <?=htmlspecialchars(print_r($userRow, true))?>
        \nappData: <?=htmlspecialchars(print_r($appData, true))?>
        \nmyinfo->registrationid: <?=htmlspecialchars((string)($myinfo->registrationid ?? ''))?>
      </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <?php if (!empty($myinfo->id)): ?><input type="hidden" name="edit_id" value="<?= (int)$myinfo->id ?>"><?php endif; ?>

      <div class="row">
          <div class="col">
            <label>Registration ID</label>
            <input name="registrationid" value="<?=htmlspecialchars($myinfo->registrationid ?? ' ' . $sessionUserId)?>" readonly>
          </div>
        <div class="col">
          <label>Private Tutor's Name</label>
          <input name="name" placeholder="Name" value="<?=htmlspecialchars($myinfo->name ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Father's Name</label>
          <input name="fname" placeholder="Father Name" value="<?=htmlspecialchars($myinfo->fname ?? '')?>">
        </div>
        <div class="col">
          <label>Sex</label>
          <select name="sex">
            <option value="male" <?=isset($myinfo->sex) && strtolower($myinfo->sex)==='male' ? 'selected' : ''?>>Male</option>
            <option value="female" <?=isset($myinfo->sex) && strtolower($myinfo->sex)==='female' ? 'selected' : ''?>>Female</option>
          </select>
        </div>
      </div>

      <label>Permanent Address</label>
      <textarea name="address"><?=htmlspecialchars($myinfo->address ?? '')?></textarea>

      <label>Coaching Centre</label>
      <textarea name="coachingcenter"><?=htmlspecialchars($myinfo->coachingcenter ?? '')?></textarea>

      <div class="row">
        <div class="col">
          <label>Block</label>
          <input name="block" value="<?=htmlspecialchars($myinfo->block ?? '')?>">
        </div>
        <div class="col">
          <label>Unit</label>
          <input name="unit" value="<?=htmlspecialchars($myinfo->unit ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>DOB</label>
          <input type="date" name="dob" value="<?=htmlspecialchars($myinfo->dob ?? '')?>">
        </div>
        <div class="col">
          <label>Qualification</label>
          <input name="qualification" value="<?=htmlspecialchars($myinfo->qualification ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Subject/Group</label>
          <input name="subject" value="<?=htmlspecialchars($myinfo->subject ?? '')?>">
        </div>
        <div class="col">
          <label>Mobile/Whatsapp</label>
          <input name="mobile" value="<?=htmlspecialchars($myinfo->mobile ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Blood Group</label>
          <input name="bloodgroup" value="<?=htmlspecialchars($myinfo->bloodgroup ?? '')?>">
        </div>
        <div class="col">
          <label>Experience</label>
          <input name="experience" value="<?=htmlspecialchars($myinfo->experience ?? '')?>">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Email</label>
          <input name="email" value="<?=htmlspecialchars($myinfo->email ?? '')?>">
        </div>
        <div class="col">
          <label>E-SHRAM (UAN)</label>
          <input name="eshramno" value="<?=htmlspecialchars($myinfo->eshramno ?? '')?>">
        </div>
      </div>

      <div style="margin-top:12px;display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap">
        <div>
          <label>Photo</label><br>
          <?php
            $photoFull = !empty($myinfo->photo) ? __DIR__ . '/' . ltrim($myinfo->photo, '/\\') : '';
            if ($photoFull && is_file($photoFull)):
          ?>
            <img src="<?=htmlspecialchars($myinfo->photo)?>" alt="photo">
          <?php else: ?>
            <div style="width:140px;height:100px;border:1px dashed #e6eefc;display:flex;align-items:center;justify-content:center;color:#6b7280">No image</div>
          <?php endif; ?>
          <div style="margin-top:6px"><input type="file" name="photo"></div>
        </div>

        <div>
          <label>Aadhar</label><br>
          <?php
            $aadharFull = !empty($myinfo->aadharcard) ? __DIR__ . '/' . ltrim($myinfo->aadharcard, '/\\') : '';
            if ($aadharFull && is_file($aadharFull)):
          ?>
            <img src="<?=htmlspecialchars($myinfo->aadharcard)?>" alt="aadhar">
          <?php else: ?>
            <div style="width:140px;height:100px;border:1px dashed #e6eefc;display:flex;align-items:center;justify-content:center;color:#6b7280">No image</div>
          <?php endif; ?>
          <div style="margin-top:6px"><input type="file" name="aadhar_photo"></div>
        </div>
      </div>

      <div style="margin-top:18px">
        <button type="submit" name="preview" class="btn" style="background:#333">Preview (Save & View)</button>
      </div>

    </form>
  </div>
</div>

<?php if (file_exists(__DIR__ . '/footer.php')) { include __DIR__ . '/footer.php'; } else { ?>
  <footer style="text-align:center;padding:18px;color:#666">&copy; <?=date('Y')?> West Bengal Private Tutor's Welfare Association</footer>
<?php } ?>

</body>
</html>
