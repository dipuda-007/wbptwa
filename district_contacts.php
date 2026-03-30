<?php
$siteTitle = "District Contacts - West Bengal Private Tutor's Welfare Association";
@include_once __DIR__ . '/includes/db.php';
if (!function_exists('db')) {
  // show a simple page with header if DB helper missing
  ?><!doctype html>
  <html><head><meta charset="utf-8"><title>Missing DB</title></head><body>
  <p>Database helper missing.</p>
  <p><a href="index.php">Back</a></p>
  </body></html><?php
  exit;
}
$pdo = db();
$district = trim((string)($_GET['district'] ?? ''));
$results = [];
if ($district !== '') {
  try {
    $stmt = $pdo->prepare('SELECT id, name, contact, district FROM district_contacts WHERE district = ? ORDER BY name ASC');
    $stmt->execute([$district]);
    $results = $stmt->fetchAll();
  } catch (Exception $e) {
    $results = [];
  }
}
?>
<!doctype html>
<html lang="bn">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($siteTitle); ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/header.php'; ?>
  <main class="container" style="margin-top:20px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
      <div>
        <h2>District Contacts</h2>
        <p class="muted">Showing registered members for: <strong><?php echo htmlspecialchars($district ?: '—'); ?></strong></p>
      </div>
      <div>
        <a class="btn" href="index.php">Back to Home</a>
      </div>
    </div>

    <?php if ($district === ''): ?>
      <div style="padding:12px;background:#fff;border:1px solid #eee;border-radius:8px;">No district specified. Please go back and choose a district.</div>
    <?php else: ?>
      <?php if (empty($results)): ?>
        <div style="padding:12px;background:#fff;border:1px solid #eee;border-radius:8px;">No contacts found for this district.</div>
      <?php else: ?>
        <div style="background:#fff;border:1px solid #e6eefc;border-radius:8px;padding:12px;">
          <table style="width:100%;border-collapse:collapse">
            <thead>
              <tr style="text-align:left;border-bottom:1px solid #eee">
                <th style="padding:8px">Name</th>
                <th style="padding:8px">Contact</th>
              </tr>
            </thead>
            <tbody>
            <?php foreach ($results as $row): ?>
              <tr>
                <td style="padding:8px;border-bottom:1px solid #f4f6fb"><?php echo htmlspecialchars($row['name'] ?? ''); ?></td>
                <td style="padding:8px;border-bottom:1px solid #f4f6fb"><?php echo htmlspecialchars($row['contact'] ?? ''); ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </main>
  <script src="assets/js/main.js"></script>
</body>
</html>
