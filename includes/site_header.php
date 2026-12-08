<?php
$activeMenu = $activeMenu ?? '';
$home = $home ?? (defined('BASE_URL') ? BASE_URL.'/index.php' : '/index.php');
$namaHotel = $namaHotel ?? (defined('APP_NAME') ? APP_NAME : 'New Kencana Hotel');
$alamat = $alamat ?? '';
$wa = $wa ?? '';
$email = $email ?? '';
$cats = $cats ?? [];
$pesanHref = $pesanHref ?? (defined('BASE_URL') ? BASE_URL.'/pages/kamar.php' : '/pages/kamar.php');
?>
<div class="site-header-wrap w-full max-w-[1120px] mx-auto px-4 pb-2 z-50">
  <header class="glass-panel w-full px-4 md:px-6 py-3 flex items-center justify-between relative" data-purpose="site-header">
    <button aria-controls="open-mega-menu" aria-expanded="false" class="flex items-center gap-2.5 text-white py-1 px-1.5 rounded-lg focus:outline-none z-10" id="menu-toggle-btn" type="button">
      <svg class="w-5 h-5 text-white filter drop-shadow" fill="none" id="menu-icon" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" stroke-linejoin="round"></path></svg>
      <span class="hidden sm:inline text-sm font-medium tracking-wide text-crisp" id="menu-btn-text">Menu</span>
    </button>
    <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex flex-col items-center select-none pointer-events-none" data-purpose="brand-logo">
      <span class="text-base md:text-[1.15rem] font-bold tracking-[3px] text-white text-crisp leading-none">NEW KENCANA</span>
      <span class="text-[10px] md:text-[11px] font-semibold tracking-[7px] text-[#7fa6ff] mt-0.5 filter drop-shadow">HOTEL</span>
    </div>
    <div class="flex items-center gap-1.5 sm:gap-2 z-10" data-purpose="header-cta">
      <?php if(function_exists('tamu_user') && tamu_user()): ?>
        <a class="btn-glass p-2.5 text-white inline-flex items-center justify-center" href="<?= h(BASE_URL.'/pages/profil.php') ?>" aria-label="Profil Saya" title="Profil Saya">
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z"/></svg>
        </a>
        <a class="btn-glass px-3 py-2 text-xs md:text-sm font-medium hidden sm:inline-flex" href="<?= h(BASE_URL.'/pages/logout.php') ?>">Keluar</a>
      <?php else: ?>
        <a class="btn-glass p-2.5 text-white inline-flex items-center justify-center" href="<?= h(BASE_URL.'/pages/login.php') ?>" aria-label="Masuk atau Daftar" title="Masuk / Daftar">
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z"/></svg>
        </a>
      <?php endif; ?>
      <a class="btn-solid-white px-4 md:px-6 py-2 text-sm tracking-wide shadow-md inline-flex items-center justify-center font-semibold" href="<?= h($pesanHref) ?>">Pesan</a>
    </div>
  </header>

  <div class="hidden mega-glass-panel mt-3 p-6 md:p-8 transition-all duration-300 opacity-0 transform -translate-y-2" data-purpose="mega-menu-panel" id="open-mega-menu">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 items-start">
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Menu Navigasi</h3>
        <ul class="space-y-2.5 text-sm text-white/90 font-normal">
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link <?= $activeMenu==='beranda'?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h($home) ?>#hero-section">Beranda</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link <?= $activeMenu==='tentang'?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h(BASE_URL.'/pages/tentang.php') ?>">Tentang</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link <?= $activeMenu==='kamar'?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h(BASE_URL.'/pages/kamar.php') ?>">Kamar Hotel</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link <?= $activeMenu==='fasilitas'?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h(BASE_URL.'/pages/fasilitas.php') ?>">Fasilitas</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link <?= $activeMenu==='galeri'?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h(BASE_URL.'/pages/galeri.php') ?>">Galeri</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link <?= $activeMenu==='syarat'?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a></li>
          <?php if(function_exists('tamu_user') && tamu_user()): ?>
          <li class="pt-2 mt-2 border-t border-white/10"><a class="hover:text-white hover:underline transition-colors text-crisp menu-link <?= $activeMenu==='profil'?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h(BASE_URL.'/pages/profil.php') ?>">Profil Saya</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link <?= $activeMenu==='riwayat'?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h(BASE_URL.'/pages/riwayat-pesanan.php') ?>">Riwayat Pesanan</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/logout.php') ?>">Keluar</a></li>
          <?php endif; ?>
        </ul>
      </div>
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Tipe Kamar</h3>
        <ul class="space-y-2.5 text-sm text-white/90 font-normal">
          <?php foreach($cats as $c): if(empty($c['bisa_dipesan_online'])) continue; ?>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/kamar.php?kategori='.urlencode($c['id_kategori'])) ?>"><?= h($c['nama_kategori']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Kontak &amp; Alamat</h3>
        <div class="space-y-2 text-sm text-white/90 leading-relaxed font-normal">
          <p class="text-crisp"><?= h($alamat) ?></p>
          <?php if($wa): ?><p class="text-crisp">WhatsApp: <?= h($wa) ?></p><?php endif; ?>
          <?php if($email): ?><p class="text-crisp"><a class="hover:underline" href="mailto:<?= h($email) ?>"><?= h($email) ?></a></p><?php endif; ?>
        </div>
      </div>
      <div class="relative overflow-hidden rounded-lg border border-white/30 shadow-md h-[180px] lg:h-[190px] w-full photo-empty" data-purpose="menu-visual-preview"><span>Foto dari admin</span></div>
    </div>
  </div>
</div>
