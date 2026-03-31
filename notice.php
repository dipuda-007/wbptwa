<?php
session_start();
$siteTitle = "Notices - West Bengal Private Tutor's Welfare Association";
require_once __DIR__ . '/includes/db.php';

$pdo = db();
$msg = '';

// Handle form submission restricted to logged-in users only
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user'])) {
    $description = trim($_POST['description'] ?? '');
    
    // File upload logic
    $photoPath = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/assets/uploads/notices/';
        // Create directory if not exists
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $filename = time() . '_' . basename($_FILES['photo']['name']);
        $targetFile = $uploadDir . $filename;
        
        // Basic image info validation
        $check = getimagesize($_FILES['photo']['tmp_name']);
        if ($check !== false) {
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFile)) {
                $photoPath = 'assets/uploads/notices/' . $filename;
            } else {
                $msg = "Error uploading photo.";
            }
        } else {
            $msg = "Uploaded file is not a valid image.";
        }
    }
    
    if (empty($msg)) {
        if ($description !== '' || $photoPath !== '') {
            $stmt = $pdo->prepare("INSERT INTO notices (description, photo, created_by) VALUES (?, ?, ?)");
            $createdBy = $_SESSION['user']['username'] ?? 'User';
            if ($stmt->execute([$description, $photoPath, $createdBy])) {
                $msg = "Notice posted successfully!";
            } else {
                $msg = "Database error: Could not save the notice.";
            }
        } else {
            $msg = "Please provide a description or upload a photo to post.";
        }
    }
}

// Fetch all notices for viewing (accessible to both logged in and out users)
// Will error gracefully or catch exception if notices table is not yet created.
$notices = [];
try {
    $stmt = $pdo->query("SELECT * FROM notices ORDER BY created_at DESC");
    $notices = $stmt->fetchAll();
} catch (PDOException $e) {
    if (!isset($_SESSION['user'])) {
        $msg = "No notices yet or database table not generated.";
    } else {
        $msg = "Please run the create_notices_table.sql migration in your database first!";
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $siteTitle; ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .notice-board { margin: 2rem auto; max-width: 800px; }
    .notice-board h2 { margin-bottom: 1.5rem; text-align: center; }
    .notice-card { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 2rem; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.05); }
    .notice-card img { max-width: 100%; border-radius: 6px; margin-bottom: 1rem; display: block; height: auto; }
    .notice-meta { font-size: 0.85rem; color: #777; margin-bottom: 1rem; border-bottom: 1px solid #f0f0f0; padding-bottom: 0.75rem; }
    .notice-body { font-size: 1rem; color: #333; line-height: 1.6; }
    
    .notice-form-card { background: #f8f9fa; padding: 2rem; border-radius: 8px; margin-bottom: 3rem; border: 1px solid #e9ecef; }
    .notice-form-card h3 { margin-top: 0; margin-bottom: 1rem; }
    .notice-form-card textarea { width: 100%; min-height: 120px; margin-bottom: 1rem; padding: 0.75rem; border: 1px solid #ced4da; border-radius: 4px; font-family: inherit; }
    .notice-form-card input[type="file"] { margin-bottom: 1.5rem; display: block; }
    
    .msg-note { background: #e3f2fd; color: #0d47a1; padding: 12px; margin-bottom: 1.5rem; border-radius: 4px; border: 1px solid #bbdefb; }
  </style>
</head>
<body>
  <?php include __DIR__ . '/header.php'; ?>

  <main class="container">
    <section class="notice-board">
        <h2>Notice & News Board</h2>
        
        <?php if ($msg): ?>
            <div class="msg-note">
                <?php echo htmlspecialchars($msg); ?>
            </div>
        <?php endif; ?>

        <!-- Only log-in users can see the Post Notice form -->
        <?php if (isset($_SESSION['user'])): ?>
            <div class="notice-form-card">
                <h3>Post a New Notice</h3>
                <form action="notice.php" method="POST" enctype="multipart/form-data">
                    <textarea name="description" placeholder="Write the notice description/news details here..."></textarea>
                    
                    <label style="font-weight: 500; display: block; margin-bottom: 0.5rem;">Upload Photo (Optional):</label>
                    <input type="file" name="photo" accept="image/*">
                    
                    <button type="submit" class="btn primary">Post Notice</button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Everyone can view the Notice/News list -->
        <div class="notices-list">
            <?php if (count($notices) > 0): ?>
                <?php foreach ($notices as $notice): ?>
                    <div class="notice-card">
                        <div class="notice-meta">
                            Posted by <strong><?php echo htmlspecialchars($notice['created_by']); ?></strong> 
                            on <?php echo date('d M Y, h:i A', strtotime($notice['created_at'])); ?>
                        </div>
                        <?php if (!empty($notice['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($notice['photo']); ?>" alt="Notice Image">
                        <?php endif; ?>
                        <?php if (!empty($notice['description'])): ?>
                            <div class="notice-body">
                                <?php echo nl2br(htmlspecialchars($notice['description'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="notice-card">
                    <p style="text-align: center; color: #666; margin: 0;">No notices or news available at the moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
  </main>

  <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>