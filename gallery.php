<?php
$siteTitle = $siteTitle ?? 'Gallery';
include __DIR__ . '/header.php';

$galleryDir = __DIR__ . '/assets/gallery';
$images = [];
if (is_dir($galleryDir)) {
    $all = scandir($galleryDir);
    foreach ($all as $f) {
        if ($f === '.' || $f === '..') continue;
        $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
            $images[] = 'assets/gallery/' . $f;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($siteTitle); ?> - Gallery</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .gallery-container{max-width:1200px;margin:36px auto;padding:28px;background:#fff;border-radius:12px;border:1px solid #eef5ff;box-shadow:0 12px 40px rgba(2,6,23,.04)}
    .gallery-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:18px;align-items:start}
    .gallery-item{position:relative;overflow:hidden;border-radius:10px}
    .gallery-item img{width:100%;height:320px;object-fit:cover;border-radius:10px;display:block;transition:transform .36s ease,box-shadow .36s ease;box-shadow:0 10px 30px rgba(2,6,23,.06);cursor:pointer}
    .gallery-item:hover img{transform:scale(1.03);box-shadow:0 26px 60px rgba(2,6,23,.12)}
    .gallery-caption{position:absolute;left:12px;right:12px;bottom:12px;padding:8px 10px;background:linear-gradient(180deg,transparent,rgba(0,0,0,.5));color:#fff;border-radius:6px;font-weight:600;backdrop-filter:blur(2px)}
    .gallery-grid .no-images{color:var(--muted)}
    /* lightbox */
    #gbOverlay{position:fixed;inset:0;background:rgba(0,0,0,.85);display:none;align-items:center;justify-content:center;z-index:9999;padding:2rem}
    #gbOverlay img{max-width:95%;max-height:90%;border-radius:8px;box-shadow:0 30px 80px rgba(2,6,23,.6)}
    #gbClose{position:absolute;right:24px;top:24px;color:#fff;background:transparent;border:0;font-size:28px;cursor:pointer}
    @media(max-width:900px){ .gallery-item img{height:220px} .gallery-grid{grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px} }
  </style>
</head>
<body>
  <div class="container">
    <div class="gallery-container">
      <h2>Gallery</h2>
      <?php if (empty($images)): ?>
        <p>No images found in the gallery.</p>
      <?php else: ?>
        <div class="gallery-grid">
          <?php foreach ($images as $img):
              $title = pathinfo($img, PATHINFO_FILENAME);
          ?>
            <figure class="gallery-item">
              <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($title) ?>" data-full="<?= htmlspecialchars($img) ?>">
              <figcaption class="gallery-caption"><?= htmlspecialchars(str_replace(['-','_'],' ', $title)) ?></figcaption>
            </figure>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div id="gbOverlay" role="dialog" aria-hidden="true">
    <button id="gbClose" aria-label="Close">✕</button>
    <img id="gbImage" src="" alt="">
  </div>

  <script>
    (function(){
      var overlay = document.getElementById('gbOverlay');
      var gbImg = document.getElementById('gbImage');
      var closeBtn = document.getElementById('gbClose');
      document.querySelectorAll('.gallery-grid img').forEach(function(img){
        img.addEventListener('click', function(){
          gbImg.src = img.dataset.full || img.src;
          overlay.style.display = 'flex';
          overlay.setAttribute('aria-hidden','false');
        });
      });
      function close(){ overlay.style.display='none'; overlay.setAttribute('aria-hidden','true'); gbImg.src=''; }
      closeBtn.addEventListener('click', close);
      overlay.addEventListener('click', function(e){ if (e.target === overlay) close(); });
      document.addEventListener('keydown', function(e){ if (e.key === 'Escape') close(); });
    })();
  </script>
  <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
