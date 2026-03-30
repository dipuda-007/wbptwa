<?php
$siteTitle = $siteTitle ?? "About Us";
include __DIR__ . '/header.php';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>About Us - West Bengal Private Tutors' Welfare Association</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .about-hero{padding:36px 0;background:linear-gradient(180deg,#f8fbff,#ffffff)}
    .about-card{background:#fff;padding:28px;border-radius:12px;border:1px solid rgba(10,20,60,.04);box-shadow:0 12px 40px rgba(2,6,23,.04);max-width:1000px;margin:20px auto}
    .about-grid{display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start}
    .about-grid img{width:100%;height:auto;border-radius:10px}
    .lead-para{color:var(--muted);font-size:1.05rem;line-height:1.6}
    .stats{display:flex;gap:12px;margin-top:18px}
    .stat{background:linear-gradient(180deg,#fff,#fbfdff);padding:12px;border-radius:8px;flex:1;text-align:center;border:1px solid rgba(10,20,60,.03)}
    .stat strong{display:block;font-size:1.6rem;color:var(--accent)}
    @media(max-width:900px){ .about-grid{grid-template-columns:1fr} .about-card{padding:18px} }
  </style>
</head>
<body>
  <main class="container about-hero">
    <div class="about-card">
      <h1>About West Bengal Private Tutors' Welfare Association</h1>
      <div class="about-grid">
        <div>
          <p class="lead-para">West Bengal Private Tutors' Welfare Association (WBPTWA) is a non-profit organisation dedicated to supporting, organising and uplifting private tutors across West Bengal. We provide advocacy, training, and community resources so tutors can deliver higher-quality education and secure fair recognition.</p>
          <h3>Our Mission</h3>
          <p>To improve the livelihoods and professional standards of private tutors through training programs, legal support, and a community-driven platform for knowledge exchange.</p>
          <h3>Our Vision</h3>
          <p>To build an empowered network of tutors recognised for their contribution to education and equipped with the tools needed for sustainable livelihoods.</p>
          <div class="stats">
            <div class="stat"><strong>2000+</strong><span>Members</span></div>
            <div class="stat"><strong>23</strong><span>Districts</span></div>
            <div class="stat"><strong>20+</strong><span>Training Events</span></div>
          </div>
        </div>
        <aside>
          <img src="assets/gallery/gallery1.png" alt="WBPTWA event">
          <h4 style="margin-top:12px">Get Involved</h4>
          <p class="lead-para">Join our registration program to receive membership benefits, updates about training, and access to local coordinators.</p>
          <p><a class="btn primary" href="application.php">Register Now</a></p>
        </aside>
      </div>
      <hr style="margin:22px 0;border-color:rgba(6,10,30,.04)">
      <h3>History & Governance</h3>
      <p>Founded in 2001 by local tutors and educators, WBPTWA has grown steadily to represent tutors across urban and rural districts. Our governance is volunteer-led with an elected executive committee responsible for program planning and district coordination.</p>
      <h3>Contact</h3>
      <p>For partnership, media or district support contact: <strong>wbptwaofficial2001@gmail.com</strong></p>
    </div>
  </main>
  <?php include __DIR__ . '/footer.php'; ?>
</body>
</html>
