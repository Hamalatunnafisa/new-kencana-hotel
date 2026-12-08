<?php
$__nkLoaderLogo = (defined('BASE_URL') ? BASE_URL : '') . '/assets/img/logo-hotel.png';
?>
<style id="nk-page-loader-style">
#nk-page-loader{position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:#050d26;transition:opacity .5s ease,visibility .5s ease}
#nk-page-loader.nk-light{background:#eef3ff}
#nk-page-loader.nk-hide{opacity:0;visibility:hidden;pointer-events:none}
#nk-page-loader .nk-loader-inner{display:flex;flex-direction:column;align-items:center;gap:18px;padding:24px;text-align:center}
#nk-page-loader .nk-logo-wrap{position:relative;width:96px;height:96px;display:grid;place-items:center}
#nk-page-loader .nk-logo-ring{position:absolute;inset:-8px;border-radius:50%;border:2px solid rgba(127,166,255,.18);border-top-color:#7fa6ff;border-right-color:rgba(127,166,255,.55);animation:nkSpin 1.1s linear infinite}
#nk-page-loader .nk-logo-glow{position:absolute;inset:10px;border-radius:50%;background:radial-gradient(circle,rgba(127,166,255,.22),rgba(127,166,255,0) 70%);animation:nkPulse 1.8s ease-in-out infinite}
#nk-page-loader .nk-logo{position:relative;width:72px;height:72px;object-fit:contain;filter:drop-shadow(0 8px 24px rgba(0,0,0,.35));animation:nkFloat 1.8s ease-in-out infinite}
#nk-page-loader .nk-loader-text{font:600 11px/1.2 Inter,system-ui,sans-serif;letter-spacing:3px;text-transform:uppercase;color:rgba(255,255,255,.72)}
#nk-page-loader .nk-loader-sub{font:500 12px/1.2 Inter,system-ui,sans-serif;color:rgba(127,166,255,.9);letter-spacing:.5px}
#nk-page-loader.nk-light .nk-loader-text{color:rgba(11,27,69,.58)}
#nk-page-loader.nk-light .nk-loader-sub{color:rgba(29,58,133,.85)}
#nk-page-loader.nk-light .nk-logo-ring{border-color:rgba(11,27,69,.12);border-top-color:#1d3a85;border-right-color:rgba(29,58,133,.5)}
#nk-page-loader.nk-light .nk-logo-glow{background:radial-gradient(circle,rgba(29,58,133,.14),rgba(29,58,133,0) 70%)}
#nk-page-loader.nk-light .nk-logo{filter:drop-shadow(0 8px 20px rgba(11,27,69,.18))}
@keyframes nkSpin{to{transform:rotate(360deg)}}
@keyframes nkPulse{0%,100%{transform:scale(.92);opacity:.65}50%{transform:scale(1.08);opacity:1}}
@keyframes nkFloat{0%,100%{transform:translateY(0) scale(1)}50%{transform:translateY(-2px) scale(1.02)}}
@media (prefers-reduced-motion:reduce){
  #nk-page-loader,#nk-page-loader .nk-logo-ring,#nk-page-loader .nk-logo-glow,#nk-page-loader .nk-logo{animation:none!important;transition:none!important}
  #nk-page-loader .nk-logo-ring{border-top-color:#7fa6ff}
}
</style>
<div id="nk-page-loader" aria-hidden="true">
  <div class="nk-loader-inner">
    <div class="nk-logo-wrap">
      <div class="nk-logo-glow"></div>
      <div class="nk-logo-ring"></div>
      <img class="nk-logo" src="<?= htmlspecialchars($__nkLoaderLogo, ENT_QUOTES, 'UTF-8') ?>" alt="New Kencana Hotel" width="72" height="72">
    </div>
    <div class="nk-loader-sub">New Kencana Hotel</div>
    <div class="nk-loader-text">Memuat</div>
  </div>
</div>
<script>
(function(){
  try{
    var l=document.getElementById('nk-page-loader');
    var t=document.documentElement.getAttribute('data-theme');
    if(l && t==='light') l.classList.add('nk-light');
  }catch(e){}
})();
(function(){
  var l=document.getElementById('nk-page-loader');
  if(!l) return;
  function hide(){ if(!l||l.classList.contains('nk-hide')) return; l.classList.add('nk-hide'); setTimeout(function(){ if(l&&l.parentNode) l.parentNode.removeChild(l); },550); }
  if(document.readyState==='complete'){ hide(); }
  else { window.addEventListener('load', hide, {once:true}); }
  setTimeout(hide, 4000);
})();
</script>
