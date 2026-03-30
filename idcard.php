<?php
// idcard.php - render printable ID card for a saved application
session_start();
@include_once __DIR__ . '/includes/db.php';
if (!function_exists('db')) { echo 'DB helper missing.'; exit; }
$pdo = db();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { echo 'Invalid id.'; exit; }
$stmt = $pdo->prepare('SELECT * FROM applications WHERE applicationid = ? LIMIT 1');
$stmt->execute([$id]);
$app = $stmt->fetch();
if (!$app) { echo 'Application not found.'; exit; }
// If redirected from payment gateway, verify the payment status using Razorpay
if (isset($_GET['paid']) && $_GET['paid'] == '1') {
   @include_once __DIR__ . '/payment_config.php';
   if (!empty($RAZORPAY_KEY) && !empty($RAZORPAY_SECRET) && !empty($app['payment_link_id'])) {
      $linkId = $app['payment_link_id'];
      $ch = curl_init('https://api.razorpay.com/v1/payment_links/' . urlencode($linkId));
      curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
      curl_setopt($ch, CURLOPT_USERPWD, $RAZORPAY_KEY . ':' . $RAZORPAY_SECRET);
      curl_setopt($ch, CURLOPT_HTTPGET, true);
      $resp = curl_exec($ch);
      $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
      curl_close($ch);
      $data = json_decode($resp, true);
      $status = isset($data['status']) ? strtolower($data['status']) : '';
      if ($status === 'paid') {
         try {
            $u = $pdo->prepare('UPDATE applications SET created_at = NOW(), payment_success = 1, status = ? WHERE applicationid = ? LIMIT 1');
            $u->execute(['paid', $id]);
            // reload row so created_at is fresh
            $r = $pdo->prepare('SELECT * FROM applications WHERE applicationid = ? LIMIT 1'); $r->execute([$id]); $app = $r->fetch();
         } catch (Exception $e) {
            // non-fatal: continue and render using existing data
         }
      }
   }
}
$myinfo = new stdClass();
foreach ($app as $k => $v) { $myinfo->$k = $v; }
$base = dirname($_SERVER['SCRIPT_NAME']); if ($base=='/'|| $base=='\\') $base = '';
// compute issue/validity timestamps and whether renewal is needed (2 years = 730 days)
$created_ts = null;
if (!empty($myinfo->created_at)) { $created_ts = strtotime($myinfo->created_at); }
$date_issue = $created_ts ? date('d-m-Y', $created_ts) : date('d-m-Y');
$valid_ts = $created_ts ? strtotime('+730 days', $created_ts) : strtotime('+730 days');
$valid_date = date('d-m-Y', $valid_ts);
$needs_renew = $created_ts ? (time() > $valid_ts) : false;
// determine payment status
$isPaid = (!empty($app['payment_success']) && (int)$app['payment_success'] === 1) || (strtolower((string)($app['status'] ?? '')) === 'paid');
?>
<!doctype html>
<html>
<head>
    <style>
       /**
*@author Alesh
*/

html, body { 
   margin: 20px; 
}
img{
    max-width: 100%;
    max-height: 100%;
}


@media print {
    body{
        width: 70cm;
        height: 50cm;
        margin: 30mm 45mm 30mm 45mm; 

   } 
}
.card-container { 
   margin: auto; /* center the element within the container */ 
   width: 422px;
   border-style: solid; 
}
.companyLogo{
   margin:auto;
   padding-left:36px; 
   width:auto;
   height:124px;
   background-image: -webkit-linear-gradient(
73deg, #00a652 50%, #ed1b24 45%);
     -webkit-print-color-adjust: exact;
   border-bottom: 1px solid #000;
}
.companyLogo img{
    margin: 24px -30px;
    width: 51px;
}
.employeeAvatar{
   margin-top: -20px;
    height: 383px;
    background-image: linear-gradient( #fef200c7, #fef2009c ),url(logo-removebg-preview.png);
    background-repeat: no-repeat;
    background-color: #f3ea33;
    -webkit-print-color-adjust: exact;
    background-position: inherit;
    background-size: contain;
    /* width: 150px; */
    background-color: #fef200;
}
.employeeAvatar img{
    width: 76px;
    height: 78px;
    border: 1px solid #535151;
    position: relative;
    left: 80%;
    bottom: 94px;
}
.employeeName{
   padding-top:8px;
   width: 50%; 
   margin: 0 auto; 
   text-align: center;
}
span.name{
   font-size: 20px;
   text-transform: uppercase;
}
.employeeInformation{
   margin: auto;
   text-align: center;
   font-size: 16px;
}
 hr.divider { 
  margin: 5px;
  border-width: 2px;
} 
.main-heading{
   border: 1px solid #000;
    background-color: #1b1464;
   -webkit-print-color-adjust: exact;
    padding: 3px 4px;
    width: 51%;
    margin-left: 77px;
    color: #fff;
}
.sub-heading{
        border: 1px solid #f36523;
    background-color: f36523;
   -webkit-print-color-adjust: exact;
    padding: 3px 4px;
    width: 63%;
    margin-left: 52px;
    position: relative;
    bottom: 16px;
    color: #0c0c0c;
}
.content-body{
      position: relative;
    top: -119px;
    margin-left: 10px;
    font-family: sans-serif;
    font-size: 13px;
    line-height: 7px;
   font-weight: 600;
}
.lh{
   line-height: 0px;
}
.head-content{
   position: relative;
    bottom: 93px;
    left: 4px;
}
.head-subheading{
    border: 1px solid #fef200;
    background-color: #fef100;
    padding: 0px 0px;
    width: 47%;
    font-size: 16px;
    margin-left: 68px;
    position: relative;
    bottom: 15px;
    color: #000;
}
 
 .un{
    position: relative;
    bottom: 28px;
    left: -15px;
    width: max-content;
    color: #fff;
    font-family: none;
    font-weight: 500;
    font-size: 15px;
 }
 .head-add{
    position: relative;
    bottom: 42px;
    left: -32px;
    width: 405px;
    word-break: break-all;
    font-size: small;
    font-family: inherit;
    color: #fff;
 }
 .right-al{
    position: relative;
    left: 61%;
    bottom: 18px;

 }

@media print {
<?php if (!$isPaid): ?>
   /* Hide printable section when payment not completed to prevent download */
   #section-to-print, #section-to-print * { display: none !important; }
   body:before {
      content: 'Payment required to download the ID card.';
      display: block;
      color: #b91c1c;
      font-weight: 700;
      text-align: center;
      margin: 20px;
   }
<?php else: ?>
   body * { visibility: hidden; }
   #section-to-print, #section-to-print * { visibility: visible; }
   #section-to-print { position: absolute; left: 0; top: 0; }
<?php endif; ?>
}
    </style>




 </head>
 <body>
   


   <?php
      $isPaid = (!empty($myinfo->payment_success) && (int)$myinfo->payment_success === 1) || (strtolower((string)($myinfo->status ?? '')) === 'paid');
   ?>
   <?php if (!$needs_renew && $isPaid): ?>
      <button onclick="window.print()" style="float: right;background-color: #1b8b0a;padding: 10px 21px;border-radius: 8px;font-size: 18px;color: #fff;">Download ID CARD</button>
   <?php else: ?>
      <?php if (!$needs_renew && !$isPaid): ?>
         <a class="btn renew-pay" href="#" data-id="<?= (int)$myinfo->applicationid ?>" style="float: right;background:#0a7;color:#fff;padding:8px 12px;border-radius:6px;text-decoration:none;margin-right:8px;">Pay</a>
      <?php else: ?>
         <a class="btn renew-pay" href="#" data-id="<?= (int)$myinfo->applicationid ?>" style="float: right;background:#f39c12;color:#fff;padding:8px 12px;border-radius:6px;text-decoration:none;margin-right:8px;">Renew Application</a>
      <?php endif; ?>
   <?php endif; ?>
   <a href="<?= $base ?: '/' ?>" style="background-color: #ac0531;padding: 10px 21px;border-radius: 8px;font-size: 18px;color: #fff;">Back to Home Page</a>
   <div id="section-to-print">

 <div class="card-container">
         <div class="companyLogo">
            <img src="logo.png" alt="logo of the company">
         <div class="head-content">
            <b style="color: #fff;font-size: 20px;">WEST BENGAL PRIVATE TUTORS' <span style="margin-left: 34px;">WELFARE ASSOCIATION</span></b>
            <h3 align="center" class="head-subheading">Regd.No.- SO200787</h3>
            <b class="un">Under Govt. Of West Bengal Societies Registration Act,1961</b>
         <div class="head-add">
           <p>Shibsankar Seba Samiti North,Baburbag,P.O-Rajbati,Dist-Purba Bardhaman,PIN-713104,
           Email:wbptwaofficial2001@gmail.com,Web:www.wbptwa.com</p>
        </div>
         </div>
         </div>
         <div class="employeeAvatar">
            <h3 align="center" class="main-heading">IDENTITY CARD</h3>
                  <h3 align="center"  class="sub-heading">Regd.NO-<?=htmlspecialchars($myinfo->registrationid ?? '')?></h3>
                   <?php $photoSrc = !empty($myinfo->photo) ? ($base . '/' . ltrim($myinfo->photo, '/\\')) : ''; ?>
                   <?php if ($photoSrc && is_file(__DIR__ . '/' . ltrim($myinfo->photo, '/\\'))): ?>
                      <img src="<?=htmlspecialchars($photoSrc)?>" alt="employee image">
                   <?php else: ?>
                      <div style="width:100px;height:100px;background:#eee;border:1px solid #ccc;display:flex;align-items:center;justify-content:center">No photo</div>
                   <?php endif; ?>
         <div class="content-body" >   
            <p>Private Tutor's Name: <?=htmlspecialchars($myinfo->name ?? '')?></p>
            <p>Father's Name    : <?=htmlspecialchars($myinfo->fname ?? '')?></p>
             <p style="line-height: 17px;">Address    : <?=nl2br(htmlspecialchars($myinfo->address ?? ''))?></p>
             <p>Subject/Group: <?=htmlspecialchars($myinfo->subject ?? '')?></p>
             <p>DOB   : <?=htmlspecialchars($myinfo->dob ?? '')?></p>
             <p>Gender    : <?=htmlspecialchars($myinfo->sex ?? '')?></p>
             <p>Blood Group    : <?=htmlspecialchars($myinfo->bloodgroup ?? '')?></p>
             <p>Mobile/Whatsapp    : <?=htmlspecialchars($myinfo->mobile ?? '')?></p>
             <p>E-SHRAM Card(UAN No)    : <?=htmlspecialchars($myinfo->eshramno ?? '')?></p>
                   <p>Unit    : <?=htmlspecialchars($myinfo->unit ?? '')?></p>
                  <!-- issue/validity computed earlier; using $date_issue, $valid_date, $needs_renew -->
                   <p class="">Date of Issue    : <?= htmlspecialchars($date_issue) ?></p>
                   <p class="right-al">Valid Upto    : <?= htmlspecialchars($valid_date) ?></p>
                   <?php if ($needs_renew): ?>
                      <div style="margin-top:10px;">
                         <a class="btn renew-pay" href="#" data-id="<?= (int)$myinfo->applicationid ?>" style="background:#f39c12;color:#fff;padding:8px 12px;border-radius:6px;text-decoration:none;">Renew Application</a>
                      </div>
                   <?php endif; ?>
                   <img src="sign.png" style="width: 200px;height: 40px;top: -14px;left: 197px;border: 1px solid #0000;"/>
                   <p style="float: right;margin-top: 20px;margin-right: 7px;">Signature of the State President</p>
           
         </div>
                    
         </div>

      </div>
   </div>
    <?php if (isset($_GET['paid']) && $_GET['paid'] == '1'): ?>
    <script>
       // After successful payment, generate PDF of #section-to-print and download it.
       (function(){
          function loadScript(src, cb){
             var s=document.createElement('script'); s.src=src; s.onload=cb; s.onerror=cb; document.head.appendChild(s);
          }
          function generate(){
             try{
                var element = document.getElementById('section-to-print');
                if (!element) { window.print(); return; }
                // options: use a reasonable filename
                var filename = 'idcard-<?= (int)$myinfo->applicationid ?? $id ?>.pdf';
                html2pdf().set({ margin: 8, filename: filename, image: { type: 'jpeg', quality: 0.98 }, html2canvas: { scale: 2 } }).from(element).save().then(function(){
                   try { localStorage.setItem('paid_' + __appId, '1'); } catch(e){}
                   // redirect back to preview page and show manual download there
                   var dest = ('' + __basePath) + '/application_preview.php?id=' + __appId + '&paid=1';
                   window.location.href = dest;
                }).catch(function(err){
                   try { window.print(); } catch(e){}
                   try { localStorage.setItem('paid_' + __appId, '1'); } catch(e){}
                   var dest = ('' + __basePath) + '/application_preview.php?id=' + __appId + '&paid=1';
                   window.location.href = dest;
                });
             } catch(err){
                try { window.print(); } catch(e){}
             }
          }
          // load html2pdf from CDN then generate PDF
          loadScript('https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js', function(){
             // slight delay to allow fonts/images
             setTimeout(generate, 500);
          });
          var __basePath = '<?= $base ?: '' ?>';
          var __appId = <?= (int)$myinfo->applicationid ?: $id ?>;
       })();
    </script>
    <?php endif; ?>
   <script>
      // client-side renew handler: call create_payment.php and redirect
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
                     alert('Payment initiation failed.');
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
      </body>
      </html>