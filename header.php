<?php
// Reusable header
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<script>
  (function(){
    try{
      // add favicon and apple-touch-icon to the document head if not already present
      if (typeof document !== 'undefined' && document.head) {
        if (!document.querySelector('link[rel="icon"]')) {
          var l = document.createElement('link'); l.rel = 'icon'; l.href = 'logo.png'; l.type = 'image/png'; document.head.appendChild(l);
        }
        if (!document.querySelector('link[rel="apple-touch-icon"]')) {
          var s = document.createElement('link'); s.rel = 'apple-touch-icon'; s.href = 'logo.png'; document.head.appendChild(s);
        }
      }
    }catch(e){/* ignore */}
  })();
</script>
<header class="site-header">
  <div class="container header-inner">
    <div class="brand">
      <img src="logo.png" alt="<?php echo $siteTitle ?? 'Site'; ?>" class="logo-img">
      <div class="site-text animated-brand">
        <span class="site-main">West Bengal Tutor</span>
        <span class="site-sub">Private Tutor's Welfare Association</span>
      </div>
    </div>

    <nav class="nav nav-center" id="mainNav">
      <a href="index.php">Home</a>
      <a href="about.php">About Us</a>
      <a href="gallery.php">Gallery</a>
      <a href="notice.php">Notice</a>
      <a href="#connect">Contact</a>
    </nav>

    <div class="header-cta header-actions">
      <?php if (empty($_SESSION['user'])): ?>
        <a href="login.php" class="btn primary header-link">Registration</a>
      <?php else: ?>
        <a href="application.php" class="btn btn-dashboard">Dashboard</a>
        <a href="logout.php" class="btn btn-ghost">Logout</a>
      <?php endif; ?>
    </div>

    <button id="navToggle" class="nav-toggle" aria-label="Toggle navigation">☰</button>
    <nav class="nav-mobile" id="mobileNav">
      <a href="index.php">Home</a>
      <a href="about.php">About Us</a>
      <a href="gallery.php">Gallery</a>
      <?php if (!empty($_SESSION['user'])): ?>
        <a href="application.php">Dashboard</a>
        <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Registration</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
