<?php
$namaHotel = $namaHotel ?? (defined('APP_NAME') ? APP_NAME : 'New Kencana Hotel');
$alamat = $alamat ?? '';
$waLink = $waLink ?? '#';
?>
<footer class="w-full max-w-[1120px] mx-auto px-4 pb-12">
  <div class="glass-panel p-8 md:p-10">
    <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
      <div>
        <div class="text-base font-bold tracking-[3px] text-white text-crisp">NEW KENCANA</div>
        <div class="text-[10px] font-semibold tracking-[6px] text-[#7fa6ff]">HOTEL</div>
        <p class="text-xs text-white/80 mt-2"><?= h($alamat) ?></p>
      </div>
      <div class="flex items-center gap-3">
        <a class="btn-glass px-4 py-2 text-sm font-medium" href="<?= h($waLink) ?>" target="_blank" rel="noopener">WhatsApp</a>
        <a class="btn-solid-white px-4 py-2 text-sm font-semibold" href="<?= h(BASE_URL.'/pages/kamar.php') ?>">Pesan Kamar</a>
      </div>
    </div>
    <div class="mt-6 pt-4 border-t border-white/15 text-xs text-white/75 flex flex-col sm:flex-row gap-2 sm:items-center sm:justify-between">
      <p>© <?= date('Y') ?> <?= h($namaHotel) ?>. Hak Cipta Dilindungi.</p>
      <a class="hover:text-white transition-colors" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a>
    </div>
  </div>
</footer>
<script>
(function(){
  var menuBtn=document.getElementById('menu-toggle-btn'), megaMenu=document.getElementById('open-mega-menu'), menuIcon=document.getElementById('menu-icon');
  function openMenu(){ if(!megaMenu) return; megaMenu.classList.remove('hidden'); requestAnimationFrame(function(){ megaMenu.classList.remove('opacity-0','-translate-y-2'); megaMenu.classList.add('opacity-100','translate-y-0'); }); if(menuBtn) menuBtn.setAttribute('aria-expanded','true'); if(menuIcon) menuIcon.innerHTML='<path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"></path>'; }
  function closeMenu(){ if(!megaMenu) return; megaMenu.classList.remove('opacity-100','translate-y-0'); megaMenu.classList.add('opacity-0','-translate-y-2'); if(menuBtn) menuBtn.setAttribute('aria-expanded','false'); if(menuIcon) menuIcon.innerHTML='<path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" stroke-linejoin="round"></path>'; setTimeout(function(){ if(menuBtn && menuBtn.getAttribute('aria-expanded')==='false') megaMenu.classList.add('hidden'); },300); }
  if(menuBtn && megaMenu){
    menuBtn.addEventListener('click',function(e){ e.stopPropagation(); var closed=megaMenu.classList.contains('hidden')||megaMenu.classList.contains('opacity-0'); closed?openMenu():closeMenu(); });
    document.addEventListener('click',function(e){ if(!megaMenu.contains(e.target) && !menuBtn.contains(e.target) && !megaMenu.classList.contains('hidden')) closeMenu(); });
    megaMenu.querySelectorAll('.menu-link').forEach(function(a){ a.addEventListener('click', closeMenu); });
  }
})();
</script>
<?php include __DIR__ . '/lenis.php'; ?>
