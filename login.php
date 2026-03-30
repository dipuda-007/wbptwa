<?php
session_start();
$siteTitle = "West Bengal Private Tutor's Welfare Association";
@include_once __DIR__ . '/includes/db.php';

// Restore district_user authentication: username + district, plain password (no hashing per site requirement)
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $district = $_POST['district'] ?? '';
  $username = $_POST['userid'] ?? $_POST['username'] ?? '';
  $password = $_POST['password'] ?? '';

  if ($district === '' || $username === '' || $password === '') {
    $msg = 'Please fill all fields.';
  } else {
    if (function_exists('db')) {
      try {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT * FROM district_user WHERE username = ? AND district = ? LIMIT 1');
        $stmt->execute([$username, $district]);
        $row = $stmt->fetch();
        if ($row && (isset($row['password']) ? $row['password'] === $password : (isset($row['pass']) ? $row['pass'] === $password : false))) {
          // success: set session and redirect
          $_SESSION['user'] = [
            'username' => $username,
            'district' => $district,
            'user_id' => $row['id'] ?? null
          ];
          header('Location: application.php');
          exit;
        } else {
          $msg = 'Invalid credentials.';
        }
      } catch (Exception $e) {
        error_log('login.php DB error: ' . $e->getMessage());
        $msg = 'Login failed: server error.';
      }
    } else {
      $msg = 'Login received.';
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — <?php echo $siteTitle; ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/header.php'; ?>

  <main class="container">
    <section class="auth-page">
      <div class="auth-card">
        <h2>Login to WBPTWA</h2>
        <?php
        $msg = '';
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
          $district = trim($_POST['district'] ?? '');
          $userid = trim($_POST['userid'] ?? '');
          $password = trim($_POST['password'] ?? '');
          if($district === '' || $userid === '' || $password === ''){
            $msg = 'Please fill all fields.';
          } else {
            // If DB is available, attempt a real lookup (expects a `users` table with columns user_id, district, password_hash)
            if(function_exists('db')){
              try{
                $pdo = db();
                $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ? AND district = ? LIMIT 1');
                $stmt->execute([$userid, $district]);
                $row = $stmt->fetch();
                if($row && password_verify($password, $row['password_hash'])){
                  $msg = 'Login successful. Welcome, ' . htmlspecialchars($userid) . '.';
                } else {
                  $msg = 'Invalid credentials.';
                }
              }catch(Exception $e){
                // DB call failed — fall back to demo acknowledgement
                $msg = 'Login received .';
              }
            } else {
              $msg = 'Login received . District: ' . htmlspecialchars($district) . ' User: ' . htmlspecialchars($userid);
            }
          }
        }
        if($msg) echo '<div class="note">'.htmlspecialchars($msg).'</div>';
        ?>

        <form method="post" action="login.php" class="auth-form">
          <label>District
            <select name="district" required>
              <option value="">Select district</option>
              <option>Alipurduar</option>
              <option>Bankura</option>
              <option>Birbhum</option>
              <option>Cooch Behar</option>
              <option>Dakshin Dinajpur</option>
              <option>Darjeeling</option>
              <option>Hooghly</option>
              <option>Howrah</option>
              <option>Jalpaiguri</option>
              <option>Jhargram</option>
              <option>Kalimpong</option>
              <option>Kolkata</option>
              <option>Malda</option>
              <option>Murshidabad</option>
              <option>Nadia</option>
              <option>North 24 Parganas</option>
              <option>Paschim Bardhaman</option>
              <option>Paschim Medinipur</option>
              <option>Purba Bardhaman</option>
              <option>Purba Medinipur</option>
              <option>Purulia</option>
              <option>South 24 Parganas</option>
              <option>Uttar Dinajpur</option>
            </select>
          </label>
          <label>User ID
            <input type="text" name="userid" required placeholder="Your user id">
          </label>
          <label>Password
            <input type="password" name="password" required placeholder="Your password">
          </label>
          <div class="auth-actions">
            <button type="submit" class="btn primary">Login</button>
            
          </div>
        </form>
      </div>
    </section>
  </main>

  <script src="assets/js/main.js"></script>
</body>
</html>
