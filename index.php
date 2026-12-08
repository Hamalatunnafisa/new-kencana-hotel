<?php
require_once __DIR__ . '/config/app.php';

$jamIn = cfg('jam_checkin','14:00');
$jamOut = cfg('jam_checkout','12:00');
$hargaExtra = (int)cfg('harga_extra_bed', 100000);
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));

$cats = $pdo->query("SELECT k.*, 
  (SELECT MIN(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_min,
  (SELECT SUM(t.kapasitas) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS kap_total,
  (SELECT COUNT(*) FROM tb_kamar km JOIN tb_tipe_kamar t ON t.id_tipe=km.id_tipe WHERE t.id_kategori=k.id_kategori AND km.status_kamar='Available') AS kamar_tersedia,
  (SELECT COUNT(*) FROM tb_kamar km JOIN tb_tipe_kamar t ON t.id_tipe=km.id_tipe WHERE t.id_kategori=k.id_kategori) AS kamar_total
  FROM tb_kategori_kamar k
  WHERE k.id_kategori <> 'STD' AND k.nama_kategori NOT LIKE '%Standard%'
  ORDER BY harga_min ASC, k.nama_kategori ASC")->fetchAll();

$tipeByKat=[]; $fasByTipe=[];
try {
  $st = $pdo->query("SELECT t.* FROM tb_tipe_kamar t ORDER BY t.harga ASC, t.jenis_tempat_tidur ASC");
  foreach($st as $t){ $tipeByKat[$t['id_kategori']][]=$t; }
  $st = $pdo->query("SELECT tf.id_tipe, fk.nama_fasilitas FROM tb_tipe_fasilitas tf JOIN tb_fasilitas_kamar fk ON fk.id_fasilitas_kamar=tf.id_fasilitas_kamar ORDER BY fk.nama_fasilitas");
  foreach($st as $r){ $fasByTipe[$r['id_tipe']][]=$r['nama_fasilitas']; }
} catch(Throwable $e){}

$galeri=[];
try{
  $st=$pdo->query("SELECT * FROM tb_galeri ORDER BY urutan ASC, id_foto ASC LIMIT 12");
  $galeri=$st->fetchAll();
}catch(Throwable $e){}

$namaHotel = konten('nama_hotel', defined('APP_NAME')?APP_NAME:'New Kencana Hotel');
$alamat = konten('alamat', 'Jl. Pujowiyoto No.1, Purbalingga Wetan, Purbalingga, Jawa Tengah');
$telp = konten('telepon', '0815 6818 577');
$wa = konten('whatsapp', $telp);
$email = konten('email', 'info@newkencanahotel.com');
$ig = konten('instagram', '');
$tentang = konten('tentang', 'Kamar bersih, harga bersahabat, dan pelayanan hangat untuk perjalanan bisnis maupun liburan keluarga Anda di jantung kota Purbalingga.');

$roomImages = [];
$heroBg = '';
$waNum = preg_replace('/[^0-9]/','',$wa); if(strpos($waNum,'0')===0) $waNum = '62'.substr($waNum,1);
$igUrl = 'https://www.instagram.com/newkencanahotel.pbg/';
$tiktokUrl = 'https://www.tiktok.com/@hotelkencana.pbg';
$waText = rawurlencode("Halo $namaHotel, saya ingin menanyakan ketersediaan dan melakukan pemesanan kamar. Mohon info kamar yang tersedia, harga, dan cara reservasinya. Terima kasih.");
$waLink = "https://wa.me/{$waNum}?text={$waText}";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title><?= h($namaHotel) ?> - Purbalingga, Jawa Tengah</title>
<meta name="description" content="<?= h(mb_strimwidth(strip_tags($tentang),0,160,'…','UTF-8')) ?>">
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
  tailwind.config = { theme:{ extend:{ fontFamily:{sans:['Inter','sans-serif']}, colors:{brandNavy:'#0b1b45',brandDark:'#050d26',brandAccent:'#7fa6ff'}, borderRadius:{'custom':'10px'} } } }
</script>
<style>
:root{--glass-bg:rgba(9,18,43,.15);--glass-border:rgba(255,255,255,.30);--glass-shadow:0 10px 40px rgba(0,0,0,.28);--glass-inset:inset 0 1px 0 rgba(255,255,255,.20);}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:"Inter",sans-serif;background-color:#050d26;color:#fff;overflow-x:hidden;margin:0;padding:0;-webkit-font-smoothing:antialiased;transition:background-color .25s ease,color .25s ease}
.hotel-backdrop{position:fixed;inset:0;z-index:-10;background:linear-gradient(rgba(5,13,38,.50),rgba(11,27,69,.62)), url('<?= h(BASE_URL.'/assets/img/bg-hero.jpg') ?>') center/cover no-repeat;transform:translateZ(0)}
.glass-panel,.mega-glass-panel{background:rgba(9,18,43,.15)!important;background-color:rgba(255,255,255,.12);backdrop-filter:blur(18px) saturate(140%)!important;-webkit-backdrop-filter:blur(18px) saturate(140%)!important;border:1px solid rgba(255,255,255,.30)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.20),0 10px 40px rgba(0,0,0,.28)!important;border-radius:10px!important}
.glass-panel-interactive:hover{background:rgba(255,255,255,.20)!important;border-color:rgba(255,255,255,.45)!important}
.btn-solid-white{background:rgba(255,255,255,.96);color:#0b1b45;font-weight:600;border-radius:8px;transition:all .2s ease}
.btn-solid-white:hover{background:#fff;box-shadow:0 0 20px rgba(255,255,255,.45);transform:translateY(-1px)}
.btn-glass{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.30);color:#fff;border-radius:8px;backdrop-filter:blur(18px) saturate(140%);-webkit-backdrop-filter:blur(18px) saturate(140%);box-shadow:inset 0 1px 0 rgba(255,255,255,.20);transition:all .2s ease}
.btn-glass:hover{background:rgba(255,255,255,.24);border-color:rgba(255,255,255,.55);transform:translateY(-1px)}
.glass-input{background:rgba(5,13,38,.40)!important;border:1px solid rgba(255,255,255,.30)!important;border-radius:10px!important;color:#fff!important;outline:none;backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);box-shadow:inset 0 1px 2px rgba(0,0,0,.25)}
.glass-input:focus{border-color:#7fa6ff!important;background:rgba(8,18,50,.65)!important}
.glass-input option{background:#0b1b45;color:#fff}
.text-crisp{text-shadow:0 1px 3px rgba(0,0,0,.60)}
.site-header-wrap{position:sticky;top:0;z-index:60;padding-top:12px}
.main-pad{padding-top:8px}
.room-carousel{display:flex;gap:20px;overflow-x:auto;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;padding:4px 2px 10px;scrollbar-width:thin}
.room-carousel::-webkit-scrollbar{height:3px}
.room-carousel::-webkit-scrollbar-thumb{background:rgba(127,166,255,.45);border-radius:99px}
.room-card{flex:0 0 360px;max-width:86vw;scroll-snap-align:start}
@media(min-width:1024px){.room-card{flex-basis:400px}}
.gallery-carousel{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;padding:4px 2px 8px;scrollbar-width:thin;scrollbar-color:rgba(127,166,255,.25) transparent}
.gallery-carousel::-webkit-scrollbar{height:2px}
.gallery-carousel::-webkit-scrollbar-thumb{background:rgba(127,166,255,.25);border-radius:99px}
.gallery-card{flex:0 0 62vw;max-width:320px;aspect-ratio:16/10;scroll-snap-align:start;border-radius:8px}
@media(min-width:768px){.gallery-card{flex-basis:280px;max-width:280px}}
@media(min-width:1024px){.gallery-card{flex-basis:320px;max-width:320px}}
.photo-empty{background:linear-gradient(135deg,rgba(127,166,255,.18),rgba(11,27,69,.25));display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);font-size:12px;letter-spacing:.04em}
/* booking section putih */
.booking-white{background:#ffffff !important;color:#0b1b45 !important;border:1px solid rgba(11,27,69,.12) !important;box-shadow:0 10px 30px rgba(11,27,69,.10) !important;backdrop-filter:none !important;-webkit-backdrop-filter:none !important}
.booking-white label{color:#1d3a85 !important;text-shadow:none !important}
.booking-white .glass-input{background:#f8faff !important;border:1px solid rgba(11,27,69,.18) !important;color:#0b1b45 !important;box-shadow:none !important}
.booking-white .glass-input:focus{background:#fff !important;border-color:#1d3a85 !important}
.booking-white .btn-solid-white{background:#0b1b45 !important;color:#fff !important}
.booking-white .btn-solid-white:hover{background:#1d3a85 !important}
/* scrollbar setipis mungkin */
*{scrollbar-width:thin;scrollbar-color:rgba(127,166,255,.25) transparent}
*::-webkit-scrollbar{width:3px;height:3px}
*::-webkit-scrollbar-track{background:transparent}
*::-webkit-scrollbar-thumb{background:rgba(127,166,255,.25);border-radius:99px}
.social-link{width:36px;height:36px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.2);color:#fff;transition:.2s}
.social-link:hover{background:rgba(255,255,255,.22);transform:translateY(-1px)}
@media (prefers-reduced-motion: reduce){html{scroll-behavior:auto}}
</style>
</head>
<body class="min-h-screen text-white antialiased selection:bg-[#7fa6ff] selection:text-[#0b1b45]">
<?php include __DIR__ . '/includes/page-loader.php'; ?>
<div aria-hidden="true" class="hotel-backdrop"></div>

<div class="site-header-wrap w-full max-w-[1120px] mx-auto px-4 pb-2 z-50">
  <header class="glass-panel w-full px-4 md:px-6 py-3 flex items-center justify-between relative" data-purpose="site-header">
    <button aria-controls="open-mega-menu" aria-expanded="false" class="flex items-center gap-2.5 text-white hover:text-white transition-colors duration-150 py-1 px-1.5 rounded-lg focus:outline-none z-10" id="menu-toggle-btn" type="button">
      <svg class="w-5 h-5 text-white filter drop-shadow transition-transform duration-200" fill="none" id="menu-icon" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" stroke-linejoin="round"></path></svg>
      <span class="hidden sm:inline text-sm font-medium tracking-wide text-crisp" id="menu-btn-text">Menu</span>
    </button>
    <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex flex-col items-center select-none pointer-events-none" data-purpose="brand-logo">
      <span class="text-base md:text-[1.15rem] font-bold tracking-[3px] text-white text-crisp leading-none">NEW KENCANA</span>
      <span class="text-[10px] md:text-[11px] font-semibold tracking-[7px] text-[#7fa6ff] mt-0.5 filter drop-shadow">HOTEL</span>
    </div>
    <div class="flex items-center gap-1.5 sm:gap-2 z-10" data-purpose="header-cta">
      <?php if(function_exists('tamu_user') && tamu_user()): $tu=tamu_user(); ?>
        <a class="btn-glass px-3 md:px-4 py-2 text-xs md:text-sm font-medium hidden sm:inline-flex" href="<?= h(BASE_URL.'/pages/riwayat-pesanan.php') ?>" title="Riwayat Pesanan Saya">Halo, <?= h(mb_strimwidth($tu['nama'],0,14,'…','UTF-8')) ?></a>
        <a class="btn-glass px-3 py-2 text-xs md:text-sm font-medium" href="<?= h(BASE_URL.'/pages/logout.php') ?>">Keluar</a>
      <?php else: ?>
        <a class="btn-glass p-2.5 sm:p-2.5 text-white inline-flex items-center justify-center" href="<?= h(BASE_URL.'/pages/login.php') ?>" aria-label="Masuk atau Daftar" title="Masuk / Daftar">
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.118a7.5 7.5 0 0 1 15 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.5-1.632Z"/></svg>
        </a>
      <?php endif; ?>
      <a class="btn-solid-white px-4 md:px-6 py-2 text-sm tracking-wide shadow-md inline-flex items-center justify-center font-semibold" href="<?= h(BASE_URL.'/pages/kamar.php') ?>">Pesan</a>
    </div>
  </header>

  <div class="hidden mega-glass-panel mt-3 p-6 md:p-8 transition-all duration-300 opacity-0 transform -translate-y-2" data-purpose="mega-menu-panel" id="open-mega-menu">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 items-start">
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Menu Navigasi</h3>
        <ul class="space-y-2.5 text-sm text-white/90 font-normal">
          <li><a class="hover:text-white hover:underline transition-colors text-crisp font-semibold text-[#7fa6ff] menu-link" href="#hero-section">Beranda</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/tentang.php') ?>">Tentang</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="#room-section">Kamar Hotel</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/kontak.php') ?>">Kontak</a></li>
          <?php if(function_exists('tamu_user') && tamu_user()): $tu=tamu_user(); ?>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/riwayat-pesanan.php') ?>">Riwayat Pesanan Saya</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/cek-pesanan.php') ?>">Cek Pesanan (Kode)</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/logout.php') ?>">Keluar</a></li>
          <?php else: ?>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/login.php') ?>">Masuk Tamu</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/register.php') ?>">Daftar Akun</a></li>
          <?php endif; ?>
        </ul>
      </div>
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Tipe Kamar</h3>
        <ul class="space-y-2.5 text-sm text-white/90 font-normal">
          <?php foreach($cats as $c): if(!$c['bisa_dipesan_online']) continue; ?>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="#room-<?= h($c['id_kategori']) ?>"><?= h($c['nama_kategori']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Kontak &amp; Alamat</h3>
        <div class="space-y-2 text-sm text-white/90 leading-relaxed font-normal">
          <p class="text-crisp"><?= h($alamat) ?></p>
          <p class="text-white/90 text-sm text-crisp">WhatsApp: <?= h($wa) ?></p>
          <p class="text-white/90 text-sm text-crisp">Telepon: <?= h($telp) ?></p>
          <?php if($email): ?><p class="text-white/90 text-sm text-crisp"><a class="hover:underline" href="mailto:<?= h($email) ?>"><?= h($email) ?></a></p><?php endif; ?>
        </div>
      </div>
      <div class="relative overflow-hidden rounded-lg border border-white/30 shadow-md h-[180px] lg:h-[190px] w-full" style="background:url('<?= asset('img/kamar/room.jpg') ?>') center 68% / cover no-repeat;" aria-label="Foto kamar"></div>
    </div>
  </div>
</div>

<section class="w-full max-w-[1120px] mx-auto px-4 pt-10 md:pt-16 pb-16 relative main-pad" data-purpose="hero-banner" id="hero-section">
  <div class="max-w-3xl space-y-6">
    <div class="inline-flex items-center gap-2"><span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] drop-shadow">PURBALINGGA, JAWA TENGAH</span></div>
    <h1 class="text-2xl sm:text-3xl md:text-4xl lg:text-[2.6rem] font-light tracking-tight text-white leading-[1.22] text-crisp">Memberikan Pengalaman <br class="hidden sm:inline"><span class="font-semibold text-white">Menginap Senyaman di Rumah</span></h1>
    <p class="text-white/90 text-sm md:text-base font-light max-w-xl leading-relaxed text-crisp"><?= h($tentang) ?></p>
    <div class="pt-4 flex items-center gap-4 flex-wrap">
      <a class="btn-solid-white px-8 py-3.5 text-sm tracking-wide shadow-lg inline-flex items-center justify-center font-semibold" href="#room-section">Lihat Kamar</a>
    </div>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-24" data-purpose="booking-bar" id="booking-engine">
  <div class="mega-glass-panel p-6 md:p-8">
    <form class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end" action="<?= h(BASE_URL.'/pages/kamar.php') ?>" method="get">
      <div class="space-y-2"><label class="block text-[11px] font-semibold uppercase tracking-[3px] text-[#7fa6ff] drop-shadow" for="check-in-date">CHECK-IN</label><input class="glass-input w-full px-3 py-2.5 text-sm text-white font-medium focus:outline-none" id="check-in-date" name="checkin" type="date" value="<?= h($today) ?>"></div>
      <div class="space-y-2"><label class="block text-[11px] font-semibold uppercase tracking-[3px] text-[#7fa6ff] drop-shadow" for="check-out-date">CHECK-OUT</label><input class="glass-input w-full px-3 py-2.5 text-sm text-white font-medium focus:outline-none" id="check-out-date" name="checkout" type="date" value="<?= h($tomorrow) ?>"></div>
      <div class="space-y-2"><label class="block text-[11px] font-semibold uppercase tracking-[3px] text-[#7fa6ff] drop-shadow" for="kategori-pilih">TIPE KAMAR</label><select class="glass-input w-full px-3 py-2.5 text-sm text-white font-medium focus:outline-none" id="kategori-pilih" name="kategori"><?php foreach($cats as $c): if(!$c['bisa_dipesan_online']) continue; ?><option value="<?= h($c['id_kategori']) ?>"><?= h($c['nama_kategori']) ?></option><?php endforeach; ?></select></div>
      <div class="space-y-2"><label class="block text-[11px] font-semibold uppercase tracking-[3px] text-[#7fa6ff] drop-shadow" for="adult-count">TAMU</label><select class="glass-input w-full px-3 py-2.5 text-sm text-white font-medium focus:outline-none" id="adult-count" name="dewasa"><option value="1">1 orang</option><option selected value="2">2 orang</option><option value="3">3 orang</option><option value="4">4+ orang</option></select></div>
      <div><button class="btn-solid-white w-full py-2.5 px-4 text-sm font-semibold tracking-wide flex items-center justify-center gap-2" type="submit"><span>Cek Ketersediaan</span></button></div>
    </form>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-20" id="about-section">
  <div class="glass-panel p-8 md:p-10 grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
    <div class="md:col-span-2">
      <span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] block mb-2 drop-shadow">TENTANG HOTEL</span>
      <h2 class="text-3xl font-normal text-white text-crisp mb-3"><?= h($namaHotel) ?></h2>
      <p class="text-white/90 text-sm md:text-base leading-relaxed text-crisp"><?= h($tentang) ?></p>
    </div>
    <div class="space-y-3 text-sm">
      <div class="glass-panel p-4"><div class="text-[#7fa6ff] text-[11px] tracking-[2px] font-semibold">CHECK-IN</div><div class="text-lg font-semibold"><?= h($jamIn) ?> WIB</div></div>
      <div class="glass-panel p-4"><div class="text-[#7fa6ff] text-[11px] tracking-[2px] font-semibold">CHECK-OUT</div><div class="text-lg font-semibold"><?= h($jamOut) ?> WIB</div></div>
      <div class="glass-panel p-4"><div class="text-[#7fa6ff] text-[11px] tracking-[2px] font-semibold">RESEPSIONIS</div><div class="text-lg font-semibold">24 Jam</div></div>
    </div>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-28" data-purpose="room-carousel-section" id="room-section">
  <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
    <div>
      <span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] block mb-2 drop-shadow">AKOMODASI</span>
      <h2 class="text-3xl md:text-4xl font-normal text-white text-crisp">Tipe Kamar Hotel</h2>
      <p class="text-white/90 text-sm mt-1 text-crisp">Pilihan kamar sesuai kebutuhan menginap Anda dengan tarif dari database.</p>
    </div>
  </div>
  <div class="room-carousel" id="room-cards-container">
    <?php if(!$cats): ?>
      <div class="glass-panel p-8 col-span-full text-center text-white/80">Data kamar belum tersedia.</div>
    <?php endif; ?>
    <?php foreach($cats as $idx=>$c):
      $tipes = $tipeByKat[$c['id_kategori']] ?? [];
      $hargaMin = (int)($c['harga_min'] ?? 0);
      $img = '';
      $localMap = ['DLX'=>'assets/img/kamar/deluxe.jpeg','SMT'=>'assets/img/kamar/smart.jpeg','SUP'=>'assets/img/kamar/superior.jpeg'];
      if (!empty($localMap[$c['id_kategori']])) { $img = BASE_URL.'/'.$localMap[$c['id_kategori']]; }
      if ($img==='' && !empty($c['foto'])) { $img = preg_match('~^https?://~',$c['foto']) ? $c['foto'] : BASE_URL.'/'.ltrim($c['foto'],'/'); }
      $desc = $c['deskripsi'] ?: ('Kenyamanan menginap di '.$c['nama_kategori'].' '.$namaHotel.'.');
      $beds=[]; $fset=[]; $sizes=[]; $kap=0;
      foreach($tipes as $t){ $beds[$t['jenis_tempat_tidur']]=true; $kap=max($kap,(int)$t['kapasitas']); $sizes[]=(float)$t['ukuran']; foreach(($fasByTipe[$t['id_tipe']]??[]) as $f){ $fset[$f]=true; } }
      $bedTxt = implode(' / ', array_keys($beds));
      $sizeTxt = $sizes ? (min($sizes)==max($sizes) ? (rtrim(rtrim(number_format(min($sizes),1,'.',''),'0'),'.').' m²') : (rtrim(rtrim(number_format(min($sizes),1,'.',''),'0'),'.').'–'.rtrim(rtrim(number_format(max($sizes),1,'.',''),'0'),'.').' m²')) : '';
      $avail = (int)$c['kamar_tersedia']; $total = (int)$c['kamar_total'];
      $online = (int)$c['bisa_dipesan_online'] === 1;
    ?>
    <article class="room-card glass-panel overflow-hidden flex flex-col justify-between group" id="room-<?= h($c['id_kategori']) ?>">
      <div>
        <div class="relative h-[210px] w-full overflow-hidden">
          <?php if($img): ?><img alt="<?= h($c['nama_kategori']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="<?= h($img) ?>">
          <?php else: ?><div class="w-full h-full photo-empty">Foto kamar (dari admin)</div><?php endif; ?>
          <?php if($avail>0): ?><div class="absolute top-3 left-3 bg-[#050d26]/70 border border-white/30 backdrop-blur-md px-3 py-1 text-[11px] text-white tracking-wider font-medium rounded-lg text-crisp">Tersedia <?= $avail ?> kamar</div>
          <?php else: ?><div class="absolute top-3 left-3 bg-[#050d26]/70 border border-white/30 backdrop-blur-md px-3 py-1 text-[11px] text-white tracking-wider font-medium rounded-lg text-crisp"><?= $online?'Info Kamar':'Tidak tersedia online' ?></div><?php endif; ?>
          <?php if($sizeTxt): ?><div class="absolute bottom-3 right-3 bg-black/60 backdrop-blur-sm px-2.5 py-1 text-xs text-white font-mono rounded-lg border border-white/20 text-crisp"><?= h($sizeTxt) ?></div><?php endif; ?>
        </div>
        <div class="p-5 md:p-6">
          <div class="flex items-baseline justify-between mb-2 gap-3">
            <h3 class="text-[18px] font-medium text-white tracking-wide text-crisp"><?= h($c['nama_kategori']) ?></h3>
            <div class="text-right">
              <span class="text-[12px] text-white/90 block -mb-1 text-crisp">Mulai dari</span>
              <span class="text-lg font-bold text-white text-crisp"><?= h($hargaMin?rp($hargaMin):'-') ?></span>
              <span class="text-[11px] text-white/90 text-crisp">/malam</span>
            </div>
          </div>
          <p class="text-[13px] text-white/90 leading-[1.75] mb-4 text-crisp"><?= h($desc) ?></p>
          <ul class="space-y-2.5 text-[13px] text-white/90 font-light border-t border-white/15 pt-4 mb-4">
            <?php if($kap>0): ?><li class="flex items-center gap-2 text-crisp"><span class="text-[#7fa6ff] text-[10px]">■</span> Kapasitas hingga <?= $kap ?> orang</li><?php endif; ?>
            <?php if($bedTxt): ?><li class="flex items-center gap-2 text-crisp"><span class="text-[#7fa6ff] text-[10px]">■</span> <?= h($bedTxt) ?></li><?php endif; ?>
            <?php $i=0; foreach(array_slice(array_keys($fset),0,4) as $f): $i++; ?><li class="flex items-center gap-2 text-crisp"><span class="text-[#7fa6ff] text-[10px]">■</span> <?= h($f) ?></li><?php endforeach; ?>
            <?php if($hargaExtra>0): ?><li class="flex items-center gap-2 text-crisp"><span class="text-[#7fa6ff] text-[10px]">■</span> Extra bed tersedia (<?= h(rp($hargaExtra)) ?>)</li><?php endif; ?>
          </ul>
        </div>
      </div>
      <div class="p-5 md:p-6 pt-0">
        <?php if($online): ?>
          <a class="<?= $idx%2===0?'btn-solid-white':'btn-glass' ?> w-full py-2.5 text-xs uppercase tracking-wider font-semibold flex items-center justify-center" href="<?= h(BASE_URL.'/pages/kamar.php?kategori='.urlencode($c['id_kategori'])) ?>#booking">Pesan Kamar</a>
        <?php else: ?>
          <a class="btn-glass w-full py-2.5 text-xs uppercase tracking-wider font-semibold flex items-center justify-center" href="<?= h($waLink) ?>" target="_blank" rel="noopener">Hubungi Resepsionis</a>
        <?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-28" data-purpose="gallery-showcase" id="gallery-section">
  <div class="flex items-baseline justify-between mb-6">
    <div>
      <span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] block mb-1 drop-shadow">SUASANA HOTEL</span>
      <h3 class="text-2xl font-light text-white text-crisp">Galeri <?= h($namaHotel) ?></h3>
    </div>
    <span class="text-xs text-white/90 text-crisp">Purbalingga</span>
  </div>
  <div class="gallery-carousel" id="gallery-carousel">
    <?php
      $galImgs = [];
      foreach($galeri as $g){
        $f = $g['nama_berkas'] ?? ''; if($f==='') continue;
        $src = preg_match('~^https?://~',$f)?$f:BASE_URL.'/'.ltrim($f,'/');
        $cap = trim((string)($g['caption'] ?? ''));
        $galImgs[] = ['src'=>$src, 'caption'=>$cap];
      }
      if(!$galImgs): for($i=0;$i<4;$i++): ?>
        <div class="gallery-card glass-panel relative overflow-hidden border border-white/30 photo-empty">Foto galeri</div>
      <?php endfor; else:
      $gLabels = ['Suasana Kamar','Interior Nyaman','Fasilitas Hotel','Area Hotel','Sudut Kamar','Galeri Hotel'];
      foreach($galImgs as $gi=>$it): $label = ($it['caption'] !== '') ? $it['caption'] : ($gLabels[$gi] ?? 'Galeri Hotel'); ?>
      <div class="gallery-card glass-panel relative overflow-hidden border border-white/30 group">
        <img alt="<?= h($label) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" src="<?= h($it['src']) ?>" loading="lazy">
        <div class="absolute inset-0 bg-gradient-to-t from-black/45 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity flex items-end p-3"><span class="text-[11px] text-white font-medium text-crisp"><?= h($label) ?></span></div>
      </div>
    <?php endforeach; endif; ?>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-28" data-purpose="stay-policies" id="policy-section">
  <div class="mb-10">
    <span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] block mb-2 drop-shadow">INFORMASI PENTING</span>
    <h2 class="text-3xl font-light text-white text-crisp">Kebijakan Menginap</h2>
  </div>
  <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    <div class="glass-panel p-7"><div class="text-[#7fa6ff] font-mono text-[12px] font-semibold tracking-[2px] mb-2 drop-shadow">01 / WAKTU</div><h4 class="text-[18px] font-medium text-white mb-2 text-crisp">Check-in &amp; Check-out</h4><p class="text-[13px] text-white/90 leading-[1.75] text-crisp">Check-in mulai pukul <strong><?= h($jamIn) ?> WIB</strong> dan check-out maksimal pukul <strong><?= h($jamOut) ?> WIB</strong>. Early check-in menyesuaikan ketersediaan kamar.</p></div>
    <div class="glass-panel p-7"><div class="text-[#7fa6ff] font-mono text-[12px] font-semibold tracking-[2px] mb-2 drop-shadow">02 / PEMBAYARAN</div><h4 class="text-[18px] font-medium text-white mb-2 text-crisp">Metode & DP</h4><p class="text-[13px] text-white/90 leading-[1.75] text-crisp">Pembayaran dapat dilakukan sesuai metode yang tersedia. Uang muka (DP) mengikuti ketentuan sistem: <strong><?= h(cfg('dp_persen','30')) ?>%</strong>, batas pembayaran <strong><?= h(cfg('batas_bayar_jam','24')) ?> jam</strong>.</p></div>
    <div class="glass-panel p-7"><div class="text-[#7fa6ff] font-mono text-[12px] font-semibold tracking-[2px] mb-2 drop-shadow">03 / KETENTUAN</div><h4 class="text-[18px] font-medium text-white mb-2 text-crisp">Kebijakan Lainnya</h4><p class="text-[13px] text-white/90 leading-[1.75] text-crisp">Kebijakan reschedule/refund (H-7: <?= h(cfg('refund_h7_persen','100')) ?>%, H-3: <?= h(cfg('refund_h3_persen','50')) ?>%, H-1/Hari H: <?= h(cfg('refund_h1_persen','0')) ?>%). Identitas asli wajib saat check-in.</p></div>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-28" id="contact-section">
  <div class="glass-panel p-8 md:p-12 grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
    <div>
      <span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] drop-shadow">KONTAK & LOKASI</span>
      <h2 class="text-3xl font-normal text-white text-crisp mt-2 mb-4">Hubungi <?= h($namaHotel) ?></h2>
      <div class="space-y-2 text-sm text-white/90 text-crisp">
        <p><strong class="text-white">Alamat:</strong> <?= h($alamat) ?></p>
        <p><strong class="text-white">WhatsApp:</strong> <a class="hover:underline" href="<?= h($waLink) ?>" target="_blank" rel="noopener"><?= h($wa) ?></a></p>
        <p><strong class="text-white">Telepon:</strong> <?= h($telp) ?></p>
        <?php if($email): ?><p><strong class="text-white">Email:</strong> <a class="hover:underline" href="mailto:<?= h($email) ?>"><?= h($email) ?></a></p><?php endif; ?>
      </div>
      <div class="pt-5 flex flex-wrap gap-3">
        <a class="btn-solid-white px-6 py-3 text-sm font-semibold" href="#booking-engine">Pesan Kamar</a>
        <a class="btn-glass px-6 py-3 text-sm font-medium" href="<?= h($waLink) ?>" target="_blank" rel="noopener">WhatsApp</a>
      </div>
    </div>
    <div class="glass-panel p-6 space-y-3">
      <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Jam Operasional</div>
      <p class="text-white/90 text-sm text-crisp">Resepsionis melayani <strong>24 jam</strong>. Check-in <?= h($jamIn) ?> WIB, check-out <?= h($jamOut) ?> WIB.</p>
      <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold pt-2">Layanan</div>
      <p class="text-white/90 text-sm text-crisp">Pemesanan online & on the spot, informasi ketersediaan kamar, dan bantuan reservasi langsung melalui WhatsApp/telepon.</p>
    </div>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-28" data-purpose="cta-section">
  <div class="glass-panel p-8 md:p-12 text-center relative overflow-hidden">
    <div class="absolute -top-24 -left-24 w-72 h-72 bg-[#7fa6ff]/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-24 -right-24 w-72 h-72 bg-blue-600/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="relative z-10 max-w-2xl mx-auto space-y-4">
      <span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] drop-shadow">RESERVASI MUDAH & CEPAT</span>
      <h2 class="text-3xl md:text-4xl font-normal text-white text-crisp">Siap Menginap di <?= h($namaHotel) ?>?</h2>
      <p class="text-white/90 text-sm md:text-base leading-relaxed text-crisp">Cek ketersediaan kamar secara realtime dari database dan pesan langsung untuk perjalanan bisnis maupun liburan Anda.</p>
      <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-4">
        <a class="btn-solid-white w-full sm:w-auto px-8 py-3.5 text-sm tracking-wide font-semibold shadow-lg" href="#booking-engine">Pesan Kamar Sekarang</a>
        <a class="btn-glass w-full sm:w-auto px-8 py-3.5 text-sm tracking-wide font-medium flex items-center justify-center gap-2" href="<?= h($waLink) ?>" target="_blank" rel="noopener"><span class="text-crisp">Hubungi via WhatsApp</span></a>
      </div>
    </div>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-6 -mt-2">
  <div class="flex flex-col items-center justify-center gap-3 text-center">
    <span class="text-xs md:text-sm uppercase font-semibold tracking-[4px] text-[#7fa6ff] drop-shadow">Mitra Resmi</span>
    <img src="<?= h(BASE_URL.'/assets/img/traveloka.png') ?>" alt="Traveloka" class="h-14 md:h-20 lg:h-24 w-auto object-contain bg-white/95 rounded px-4 py-2.5 shadow-md" loading="lazy">
  </div>
</section>

<footer class="w-full max-w-[1120px] mx-auto px-4 pb-12" data-purpose="site-footer">
  <div class="glass-panel p-8 md:p-12">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-10 pb-8 border-b border-white/15">
      <div class="space-y-4">
        <div class="select-none"><span class="text-base font-bold tracking-[3px] text-white text-crisp">NEW KENCANA</span><span class="block text-[10px] font-semibold tracking-[6px] text-[#7fa6ff] drop-shadow">HOTEL</span></div>
        <p class="text-xs text-white/90 leading-relaxed font-light text-crisp"><?= h($alamat) ?></p>
        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-white/10 border border-white/20 text-xs text-[#7fa6ff] font-medium"><span class="w-2 h-2 rounded-full bg-[#7fa6ff]"></span><span>Layanan Resepsionis & Check-In 24 Jam</span></div>
        <div class="flex items-center gap-3 pt-1">
          <a class="social-link" href="<?= h($igUrl) ?>" target="_blank" rel="noopener" aria-label="Instagram" title="Instagram">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7zm5 3.5A5.5 5.5 0 1 1 6.5 13 5.5 5.5 0 0 1 12 7.5zm0 2A3.5 3.5 0 1 0 15.5 13 3.5 3.5 0 0 0 12 9.5zM18 6.2a1 1 0 1 1-1 1 1 1 0 0 1 1-1z"/></svg>
          </a>
          <a class="social-link" href="<?= h($tiktokUrl) ?>" target="_blank" rel="noopener" aria-label="TikTok" title="TikTok">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 3h2.2a5.7 5.7 0 0 0 3.8 3.6V9a8 8 0 0 1-4-1.2v6.7a5.5 5.5 0 1 1-5.5-5.5c.3 0 .7 0 1 .1v2.5a3 3 0 1 0 2 2.8V3h.5z"/></svg>
          </a>
          <a class="social-link" href="<?= h($waLink) ?>" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 15l-1.1 4 4.1-1.1a9.9 9.9 0 1 0 5.5-17.9zm0 18.1a8.1 8.1 0 0 1-4.1-1.1l-.3-.2-2.4.6.6-2.3-.2-.3a8.1 8.1 0 1 1 6.4 3.3zm4.5-6.1c-.2-.1-1.4-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.6.1a6.6 6.6 0 0 1-1.9-1.2 7.4 7.4 0 0 1-1.4-1.7c-.1-.2 0-.4.1-.5l.4-.5c.1-.2.2-.3.3-.5s0-.4 0-.5-.6-1.5-.8-2-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.1 5.1 0 0 0 1.1 2.7 11.6 11.6 0 0 0 4.4 3.9 5 5 0 0 0 3 .9 2.6 2.6 0 0 0 1.7-1.2 2.1 2.1 0 0 0 .1-1.2c-.1-.1-.2-.1-.5-.2z"/></svg>
          </a>
        </div>
      </div>
      <div class="space-y-3">
        <h4 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Navigasi Cepat</h4>
        <ul class="space-y-2 text-xs text-white/90">
          <li><a class="hover:text-white transition-colors text-crisp" href="#hero-section">Beranda</a></li>
          <li><a class="hover:text-white transition-colors text-crisp" href="#about-section">Tentang</a></li>
          <li><a class="hover:text-white transition-colors text-crisp" href="#room-section">Kamar Hotel</a></li>
          <li><a class="hover:text-white transition-colors text-crisp" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a></li>
        </ul>
      </div>
      <div class="space-y-3">
        <h4 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Tipe Kamar</h4>
        <ul class="space-y-2 text-xs text-white/90">
          <?php foreach($cats as $c): if(!$c['bisa_dipesan_online']) continue; ?><li><a class="hover:text-white transition-colors text-crisp" href="#room-<?= h($c['id_kategori']) ?>"><?= h($c['nama_kategori']) ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <div class="space-y-3">
        <h4 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Kontak Resmi</h4>
        <div class="space-y-2 text-xs text-white/90 leading-relaxed">
          <p class="text-crisp flex flex-col"><span class="text-[#7fa6ff] font-semibold text-[11px]">WhatsApp</span> <span><?= h($wa) ?></span></p>
          <p class="text-crisp flex flex-col"><span class="text-[#7fa6ff] font-semibold text-[11px]">Telepon</span> <span><?= h($telp) ?></span></p>
          <?php if($email): ?><p class="text-crisp flex flex-col"><span class="text-[#7fa6ff] font-semibold text-[11px]">Email</span> <a class="hover:underline" href="mailto:<?= h($email) ?>"><?= h($email) ?></a></p><?php endif; ?>
        </div>
      </div>
    </div>
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/90 font-light">
      <p class="text-crisp">© <?= date('Y') ?> <?= h($namaHotel) ?>. Hak Cipta Dilindungi.</p>
      <div class="flex items-center gap-4 text-[11px] text-white/75 text-crisp"><a class="hover:text-white transition-colors hover:underline" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Kebijakan</a><span>•</span><a class="hover:text-white transition-colors hover:underline" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a></div>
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
<script type="module">
import { animate, inView, stagger } from "https://cdn.jsdelivr.net/npm/motion@12/+esm";

const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
if (!reduce) {
  const cardSelectors = [
    '.room-card',
    '.gallery-card',
    '#policy-section .glass-panel',
    '#about-section .glass-panel .glass-panel',
    '#contact-section .glass-panel .glass-panel'
  ];
  const cards = Array.from(document.querySelectorAll(cardSelectors.join(',')));

  // Entrance: set initial state, then animate in when visible
  cards.forEach((el) => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(28px) scale(0.985)';
    el.style.willChange = 'transform, opacity';
  });

  // Group by parent for subtle stagger
  const groups = new Map();
  cards.forEach((el) => {
    const parent = el.parentElement;
    if (!groups.has(parent)) groups.set(parent, []);
    groups.get(parent).push(el);
  });

  groups.forEach((group) => {
    const stop = inView(group[0], () => {
      animate(
        group,
        { opacity: [0, 1], transform: ['translateY(28px) scale(0.985)', 'translateY(0px) scale(1)'] },
        { duration: 0.65, delay: stagger(0.08), ease: [0.22, 1, 0.36, 1] }
      ).finished.then(() => {
        group.forEach((el) => { el.style.willChange = ''; });
      }).catch(() => {});
      stop();
    }, { amount: 0.15 });
  });

  // Hover animation for cards
  const hoverCards = Array.from(document.querySelectorAll('.room-card, .gallery-card, #policy-section .glass-panel'));
  hoverCards.forEach((el) => {
    el.addEventListener('pointerenter', () => {
      animate(el, { y: -6, scale: 1.01 }, { duration: 0.28, ease: [0.22, 1, 0.36, 1] });
    });
    el.addEventListener('pointerleave', () => {
      animate(el, { y: 0, scale: 1 }, { duration: 0.32, ease: [0.22, 1, 0.36, 1] });
    });
  });
}
</script>
<?php include __DIR__ . '/includes/lenis.php'; ?>
</body>
</html>
