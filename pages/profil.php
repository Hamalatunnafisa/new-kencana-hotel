<?php
require_once __DIR__ . '/../config/app.php';
tamu_login_required(BASE_URL . '/pages/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/pages/profil.php'));

$sess = tamu_user();
$idTamu = (string)($sess['id_tamu'] ?? '');
$err = '';
$ok = '';
$notice = (string)($_SESSION['profil_notice'] ?? '');
unset($_SESSION['profil_notice']);

$namaHotel = konten('nama_hotel', defined('APP_NAME') ? APP_NAME : 'New Kencana Hotel');
$alamat = konten('alamat', 'Jl. Pujowiyoto No.1, Purbalingga Wetan, Purbalingga, Jawa Tengah');
$wa = konten('whatsapp', konten('telepon', '0815 6818 577'));
$emailHotel = konten('email', 'info@newkencanahotel.com');
$home = BASE_URL . '/index.php';

// Load fresh data
$tamu = null;
try {
  $st = $pdo->prepare("SELECT * FROM tb_tamu WHERE id_tamu=? LIMIT 1");
  $st->execute([$idTamu]);
  $tamu = $st->fetch() ?: null;
} catch (Throwable $e) {}
if (!$tamu) {
  unset($_SESSION['tamu']);
  header('Location: ' . BASE_URL . '/pages/login.php');
  exit;
}

$nama = trim((string)($tamu['nama'] ?? ''));
$email = trim((string)($tamu['email'] ?? ''));
$noHp = trim((string)($tamu['no_hp'] ?? ''));
$negara = trim((string)($tamu['negara'] ?? 'Indonesia'));
$googleId = trim((string)($tamu['google_id'] ?? ''));
$googleAvatar = trim((string)($tamu['google_avatar'] ?? ''));
if ($googleAvatar !== '' && !preg_match('#^https?://#i', $googleAvatar)) $googleAvatar = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'Sesi kedaluwarsa, silakan muat ulang halaman.';
  } else {
    $namaBaru = trim((string)($_POST['nama'] ?? ''));
    $noHpBaru = trim((string)($_POST['no_hp'] ?? ''));
    $negaraBaru = trim((string)($_POST['negara'] ?? 'Indonesia'));

    if ($namaBaru === '') {
      $err = 'Nama lengkap wajib diisi.';
    } elseif (mb_strlen($namaBaru) > 100) {
      $err = 'Nama terlalu panjang (maks. 100 karakter).';
    } elseif ($noHpBaru !== '' && $noHpBaru !== '-' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $noHpBaru)) {
      $err = 'Nomor HP/WA tidak valid.';
    } elseif (mb_strlen($negaraBaru) > 100) {
      $err = 'Nama negara terlalu panjang.';
    } else {
      $noHpSimpan = $noHpBaru === '' ? '-' : $noHpBaru;
      $negaraSimpan = $negaraBaru === '' ? 'Indonesia' : $negaraBaru;
      try {
        try {
          $upd = $pdo->prepare("UPDATE tb_tamu SET nama=?, no_hp=?, negara=? WHERE id_tamu=?");
          $upd->execute([$namaBaru, $noHpSimpan, $negaraSimpan, $idTamu]);
        } catch (Throwable $e1) {
          $upd = $pdo->prepare("UPDATE tb_tamu SET nama=?, no_hp=? WHERE id_tamu=?");
          $upd->execute([$namaBaru, $noHpSimpan, $idTamu]);
          $negaraSimpan = $negara;
        }
        $_SESSION['tamu']['nama'] = $namaBaru;
        $_SESSION['tamu']['no_hp'] = $noHpSimpan;
        $_SESSION['tamu']['negara'] = $negaraSimpan;
        $nama = $namaBaru;
        $noHp = $noHpSimpan;
        $negara = $negaraSimpan;
        $ok = 'Profil berhasil diperbarui.';
      } catch (Throwable $e) {
        $err = 'Gagal menyimpan profil. Silakan coba lagi.';
      }
    }
  }
}

$perluLengkapi = ($noHp === '' || $noHp === '-');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Profil Saya - <?= h($namaHotel) ?></title>
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','sans-serif']},colors:{brandNavy:'#0b1b45',brandDark:'#050d26',brandAccent:'#7fa6ff'},borderRadius:{'custom':'10px'}}}}</script>
<style>
:root{--glass-bg:rgba(9,18,43,.15);--glass-border:rgba(255,255,255,.30);--glass-shadow:0 10px 40px rgba(0,0,0,.28);--glass-inset:inset 0 1px 0 rgba(255,255,255,.20)}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:"Inter",sans-serif;background-color:#050d26;color:#fff;overflow-x:hidden;margin:0;padding:0;-webkit-font-smoothing:antialiased}
.hotel-backdrop{position:fixed;inset:0;z-index:-10;background:linear-gradient(rgba(5,13,38,.50),rgba(11,27,69,.62)), url('<?= h(BASE_URL.'/assets/img/bg-hero.jpg') ?>') center/cover no-repeat;transform:translateZ(0)}
.glass-panel,.mega-glass-panel{background:rgba(9,18,43,.15)!important;backdrop-filter:blur(18px) saturate(140%)!important;-webkit-backdrop-filter:blur(18px) saturate(140%)!important;border:1px solid rgba(255,255,255,.30)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.20),0 10px 40px rgba(0,0,0,.28)!important;border-radius:10px!important}
.btn-solid-white{background:rgba(255,255,255,.96);color:#0b1b45;font-weight:600;border-radius:8px;transition:all .2s ease;display:inline-flex;align-items:center;justify-content:center;gap:8px}
.btn-solid-white:hover{transform:translateY(-1px);filter:brightness(.97)}
.btn-solid-white:disabled,.btn-solid-white[aria-busy="true"]{opacity:.72;cursor:not-allowed;transform:none}
.btn-glass{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.30);color:#fff;border-radius:8px;transition:all .2s ease;display:inline-flex;align-items:center;justify-content:center}
.btn-glass:hover{background:rgba(255,255,255,.18)}
.spin{width:16px;height:16px;border:2px solid rgba(11,27,69,.25);border-top-color:#0b1b45;border-radius:50%;animation:sp .7s linear infinite;flex:0 0 16px}
@keyframes sp{to{transform:rotate(360deg)}}
.text-crisp{text-shadow:0 1px 3px rgba(0,0,0,.60)}
.site-header-wrap{position:sticky;top:0;z-index:60;padding-top:12px}
.alert{padding:12px 14px;border-radius:8px;font-size:14px;display:flex;gap:10px;align-items:flex-start}
.alert .ic{flex:0 0 18px;margin-top:1px}
.alert-err{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#fee2e2}
.alert-ok{background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#dcfce7}
.alert-info{background:rgba(127,166,255,.12);border:1px solid rgba(127,166,255,.3);color:#dbeafe}
.inp{width:100%;padding:11px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.08);color:#fff;outline:none;transition:border-color .2s,box-shadow .2s}
.inp:focus{border-color:rgba(127,166,255,.7);box-shadow:0 0 0 4px rgba(127,166,255,.18)}
.inp[readonly]{opacity:.75;cursor:not-allowed;background:rgba(255,255,255,.05)}
.label{display:block;font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:rgba(255,255,255,.75);margin-bottom:6px}
*{scrollbar-width:thin;scrollbar-color:rgba(127,166,255,.25) transparent}
*::-webkit-scrollbar{width:3px;height:3px}
*::-webkit-scrollbar-thumb{background:rgba(127,166,255,.25);border-radius:99px}
:focus-visible{outline:2px solid rgba(127,166,255,.9);outline-offset:2px}
</style>
</head>
<body class="min-h-screen text-white antialiased selection:bg-[#7fa6ff] selection:text-[#0b1b45]">
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<div aria-hidden="true" class="hotel-backdrop"></div>

<div class="site-header-wrap w-full max-w-[1120px] mx-auto px-4 pb-2 z-50">
  <header class="glass-panel w-full px-4 md:px-6 py-3 flex items-center justify-between relative">
    <a href="<?= h($home) ?>" class="flex items-center gap-2.5 text-white py-1 px-1.5 rounded-lg focus:outline-none z-10">
      <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"></path></svg>
      <span class="text-sm font-medium tracking-wide text-crisp">Beranda</span>
    </a>
    <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex flex-col items-center select-none pointer-events-none">
      <span class="text-base md:text-[1.15rem] font-bold tracking-[3px] text-white text-crisp leading-none">NEW KENCANA</span>
      <span class="text-[10px] md:text-[11px] font-semibold tracking-[7px] text-[#7fa6ff] mt-0.5">HOTEL</span>
    </div>
    <div class="flex items-center gap-2 z-10">
      <a class="btn-glass px-3 md:px-4 py-2 text-xs md:text-sm font-medium" href="<?= h(BASE_URL.'/pages/logout.php') ?>">Keluar</a>
    </div>
  </header>
</div>

<section class="w-full max-w-[1120px] mx-auto px-4 pt-10 md:pt-14 pb-10">
  <div class="glass-panel p-8 md:p-10 relative overflow-hidden">
    <div class="relative z-10 space-y-3">
      <span class="inline-flex items-center gap-2 text-[11px] uppercase font-semibold tracking-[4px] text-[#7fa6ff]">Akun Tamu</span>
      <h1 class="text-2xl md:text-3xl lg:text-[2.2rem] font-light tracking-tight text-white leading-[1.25] text-crisp">Profil <span class="font-semibold">Saya</span></h1>
      <p class="text-white/85 text-sm md:text-base font-light">Kelola data profil kamu agar informasi pemesanan dan konfirmasi lebih akurat.</p>
      <div class="flex flex-wrap gap-2 pt-1">
        <a class="btn-glass px-5 py-2.5 text-sm font-medium" href="<?= h(BASE_URL.'/pages/riwayat-pesanan.php') ?>">Riwayat Pesanan</a>
        <a class="btn-solid-white px-5 py-2.5 text-sm font-semibold" href="<?= h(BASE_URL.'/pages/kamar.php') ?>">Pesan Kamar</a>
      </div>
    </div>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-20">
  <div class="grid grid-cols-1 lg:grid-cols-[320px_1fr] gap-5">
    <aside class="glass-panel p-6 md:p-7 h-fit">
      <div class="flex flex-col items-center text-center">
        <?php if ($googleAvatar !== ''): ?>
          <img src="<?= h($googleAvatar) ?>" alt="Foto profil" class="w-20 h-20 rounded-full object-cover border border-white/30 shadow-lg" referrerpolicy="no-referrer">
        <?php else: ?>
          <div class="w-20 h-20 rounded-full bg-white/10 border border-white/25 flex items-center justify-center text-2xl font-semibold text-[#7fa6ff]">
            <?= h(mb_strtoupper(mb_substr($nama !== '' ? $nama : 'T', 0, 1))) ?>
          </div>
        <?php endif; ?>
        <div class="mt-4 text-lg font-semibold text-crisp"><?= h($nama !== '' ? $nama : 'Tamu') ?></div>
        <div class="text-sm text-white/70 break-all"><?= h($email) ?></div>
        <?php if ($googleId !== ''): ?>
          <div class="mt-3 inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs text-white/85">
            <svg width="14" height="14" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.72 1.22 9.22 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.64-.15-3.22-.43-4.74H24v9h12.65c-.55 2.96-2.2 5.48-4.69 7.17l7.2 5.58C43.37 37.4 46.5 31.46 46.5 24.5z"/><path fill="#FBBC05" d="M10.54 28.59A14.5 14.5 0 0 1 9.5 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.93 23.93 0 0 0 0 24c0 3.87.93 7.53 2.56 10.78l7.98-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.81l-7.2-5.58c-2 1.35-4.56 2.14-8.7 2.14-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
            <span>Terhubung dengan Google</span>
          </div>
        <?php endif; ?>
      </div>
      <div class="mt-6 space-y-2 text-sm text-white/80">
        <div class="flex justify-between gap-3"><span class="text-white/60">ID Tamu</span><span class="font-medium text-white"><?= h($idTamu) ?></span></div>
        <div class="flex justify-between gap-3"><span class="text-white/60">No. HP</span><span class="font-medium text-white text-right"><?= h($noHp !== '' ? $noHp : '-') ?></span></div>
        <div class="flex justify-between gap-3"><span class="text-white/60">Negara</span><span class="font-medium text-white text-right"><?= h($negara !== '' ? $negara : 'Indonesia') ?></span></div>
      </div>
    </aside>

    <div class="glass-panel p-6 md:p-8">
      <?php if ($err): ?><div class="alert alert-err mb-4" role="alert" aria-live="assertive"><svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7.5v5M12 15.5h.01"/></svg><div><?= h($err) ?></div></div><?php endif; ?>
      <?php if ($ok): ?><div class="alert alert-ok mb-4" role="status" aria-live="polite"><svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12.5 2.5 2.5 4.5-5"/></svg><div><?= h($ok) ?></div></div><?php endif; ?>
      <?php if ($notice !== ''): ?><div class="alert alert-info mb-4" role="status" aria-live="polite"><svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 10.5v5M12 7.5h.01"/></svg><div><?= h($notice) ?></div></div><?php elseif ($perluLengkapi): ?><div class="alert alert-info mb-4" role="status" aria-live="polite"><svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 10.5v5M12 7.5h.01"/></svg><div>Lengkapi nomor HP/WA kamu agar pihak hotel lebih mudah menghubungi jika ada konfirmasi pesanan.</div></div><?php endif; ?>

      <form method="post" class="space-y-5" id="profilForm">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <div>
          <label class="label" for="nama">Nama Lengkap</label>
          <input class="inp" id="nama" name="nama" value="<?= h($nama) ?>" required maxlength="100" autocomplete="name" placeholder="Nama sesuai identitas" aria-describedby="namaHelp">
          <p class="text-xs text-white/55 mt-2" id="namaHelp">Pastikan nama sesuai agar memudahkan proses check-in/pemesanan.</p>
        </div>
        <div>
          <label class="label" for="email">Email</label>
          <input class="inp" id="email" type="email" value="<?= h($email) ?>" readonly aria-describedby="emailHelp">
          <p class="text-xs text-white/55 mt-2" id="emailHelp">Email diambil dari akun kamu dan tidak dapat diubah dari halaman ini.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="label" for="no_hp">Nomor HP / WhatsApp</label>
            <input class="inp" id="no_hp" name="no_hp" value="<?= h($noHp === '-' ? '' : $noHp) ?>" placeholder="Contoh: 081234567890" autocomplete="tel" inputmode="tel" aria-describedby="hpHelp">
            <p class="text-xs text-white/55 mt-2" id="hpHelp">Gunakan nomor aktif agar hotel bisa menghubungi kamu jika diperlukan.</p>
          </div>
          <div>
            <label class="label" for="negara">Negara</label>
            <input class="inp" id="negara" name="negara" value="<?= h($negara) ?>" placeholder="Indonesia" autocomplete="country-name" maxlength="100" aria-describedby="negaraHelp">
            <p class="text-xs text-white/55 mt-2" id="negaraHelp">Isi negara asal kamu, contoh: Indonesia.</p>
          </div>
        </div>
        <div class="flex flex-wrap gap-3 pt-2">
          <button type="submit" class="btn-solid-white px-6 py-3 text-sm font-semibold border-0 cursor-pointer" id="saveBtn">Simpan Profil</button>
          <a href="<?= h(BASE_URL.'/pages/riwayat-pesanan.php') ?>" class="btn-glass px-6 py-3 text-sm font-medium">Lihat Riwayat Pesanan</a>
        </div>
      </form>
    </div>
  </div>
</section>

<footer class="w-full max-w-[1120px] mx-auto px-4 pb-12">
  <div class="glass-panel p-6 md:p-8 text-center text-xs text-white/80">
    <p>&copy; <?= date('Y') ?> <?= h($namaHotel) ?>. <a class="hover:underline" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat & Ketentuan</a> · <a class="hover:underline" href="<?= h(BASE_URL.'/pages/kontak.php') ?>">Kontak</a></p>
  </div>
</footer>

<script>
(function(){
  var form=document.getElementById('profilForm');
  var btn=document.getElementById('saveBtn');
  if(form&&btn){
    form.addEventListener('submit',function(){
      if(!form.checkValidity()) return;
      if(btn.getAttribute('aria-busy')==='true') return;
      btn.setAttribute('aria-busy','true'); btn.disabled=true;
      btn.innerHTML='<span class="spin" aria-hidden="true"></span><span>Menyimpan...</span>';
    });
  }
})();
</script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body>
</html>
