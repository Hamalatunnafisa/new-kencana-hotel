<?php
require_once __DIR__ . '/../config/app.php';
$tamuSess = function_exists('tamu_user') ? tamu_user() : null;

$namaHotel = konten('nama_hotel', defined('APP_NAME')?APP_NAME:'New Kencana Hotel');
$alamat = konten('alamat', 'Jl. Pujowiyoto No.1, Purbalingga Wetan, Purbalingga, Jawa Tengah');
$telp = konten('telepon', '0815 6818 577');
$wa = konten('whatsapp', $telp);
$email = konten('email', 'info@newkencanahotel.com');
$jamIn = cfg('jam_checkin','14:00');
$jamOut = cfg('jam_checkout','12:00');
$waNum = preg_replace('/[^0-9]/','',$wa); if(strpos($waNum,'0')===0) $waNum = '62'.substr($waNum,1);
$waText = rawurlencode("Halo $namaHotel, saya ingin menanyakan fasilitas hotel. Terima kasih.");
$waLink = "https://wa.me/{$waNum}?text={$waText}";
$home = BASE_URL.'/index.php';

$fasilitas = [];
try {
  $rows = $pdo->query("SELECT * FROM tb_fasilitas_kamar ORDER BY nama_fasilitas ASC")->fetchAll();
  foreach ($rows as $r) {
    $nama = trim((string)($r['nama_fasilitas'] ?? ''));
    if ($nama === '') continue;
    $desk = trim((string)($r['deskripsi'] ?? $r['keterangan'] ?? ''));
    $fasilitas[] = ['nama'=>$nama, 'deskripsi'=>$desk];
  }
} catch (Throwable $e) {}

$cats = [];
try {
  $cats = $pdo->query("SELECT k.id_kategori,k.nama_kategori,k.bisa_dipesan_online, (SELECT MIN(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_min FROM tb_kategori_kamar k WHERE k.id_kategori <> 'STD' AND k.nama_kategori NOT LIKE '%Standard%' ORDER BY harga_min ASC, k.nama_kategori ASC")->fetchAll();
} catch (Throwable $e) {}

$layanan = [
  ['judul'=>'Resepsionis 24 Jam', 'desk'=>'Tim kami siap membantu kebutuhan check-in, check-out, dan informasi selama Anda menginap.'],
  ['judul'=>'Kamar Bersih & Nyaman', 'desk'=>'Setiap kamar dirawat secara berkala untuk menjaga kenyamanan dan kebersihan.'],
  ['judul'=>'Lokasi Strategis', 'desk'=>'Mudah diakses dari berbagai titik di Purbalingga untuk perjalanan bisnis maupun liburan.'],
  ['judul'=>'Reservasi Mudah', 'desk'=>'Pemesanan dapat dilakukan online melalui website atau langsung lewat WhatsApp/telepon.'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fasilitas - <?= h($namaHotel) ?></title>
<meta name="description" content="Fasilitas dan layanan <?= h($namaHotel) ?> untuk kenyamanan menginap Anda.">
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
  tailwind.config = { theme:{ extend:{ fontFamily:{sans:['Inter','sans-serif']}, colors:{brandNavy:'#0b1b45',brandDark:'#050d26',brandAccent:'#7fa6ff'} } } }
</script>
<style>
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:"Inter",sans-serif;background-color:#050d26;color:#fff;overflow-x:hidden;margin:0;padding:0;-webkit-font-smoothing:antialiased}
.hotel-backdrop{position:fixed;inset:0;z-index:-10;background:linear-gradient(rgba(5,13,38,.50),rgba(11,27,69,.62)), url('<?= h(BASE_URL.'/assets/img/bg-hero.jpg') ?>') center/cover no-repeat;transform:translateZ(0)}
.glass-panel,.mega-glass-panel{background:rgba(9,18,43,.15)!important;backdrop-filter:blur(18px) saturate(140%)!important;-webkit-backdrop-filter:blur(18px) saturate(140%)!important;border:1px solid rgba(255,255,255,.30)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.20),0 10px 40px rgba(0,0,0,.28)!important;border-radius:10px!important}
.btn-solid-white{background:rgba(255,255,255,.96);color:#0b1b45;font-weight:600;border-radius:8px;transition:all .2s ease}
.btn-solid-white:hover{background:#fff;box-shadow:0 0 20px rgba(255,255,255,.45);transform:translateY(-1px)}
.btn-glass{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.30);color:#fff;border-radius:8px;backdrop-filter:blur(18px) saturate(140%);-webkit-backdrop-filter:blur(18px) saturate(140%);transition:all .2s ease}
.btn-glass:hover{background:rgba(255,255,255,.24);border-color:rgba(255,255,255,.55);transform:translateY(-1px)}
.text-crisp{text-shadow:0 1px 3px rgba(0,0,0,.60)}
.site-header-wrap{position:sticky;top:0;z-index:60;padding-top:12px}
.main-pad{padding-top:8px}
.photo-empty{background:linear-gradient(135deg,rgba(127,166,255,.18),rgba(11,27,69,.25));display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);font-size:12px}
*{scrollbar-width:thin;scrollbar-color:rgba(127,166,255,.25) transparent}
*::-webkit-scrollbar{width:3px;height:3px}*::-webkit-scrollbar-track{background:transparent}*::-webkit-scrollbar-thumb{background:rgba(127,166,255,.25);border-radius:99px}
@media (prefers-reduced-motion: reduce){html{scroll-behavior:auto}}
</style>
</head>
<body class="min-h-screen text-white antialiased selection:bg-[#7fa6ff] selection:text-[#0b1b45]">
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<div aria-hidden="true" class="hotel-backdrop"></div>

<?php $activeMenu = 'fasilitas'; include __DIR__ . '/../includes/site_header.php'; ?>

<section class="w-full max-w-[1120px] mx-auto px-4 pt-10 md:pt-14 pb-10 main-pad">
  <div class="glass-panel p-8 md:p-10">
    <span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] block mb-2 drop-shadow">LAYANAN & KENYAMANAN</span>
    <h1 class="text-3xl md:text-4xl font-normal text-white text-crisp mb-3">Fasilitas <?= h($namaHotel) ?></h1>
    <p class="text-white/90 text-sm md:text-base leading-relaxed max-w-2xl">Fasilitas dan layanan yang kami sediakan untuk mendukung kenyamanan menginap Anda, baik untuk perjalanan bisnis maupun liburan.</p>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 pb-12">
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
    <?php foreach ($layanan as $l): ?>
      <div class="glass-panel p-6">
        <div class="w-10 h-10 rounded-lg bg-white/10 border border-white/20 flex items-center justify-center text-[#7fa6ff] mb-4">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
        </div>
        <h2 class="text-base font-semibold text-white text-crisp mb-2"><?= h($l['judul']) ?></h2>
        <p class="text-sm text-white/85 leading-relaxed"><?= h($l['desk']) ?></p>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 pb-24">
  <div class="glass-panel p-8 md:p-10">
    <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-3 mb-6">
      <div>
        <span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] block mb-2 drop-shadow">FASILITAS KAMAR</span>
        <h2 class="text-2xl md:text-3xl font-normal text-white text-crisp">Tersedia di Kamar</h2>
      </div>
      <p class="text-sm text-white/75">Check-in <?= h($jamIn) ?> WIB · Check-out <?= h($jamOut) ?> WIB</p>
    </div>
    <?php if (!$fasilitas): ?>
      <p class="text-white/80 text-sm">Informasi fasilitas kamar belum tersedia.</p>
    <?php else: ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
        <?php foreach ($fasilitas as $f): ?>
          <div class="flex items-start gap-3 rounded-lg border border-white/15 bg-white/5 px-4 py-3">
            <span class="mt-0.5 text-[#7fa6ff]">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
            </span>
            <div>
              <div class="text-sm font-medium text-white text-crisp"><?= h($f['nama']) ?></div>
              <?php if ($f['deskripsi'] !== ''): ?><div class="text-xs text-white/70 mt-0.5 leading-relaxed"><?= h($f['deskripsi']) ?></div><?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php include __DIR__ . '/../includes/site_footer.php'; ?>
</body>
</html>
