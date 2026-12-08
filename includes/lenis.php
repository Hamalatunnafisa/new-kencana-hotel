<?php
/**
 * Lenis smooth scrolling - include before </body> on every page.
 * Self-contained: loads Lenis from CDN, inits once, respects reduced-motion.
 */
?>
<style id="nk-lenis-css">
html.lenis,html.lenis body{height:auto}
.lenis:not(.lenis-autoToggle).lenis-stopped{overflow:clip}
.lenis [data-lenis-prevent],.lenis [data-lenis-prevent-wheel],.lenis [data-lenis-prevent-touch],.lenis [data-lenis-prevent-vertical],.lenis [data-lenis-prevent-horizontal]{overscroll-behavior:contain}
.lenis.lenis-smooth iframe{pointer-events:none}
.lenis.lenis-autoToggle{transition-property:overflow;transition-duration:1ms;transition-behavior:allow-discrete}
html.lenis{scroll-behavior:auto!important}
</style>
<script>
(function(){
  if (window.__nkLenisInit) return;
  window.__nkLenisInit = true;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduce) return;
  var isAdmin = /(^|\/)admin(\/|$)/.test(location.pathname);
  function init(){
    if (window.__nkLenis || typeof Lenis === 'undefined') return;
    var lenis = new Lenis({
      autoRaf: true,
      duration: isAdmin ? 0.9 : 1.1,
      smoothWheel: !isAdmin,
      wheelMultiplier: 1,
      touchMultiplier: 1,
      anchors: { offset: isAdmin ? -80 : -88 }
    });
    window.__nkLenis = lenis;
  }
  if (typeof Lenis !== 'undefined') { init(); return; }
  var s = document.createElement('script');
  s.src = 'https://cdn.jsdelivr.net/npm/lenis@1.3.18/dist/lenis.min.js';
  s.async = true;
  s.onload = init;
  document.head.appendChild(s);
})();
</script>
