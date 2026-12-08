<?php
require_once __DIR__ . '/../config/app.php';
$tamuSess = function_exists('tamu_user') ? tamu_user() : null;

$namaHotel = konten('nama_hotel', defined('APP_NAME')?APP_NAME:'New Kencana Hotel');
$alamat = konten('alamat', 'Jl. Pujowiyoto No.1, Purbalingga Wetan, Purbalingga, Jawa Tengah');
$telp = konten('telepon', '0815 6818 577');
$wa = konten('whatsapp', $telp);
$email = konten('email', 'info@newkencanahotel.com');
$waNum = preg_replace('/[^0-9]/','',$wa); if(strpos($waNum,'0')===0) $waNum = '62'.substr($waNum,1);
$waText = rawurlencode("Halo $namaHotel, saya ingin menanyakan informasi kamar. Terima kasih.");
$waLink = "https://wa.me/{$waNum}?text={$waText}";
$home = BASE_URL.'/index.php';

$galeri = [];
try {
  $allGal = $pdo->query("SELECT * FROM tb_galeri ORDER BY urutan ASC, id_foto ASC")->fetchAll();
  foreach ($allGal as $g) {
    $jenis = strtolower((string)($g['jenis'] ?? ''));
    if ($jenis === 'brosur') continue;
    $f = $g['nama_berkas'] ?? '';
    if ($f === '') continue;
    $src = preg_match('~^https?://~', $f) ? $f : BASE_URL . '/' . ltrim($f, '/');
    $cap = trim((string)($g['caption'] ?? $g['judul'] ?? $g['keterangan'] ?? ''));
    $galeri[] = ['src'=>$src, 'caption'=>$cap];
  }
} catch (Throwable $e) {}

$cats = [];
try {
  $cats = $pdo->query("SELECT k.id_kategori,k.nama_kategori,k.bisa_dipesan_online, (SELECT MIN(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_min FROM tb_kategori_kamar k WHERE k.id_kategori <> 'STD' AND k.nama_kategori NOT LIKE '%Standard%' ORDER BY harga_min ASC, k.nama_kategori ASC")->fetchAll();
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Galeri - <?= h($namaHotel) ?></title>
<meta name="description" content="Galeri foto suasana kamar, fasilitas, dan area <?= h($namaHotel) ?>.">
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
body{font-family:"Inter",sans-serif;background-color:#050d26;color:#fff;overflow-x:hidden;margin:0;padding:0;-webkit-font-smoothing:antialiased}
.hotel-backdrop{position:fixed;inset:0;z-index:-10;background:linear-gradient(rgba(5,13,38,.50),rgba(11,27,69,.62)), url('<?= h(BASE_URL.'/assets/img/bg-hero.jpg') ?>') center/cover no-repeat;transform:translateZ(0)}
.glass-panel,.mega-glass-panel{background:rgba(9,18,43,.15)!important;backdrop-filter:blur(18px) saturate(140%)!important;-webkit-backdrop-filter:blur(18px) saturate(140%)!important;border:1px solid rgba(255,255,255,.30)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.20),0 10px 40px rgba(0,0,0,.28)!important;border-radius:10px!important}
.btn-solid-white{background:rgba(255,255,255,.96);color:#0b1b45;font-weight:600;border-radius:8px;transition:all .2s ease}
.btn-solid-white:hover{background:#fff;box-shadow:0 0 20px rgba(255,255,255,.45);transform:translateY(-1px)}
.btn-glass{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.30);color:#fff;border-radius:8px;backdrop-filter:blur(18px) saturate(140%);-webkit-backdrop-filter:blur(18px) saturate(140%);box-shadow:inset 0 1px 0 rgba(255,255,255,.20);transition:all .2s ease}
.btn-glass:hover{background:rgba(255,255,255,.24);border-color:rgba(255,255,255,.55);transform:translateY(-1px)}
.text-crisp{text-shadow:0 1px 3px rgba(0,0,0,.60)}
.site-header-wrap{position:sticky;top:0;z-index:60;padding-top:12px}
.main-pad{padding-top:8px}
.photo-empty{background:linear-gradient(135deg,rgba(127,166,255,.18),rgba(11,27,69,.25));display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);font-size:12px;letter-spacing:.04em}
.social-link{width:36px;height:36px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.2);color:#fff;transition:.2s}
.social-link:hover{background:rgba(255,255,255,.22);transform:translateY(-1px)}
*{scrollbar-width:thin;scrollbar-color:rgba(127,166,255,.25) transparent}
*::-webkit-scrollbar{width:3px;height:3px}
*::-webkit-scrollbar-track{background:transparent}
*::-webkit-scrollbar-thumb{background:rgba(127,166,255,.25);border-radius:99px}
@media (prefers-reduced-motion: reduce){html{scroll-behavior:auto}}
</style>
</head>
<body class="min-h-screen text-white antialiased selection:bg-[#7fa6ff] selection:text-[#0b1b45]">
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<div aria-hidden="true" class="hotel-backdrop"></div>

<?php $activeMenu = 'galeri'; include __DIR__ . '/../includes/site_header.php'; ?>

<section class="w-full max-w-[1120px] mx-auto px-4 pt-10 md:pt-14 pb-10 main-pad">
  <div class="glass-panel p-8 md:p-10">
    <span class="text-xs uppercase font-semibold tracking-[4.5px] text-[#7fa6ff] block mb-2 drop-shadow">SUASANA HOTEL</span>
    <h1 class="text-3xl md:text-4xl font-normal text-white text-crisp mb-3">Galeri <?= h($namaHotel) ?></h1>
    <p class="text-white/90 text-sm md:text-base leading-relaxed max-w-2xl">Lihat suasana kamar, fasilitas, dan area hotel untuk membantu Anda memilih pengalaman menginap yang tepat.</p>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 pb-24">
  <?php if (!$galeri): ?>
    <div class="glass-panel p-10 text-center text-white/80">Belum ada foto galeri yang ditampilkan.</div>
  <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($galeri as $i => $it): $label = $it['caption'] !== '' ? $it['caption'] : 'Galeri Hotel'; ?>
        <figure class="glass-panel overflow-hidden group">
          <div class="relative aspect-[4/3] overflow-hidden">
            <img src="<?= h($it['src']) ?>" alt="<?= h($label) ?>" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
            <div class="absolute inset-0 bg-gradient-to-t from-black/55 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity"></div>
          </div>
          <figcaption class="px-4 py-3 text-sm text-white/90 text-crisp"><?= h($label) ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php include __DIR__ . '/../includes/site_footer.php'; ?>
</body>
</html>
