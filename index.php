<?php
$siteTitle = "West Bengal Private Tutor's Welfare Association";
// load DB (edit config.php with your DB credentials)
@include_once __DIR__ . '/includes/db.php';
// Handle simple public search by registration id (via GET ?regid=...)
$searchPerformed = false;
$searchResult = null;
$searchError = '';
if (isset($_GET['regid'])) {
  $searchPerformed = true;
  $reg = trim((string)($_GET['regid'] ?? ''));
  if ($reg === '') {
    $searchError = 'Please provide a registration id.';
  } else {
    if (function_exists('db')) {
      try {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT applicationid,registrationid,name,mobile,district,created_at FROM applications WHERE registrationid = ? LIMIT 1');
        $stmt->execute([$reg]);
        $searchResult = $stmt->fetch();
        if (!$searchResult) $searchError = 'No application found for that Registration ID.';
      } catch (Exception $e) {
        $searchError = 'Search failed. Please try again later.';
      }
    } else {
      $searchError = 'Database not available.';
    }
  }
}
?>
<!doctype html>
<html lang="bn">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo $siteTitle; ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
  <?php include __DIR__ . '/header.php'; ?>

  <!-- Registration ID search -->
  <div class="container" style="margin-top:18px;">
    <form method="get" action="index.php" style="display:flex;gap:8px;align-items:center;">
      <label for="regid" style="font-weight:600;margin-right:6px">Search by Registration ID</label>
      <input id="regid" name="regid" type="text" placeholder="WB/USERNAME/000001" value="<?php echo isset($_GET['regid'])?htmlspecialchars($_GET['regid']):''; ?>" style="flex:1;padding:8px;border-radius:8px;border:1px solid #ddd">
      <button type="submit" class="btn primary" style="padding:8px 12px;border-radius:8px">Search</button>
    </form>

    <?php if ($searchPerformed): ?>
      <?php if ($searchResult): ?>
          <div style="margin-top:12px;padding:12px;background:#fff;border-radius:8px;border:1px solid #e6eefc;">
          <div><strong>Registration ID:</strong> <?php echo htmlspecialchars($searchResult['registrationid']); ?></div>
          <div><strong>Name:</strong> <?php echo htmlspecialchars($searchResult['name'] ?? ''); ?></div>
          <div><strong>Mobile:</strong> <?php echo htmlspecialchars($searchResult['mobile'] ?? ''); ?></div>
          <?php
            $appliedOn = '';
            $needsRenew = false;
            if (!empty($searchResult['created_at'])) {
              $appliedOn = date('d-m-Y', strtotime($searchResult['created_at']));
              $createdTs = strtotime($searchResult['created_at']);
              $expiryTs = strtotime('+730 days', $createdTs);
              $needsRenew = time() > $expiryTs;
            }
          ?>
          <?php if ($appliedOn): ?>
            <div><strong>Applied On:</strong> <?php echo htmlspecialchars($appliedOn); ?></div>
          <?php endif; ?>
          <div style="margin-top:8px;">
            <a class="btn primary" href="idcard.php?id=<?php echo (int)$searchResult['applicationid']; ?>">Download ID</a>
            <?php if (!empty($needsRenew)): ?>
              <a class="btn alt renew-pay" href="#" data-id="<?php echo (int)$searchResult['applicationid']; ?>" style="margin-left:8px;background:#f39c12;color:#fff;">Renew Application</a>
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div style="margin-top:12px;color:#b91c1c;font-weight:600"><?php echo htmlspecialchars($searchError); ?></div>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <section class="hero gallery-hero">
    <div class="container">
      <div class="gallery-wrap">
        <div class="gallery-main" id="galleryMain">
          <button type="button" class="g-btn g-prev" id="gPrev">◀</button>
           <img id="gImage" src="assets/gallery/gallery1.png" alt="gallery">
          <button type="button" class="g-btn g-next" id="gNext">▶</button>
        </div>

        <div class="gallery-side">
          <div class="hero-text">
            <h2>West Bengal Tutor private tutor's welfare association</h2>
            <p class="lead" lang="bn">পশ্চিমবঙ্গ টিউটরস ওয়েলফেয়ার অ্যাসোসিয়েশন শিক্ষকদের অধিকার রক্ষা, মানোন্নয়ন এবং পারস্পরিক সহযোগিতা বৃদ্ধির লক্ষ্যে নিরলসভাবে কাজ করে যাচ্ছে।
</p>

          </div>
  

          <div class="thumbs" id="gThumbs">
            <img src="assets/gallery/gallery1.png" alt="tutor">
            <img src="assets/gallery/gallery2.png" alt="tutor">
            <img src="assets/gallery/gallery3.png" alt="tutor">
            <img src="assets/gallery/gallery4.png" alt="tutor">
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Gallery lightbox -->
  <div id="lightbox" class="lightbox" aria-hidden="true">
    <button type="button" id="lbClose" class="g-btn" style="position:absolute;top:20px;right:20px;">✕</button>
    <button type="button" id="lbPrev" class="g-btn" style="position:absolute;left:20px;top:50%;transform:translateY(-50%);">◀</button>
    <img id="lbImage" src="" alt="expanded">
    <button type="button" id="lbNext" class="g-btn" style="position:absolute;right:20px;top:50%;transform:translateY(-50%);">▶</button>
  </div>

  <main class="container">
    <div class="info-grid">
      <section id="about-association" class="intro">
        <div class="intro-content">
          <h2>About West Bengal Private Tutor's Welfare Association</h2>
          <p class="lead">We support private tutors across West Bengal through advocacy, training, and community events. Join us to improve teaching standards and protect tutors' rights.</p>
          <div class="cta">
            <button type="button" class="btn primary" onclick="location.href='login.php'">Registration</button>
            <button type="button" class="btn alt" onclick="location.href='#about'">Learn More</button>
          </div>
          <p lang="bn">WBPTWA, যার পূর্ণরূপ West Bengal Private Tutors' Welfare Association এবং বাংলায় যার নাম পশ্চিমবঙ্গ গৃহশিক্ষক কল্যাণ সমিতি—এই সংগঠনটি সম্পূর্ণ অরাজনৈতিক এবং কোনো প্রকার আর্থিক লাভের উদ্দেশ্য ছাড়াই গড়ে উঠেছে। স্বাধীন পেশায় নিয়োজিত গৃহশিক্ষকরা দীর্ঘদিন ধরে সমাজে এক বিচ্ছিন্ন ও উপেক্ষিত শ্রেণি হিসেবে বিবেচিত হয়ে আসছিলেন। তাদের ন্যায্য অধিকার, মর্যাদা এবং সামাজিক স্বীকৃতি আদায়ের লক্ষ্যে এক সুসংগঠিত প্ল্যাটফর্ম তৈরির প্রয়োজনীয়তা অনুভূত হয়। সেই প্রয়োজন থেকেই শ্রী সুজয় বর্মন ও শ্রী তৈলাক্ষনাথ রায়ের উদ্যোগে ২০০১ সালে উত্তরবঙ্গের জলপাইগুড়ি শহরে এই সংগঠনের সূচনা হয়।

WBPTWA (West Bengal Private Tutors' Welfare Association), বাংলায় পশ্চিমবঙ্গ গৃহশিক্ষক কল্যাণ সমিতি, একটি অরাজনৈতিক ও অলাভজনক সংগঠন। স্বাধীন পেশায় নিয়োজিত গৃহশিক্ষকদের অধিকার, মর্যাদা ও ঐক্য প্রতিষ্ঠার লক্ষ্যে ২০০১ সালে উত্তরবঙ্গের জলপাইগুড়ি শহরে শ্রী সুজয় বর্মন ও শ্রী তৈলাক্ষনাথ রায়ের উদ্যোগে এর প্রতিষ্ঠা হয়।

প্রথমে জলপাইগুড়ি শহরকেন্দ্রিক হলেও ধীরে ধীরে সংগঠনটি দার্জিলিং, কোচবিহারসহ সমগ্র উত্তরবঙ্গে বিস্তার লাভ করে। ২০১৩ সালে সোসাইটি অ্যাক্টে রেজিস্ট্রেশনের মাধ্যমে সংগঠনটি আনুষ্ঠানিক স্বীকৃতি পায় এবং নামকরণ হয় West Bengal Private Tutors' Welfare Association। প্রথম সভাপতি হন শ্রী সুজয় বর্মন এবং সাধারণ সম্পাদক শ্রী শেখর (পল্টন) পাত্র।

২০১৭ সালে শ্রী স্বপন সরকার কার্যকরী সভাপতি হিসেবে দায়িত্ব নেওয়ার পর সংগঠনটি নতুন গতি পায় এবং উত্তরবঙ্গের পাশাপাশি দক্ষিণবঙ্গেও বিস্তার লাভ করে। তাঁর নেতৃত্বে সংগঠনের প্রয়োজনীয় নথিপত্র সম্পন্ন হয় এবং প্রশাসনিক ভিত্তি মজবুত হয়। একই সময়ে শিক্ষামন্ত্রীর সঙ্গে বৈঠক, বিকাশ ভবন অভিযান এবং কলকাতা প্রেস ক্লাবে সাংবাদিক সম্মেলনের মাধ্যমে সংগঠনটি রাজ্যজুড়ে পরিচিতি লাভ করে।

সংগঠনের এই অগ্রগতিতে পল্টন পাত্রসহ অন্যান্য সদস্যদের সম্মিলিত প্রচেষ্টায় WBPTWA আজ গৃহশিক্ষকদের অধিকার রক্ষায় একটি গুরুত্বপূর্ণ প্ল্যাটফর্ম হিসেবে প্রতিষ্ঠিত।</p>
        </div>
      </section>

      <aside id="district-contacts" class="districts">
        <h3>District Contacts</h3>
        <p class="muted">Contact your district coordinator for local assistance.</p>
        <div class="district-list">
          <div class="district"><strong>Alipurduar</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Alipurduar'">Contact</button></div>
          <div class="district"><strong>Bankura</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Bankura'">Contact</button></div>
          <div class="district"><strong>Birbhum</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Birbhum'">Contact</button></div>
          <div class="district"><strong>Cooch Behar</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Cooch%20Behar'">Contact</button></div>
          <div class="district"><strong>Dakshin Dinajpur</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Dakshin%20Dinajpur'">Contact</button></div>
          <div class="district"><strong>Darjeeling</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Darjeeling'">Contact</button></div>
          <div class="district"><strong>Hooghly</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Hooghly'">Contact</button></div>
          <div class="district"><strong>Howrah</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Howrah'">Contact</button></div>
          <div class="district"><strong>Jalpaiguri</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Jalpaiguri'">Contact</button></div>
          <div class="district"><strong>Jhargram</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Jhargram'">Contact</button></div>
          <div class="district"><strong>Kalimpong</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Kalimpong'">Contact</button></div>
          <div class="district"><strong>Kolkata</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Kolkata'">Contact</button></div>
          <div class="district"><strong>Malda</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Malda'">Contact</button></div>
          <div class="district"><strong>Murshidabad</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Murshidabad'">Contact</button></div>
          <div class="district"><strong>Nadia</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Nadia'">Contact</button></div>
          <div class="district"><strong>North 24 Parganas</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20North%2024%20Parganas'">Contact</button></div>
          <div class="district"><strong>Paschim Bardhaman</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Paschim%20Bardhaman'">Contact</button></div>
          <div class="district"><strong>Paschim Medinipur</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Paschim%20Medinipur'">Contact</button></div>
          <div class="district"><strong>Purba Bardhaman</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Purba%20Bardhaman'">Contact</button></div>
          <div class="district"><strong>Purba Medinipur</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Purba%20Medinipur'">Contact</button></div>
          <div class="district"><strong>Purulia</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Purulia'">Contact</button></div>
          <div class="district"><strong>South 24 Parganas</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20South%2024%20Parganas'">Contact</button></div>
          <div class="district"><strong>Uttar Dinajpur</strong><button type="button" class="btn alt" onclick="location.href='mailto:contact@wbptwa.org?subject=Inquiry%20for%20Uttar%20Dinajpur'">Contact</button></div>
        </div>
      </aside>
    </div>

    
  
    <section id="objectives" class="cards-grid container">
      <article class="info-card" tabindex="0">
        <div class="card-head">
          <span class="icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2L15 8H9L12 2Z" fill="#0066ff"/><path d="M4 22C4 17 8 14 12 14C16 14 20 17 20 22H4Z" fill="#00c2ff"/></svg></span>
          <h4>Objective</h4>
        </div>
        <div class="card-body">
          <p class="summary">WBPTWA objective is very clear to all. We are united to achieve our objective.</p>
        </div>
        <div class="card-footer"><a class="btn primary" href="objective.php">Learn more</a></div>
      </article>

      <article class="info-card" tabindex="0">
        <div class="card-head">
          <span class="icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2L20 8V22H4V8L12 2Z" fill="#6a11cb"/><path d="M9 12H15V14H9V12Z" fill="#ff6ab3"/></svg></span>
          <h4>Mission &amp; Vision</h4>
        </div>
        <div class="card-body">
          <p class="summary">Mission of our association: to achieve a stronger, inclusive and quality education system across the state.</p>
        </div>
        <div class="card-footer"><a class="btn primary" href="mission.php">Learn more</a></div>
      </article>

      <article class="info-card" tabindex="0">
        <div class="card-head">
          <span class="icon" aria-hidden="true"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M4 7H20V9H4V7Z" fill="#00b894"/><path d="M4 11H20V13H4V11Z" fill="#00c2ff"/><path d="M4 15H14V17H4V15Z" fill="#ffd166"/></svg></span>
          <h4>Conditions</h4>
        </div>
        <div class="card-body">
          <p class="summary">Members are expected to follow a code of conduct, maintain professional integrity, and participate in regular upskilling activities.</p>
        </div>
        <div class="card-footer"><a class="btn primary" href="conditions.php">Membership details</a></div>
      </article>
    </section>
  </main>

  <script src="assets/js/main.js"></script>
  <script>
    // Handle renew button: call create_payment.php and redirect to returned payment URL
    (function(){
      function handleClick(e){
        var t = e.target.closest && e.target.closest('.renew-pay');
        if(!t) return;
        e.preventDefault();
        var id = t.getAttribute('data-id');
        if(!id) return alert('Missing id');
        t.textContent = 'Redirecting...';
        fetch('create_payment.php?id=' + encodeURIComponent(id), { credentials: 'same-origin' })
          .then(function(r){ return r.json(); })
          .then(function(data){
            if(data && data.ok && data.url){
              window.location.href = data.url;
            } else {
              console.error(data);
              alert('Payment initiation failed. Check console for details.');
              t.textContent = 'Renew Application';
            }
          }).catch(function(err){
            console.error(err);
            alert('Payment initiation failed.');
            t.textContent = 'Renew Application';
          });
      }
      document.addEventListener('click', handleClick);
    })();
  </script>
  <script>
    // Handle district contact buttons: redirect to district contacts page
    (function(){
      document.addEventListener('click', function(e){
        var btn = e.target.closest && e.target.closest('#district-contacts .district .btn');
        if(!btn) return;
        var parent = btn.closest('.district');
        if(!parent) return;
        var nameEl = parent.querySelector('strong');
        if(!nameEl) return;
        var district = nameEl.textContent.trim();
        window.location.href = 'district_contacts.php?district=' + encodeURIComponent(district);
      });
    })();
  </script>
  <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>

  