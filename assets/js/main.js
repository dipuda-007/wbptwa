document.addEventListener('DOMContentLoaded',function(){
  const modal=document.getElementById('modal');
  const contactBtns=document.querySelectorAll('.contactBtn');
  const closeModal=document.getElementById('closeModal');
  contactBtns.forEach(b=>b.addEventListener('click',()=>modal.style.display='flex'));
  if(closeModal) closeModal.addEventListener('click',()=>modal.style.display='none');
  window.addEventListener('click',e=>{ if(e.target===modal) modal.style.display='none' });

  document.getElementById('contactForm').addEventListener('submit',function(e){
    e.preventDefault();
    alert('Message sent — tutor will contact you soon (demo).');
    modal.style.display='none';
  });

  // Simple client-side search filter (guarded)
  const searchBtn=document.getElementById('searchBtn');
  if(searchBtn){
    searchBtn.addEventListener('click',function(){
      const qEl = document.getElementById('q');
      const cityEl = document.getElementById('city');
      const q = qEl ? qEl.value.toLowerCase().trim() : '';
      const city = cityEl ? cityEl.value : '';
      const cards=document.querySelectorAll('.card');
      cards.forEach(card=>{
        const subject=card.dataset.subject.toLowerCase();
        const c=card.dataset.city;
        const matchQ = q==='' || subject.includes(q) || card.querySelector('h3').textContent.toLowerCase().includes(q);
        const matchCity = city==='' || c===city;
        card.style.display = (matchQ && matchCity) ? '' : 'none';
      });
    });
  }
  
  // Mobile nav toggle
  const navToggle = document.getElementById('navToggle');
  const mainNav = document.getElementById('mainNav');
  if(navToggle && mainNav){
    navToggle.addEventListener('click', ()=>{
      mainNav.classList.toggle('open');
      navToggle.classList.toggle('open');
    });
    // close on link click (mobile)
    mainNav.querySelectorAll('a').forEach(a=>a.addEventListener('click', ()=>{
      if(window.innerWidth < 900){ mainNav.classList.remove('open'); navToggle.classList.remove('open'); }
    }));
  }
  // mobile 'more' menu toggle (for header actions like Dashboard/Logout)
  // mobile nav drawer toggle
  const navToggleMobile = document.getElementById('navToggleMobile');
  const mobileNav = document.getElementById('mobileNav');
  if (navToggleMobile && mobileNav){
    navToggleMobile.addEventListener('click', function(e){
      e.stopPropagation();
      var open = mobileNav.classList.toggle('open');
      mobileNav.setAttribute('aria-hidden', open ? 'false' : 'true');
    });
    // close on outside click
    document.addEventListener('click', function(e){ if (!mobileNav.contains(e.target) && e.target !== navToggleMobile){ mobileNav.classList.remove('open'); mobileNav.setAttribute('aria-hidden','true'); } });
    // close when a link is clicked
    mobileNav.querySelectorAll('a').forEach(a=>a.addEventListener('click', ()=>{ mobileNav.classList.remove('open'); mobileNav.setAttribute('aria-hidden','true'); }));
  }
});
function openProfile(name){alert(name + " — profile demo.");}

// Gallery logic
document.addEventListener('DOMContentLoaded', function(){
  const thumbsContainer = document.getElementById('gThumbs');
  const mainImg = document.getElementById('gImage');
  const thumbs = thumbsContainer ? Array.from(thumbsContainer.querySelectorAll('img')) : [];
  const prevBtn = document.getElementById('gPrev');
  const nextBtn = document.getElementById('gNext');
  const lightbox = document.getElementById('lightbox');
  const lbImage = document.getElementById('lbImage');
  const lbClose = document.getElementById('lbClose');
  const lbPrev = document.getElementById('lbPrev');
  const lbNext = document.getElementById('lbNext');

  try{
    if(thumbs.length===0 || !mainImg) return;

    const normalize = s => {
      if(!s) return '';
      return s.indexOf('%') !== -1 ? s : encodeURI(s);
    };

    // initialize thumbnails src from data-src or existing src
    thumbs.forEach((t,i)=>{ 
      const s = t.dataset.src || t.getAttribute('src') || t.getAttribute('src') || '';
      const url = normalize(s);
      t.style.opacity = '0';
      if(url) t.src = url; 
      t.dataset.index = i; 
      t.addEventListener('load', ()=> t.style.opacity = '1');
    });

    let index = 0;
    function show(i){
      index = (i + thumbs.length) % thumbs.length;
      const raw = thumbs[index].dataset.src || thumbs[index].src || '';
      const src = normalize(raw);
      mainImg.src = src;
      console.log('gallery show', index, src);
      thumbs.forEach(t=>t.classList.remove('active'));
      if(thumbs[index]) thumbs[index].classList.add('active');
    }

    thumbs.forEach(t=>t.addEventListener('click', e=>{ console.log('thumb click', t.dataset.index); show(Number(t.dataset.index)); }));
    if(prevBtn) prevBtn.addEventListener('click', (e)=>{ e.preventDefault(); console.log('prev click'); show(index-1); });
    if(nextBtn) nextBtn.addEventListener('click', (e)=>{ e.preventDefault(); console.log('next click'); show(index+1); });

    // autoplay (faster)
    let autoplay = setInterval(()=> show(index+1), 3000);
    const galleryMain = document.querySelector('.gallery-main');
    if(galleryMain){
      galleryMain.addEventListener('mouseenter', ()=> clearInterval(autoplay));
      galleryMain.addEventListener('mouseleave', ()=> autoplay = setInterval(()=> show(index+1), 3000));
    }

    // initial
    show(0);

    // lightbox (guarded)
    if(mainImg && lightbox && lbImage){
      mainImg.addEventListener('click', ()=>{
        lbImage.src = mainImg.src;
        lightbox.classList.add('open');
        lightbox.setAttribute('aria-hidden','false');
      });
      if(lbClose) lbClose.addEventListener('click', ()=>{ lightbox.classList.remove('open'); lightbox.setAttribute('aria-hidden','true'); });
      if(lbPrev) lbPrev.addEventListener('click', ()=>{ show(index-1); lbImage.src = mainImg.src; });
      if(lbNext) lbNext.addEventListener('click', ()=>{ show(index+1); lbImage.src = mainImg.src; });
      // close on backdrop
      lightbox.addEventListener('click', (e)=>{ if(e.target===lightbox) { lightbox.classList.remove('open'); lightbox.setAttribute('aria-hidden','true'); } });
      // keyboard nav
      document.addEventListener('keydown', (e)=>{
        if(!lightbox.classList.contains('open')) return;
        if(e.key==='ArrowRight') show(index+1);
        if(e.key==='ArrowLeft') show(index-1);
        if(e.key==='Escape') { lightbox.classList.remove('open'); lightbox.setAttribute('aria-hidden','true'); }
        lbImage.src = mainImg.src;
      });
    }
      // No card expand behavior: cards have buttons for navigation now.
  }catch(err){
    console.warn('Gallery init error', err);
  }
});