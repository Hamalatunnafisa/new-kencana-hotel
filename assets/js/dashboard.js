(function(){
  var root = document.documentElement;
  function current(){ return root.dataset.theme || 'dark'; }
  function themeIcon(t){
    return t === 'dark'
      ? '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/></svg>'
      : '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/></svg>';
  }
  function apply(t){
    root.dataset.theme = t;
    try { localStorage.setItem('theme', t); localStorage.setItem('kc_theme', t); } catch(e){}
    var btn = document.getElementById('themeBtn');
    if (btn) btn.innerHTML = themeIcon(t);
  }
  var saved = 'dark';
  try { saved = localStorage.getItem('kc_theme') || localStorage.getItem('theme') || current(); } catch(e){}
  apply(saved);
  var themeBtn = document.getElementById('themeBtn');
  if (themeBtn) themeBtn.addEventListener('click', function(){ apply(current() === 'dark' ? 'light' : 'dark'); });

  var menuBtn = document.getElementById('menuBtn');
  var overlay = document.getElementById('overlay');
  var sideToggle = document.getElementById('sideToggle');
  function isMobile(){ return window.matchMedia('(max-width: 980px)').matches; }
  function closeMenu(){ document.body.classList.remove('menu-open'); if(menuBtn) menuBtn.setAttribute('aria-expanded','false'); }
  function openMenu(){ document.body.classList.add('menu-open'); if(menuBtn) menuBtn.setAttribute('aria-expanded','true'); }
  function setCollapsed(v){
    document.body.classList.toggle('sidebar-collapsed', !!v);
    try { localStorage.setItem('sidebar-collapsed', v ? '1' : '0'); } catch(e){}
  }
  try { if(!isMobile() && localStorage.getItem('sidebar-collapsed') === '1') document.body.classList.add('sidebar-collapsed'); } catch(e){}

  function toggleNav(){
    if (isMobile()) { document.body.classList.contains('menu-open') ? closeMenu() : openMenu(); }
    else { setCollapsed(!document.body.classList.contains('sidebar-collapsed')); }
  }
  if (menuBtn) menuBtn.addEventListener('click', toggleNav);
  if (sideToggle) sideToggle.addEventListener('click', toggleNav);
  if (overlay) overlay.addEventListener('click', closeMenu);
  document.addEventListener('keydown', function(e){ if(e.key === 'Escape') closeMenu(); });
  var nav = document.querySelector('.side .nav');
  if (nav) nav.addEventListener('click', function(e){ if(e.target.closest('a') && isMobile()) closeMenu(); });
  window.addEventListener('resize', function(){ if(!isMobile()) closeMenu(); });

  // Realtime WIB greeting (dashboard)
  (function(){
    var el = document.getElementById('greetText');
    if(!el) return;
    var name = el.getAttribute('data-name') || '';
    function wibGreeting(){
      var now = new Date();
      var utc = now.getTime() + (now.getTimezoneOffset() * 60000);
      var wib = new Date(utc + (7 * 3600000));
      var h = wib.getHours();
      var g = (h < 11) ? 'Selamat pagi' : (h < 15) ? 'Selamat siang' : (h < 19) ? 'Selamat sore' : 'Selamat malam';
      el.textContent = name ? (g + ', ' + name) : g;
    }
    wibGreeting();
    setInterval(wibGreeting, 30000);
  })();
})();