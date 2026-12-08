<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/google.php';
if (tamu_user()) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$namaHotel = konten('nama_hotel', defined('APP_NAME') ? APP_NAME : 'New Kencana Hotel');
$err = '';
$nama = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');
$no_hp = trim($_POST['no_hp'] ?? '');
$negara = trim($_POST['negara'] ?? 'Indonesia');
$next = trim($_GET['next'] ?? ($_POST['next'] ?? ''));
if ($next !== '' && strpos($next, '/') !== 0) $next = '';
$googleErr = (string)($_SESSION['google_login_error'] ?? '');
unset($_SESSION['google_login_error']);
if ($err === '' && $googleErr !== '') $err = $googleErr;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'Sesi kedaluwarsa, silakan muat ulang halaman.';
  } else {
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');
    if ($nama === '' || $email === '' || $no_hp === '' || $password === '') {
      $err = 'Semua field wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $err = 'Format email tidak valid.';
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $password)) {
      $err = 'Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol.';
    } elseif ($password !== $password2) {
      $err = 'Konfirmasi password tidak sama.';
    } else {
      try {
        $st = $pdo->prepare("SELECT id_tamu FROM tb_tamu WHERE email=? LIMIT 1");
        $st->execute([$email]);
        if ($st->fetch()) {
          $err = 'Email sudah terdaftar. Silakan masuk.';
        } else {
          $id = 'TM-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
          $hash = password_hash($password, PASSWORD_DEFAULT);
          // Try insert with common columns; fall back to minimal columns.
          try {
            $ins = $pdo->prepare("INSERT INTO tb_tamu (id_tamu,nama,email,no_hp,negara,password,status_akun,tgl_daftar) VALUES (?,?,?,?,?,?,1,NOW())");
            $ins->execute([$id, $nama, $email, $no_hp, $negara, $hash]);
          } catch (Throwable $e1) {
            $ins = $pdo->prepare("INSERT INTO tb_tamu (id_tamu,nama,email,no_hp,jenis_identitas,no_identitas,tgl_daftar) VALUES (?,?,?,?, 'KTP','-',NOW())");
            $ins->execute([$id, $nama, $email, $no_hp]);
          }
          session_regenerate_id(true);
          $_SESSION['tamu'] = ['id_tamu'=>$id,'nama'=>$nama,'email'=>$email,'no_hp'=>$no_hp,'negara'=>$negara ?: 'Indonesia'];
          $to = ($next !== '' && strpos($next, '/') === 0) ? $next : (BASE_URL . '/index.php');
          header('Location: ' . $to); exit;
        }
      } catch (Throwable $e) {
        $err = 'Gagal mendaftar. Silakan coba lagi.';
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar Akun Tamu - <?= h($namaHotel) ?></title>
<link href="https://fonts.googleapis.com" rel="preconnect"><link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<style>
body{font-family:Inter,sans-serif;background:#050d26;color:#fff;min-height:100vh;margin:0}
.hotel-backdrop{position:fixed;inset:0;z-index:-1;background:linear-gradient(rgba(5,13,38,.50),rgba(11,27,69,.62)), url('<?= h(BASE_URL.'/assets/img/bg-hero.jpg') ?>') center/cover no-repeat;transform:translateZ(0)}
.glass{background:rgba(9,18,43,.2);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);border:1px solid rgba(255,255,255,.25);border-radius:16px}
.inp{width:100%;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.08);color:#fff;outline:none;transition:border-color .2s,box-shadow .2s}
.inp:focus{border-color:rgba(127,166,255,.7);box-shadow:0 0 0 4px rgba(127,166,255,.18)}
.btn{width:100%;padding:12px;border-radius:10px;background:#fff;color:#0b1b45;font-weight:600;border:0;cursor:pointer;transition:transform .15s,filter .15s;display:inline-flex;align-items:center;justify-content:center;gap:8px}
.btn:hover{transform:translateY(-1px);filter:brightness(.97)}
.btn:disabled,.btn[aria-busy="true"]{opacity:.72;cursor:not-allowed;transform:none}
.btn-google{width:100%;padding:12px;border-radius:10px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.10);color:#fff;font-weight:500;display:inline-flex;align-items:center;justify-content:center;gap:12px;text-decoration:none;transition:background .2s,opacity .2s}
.btn-google:hover{background:rgba(255,255,255,.15)}
.btn-google[aria-busy="true"]{opacity:.72;pointer-events:none}
.spin{width:16px;height:16px;border:2px solid rgba(11,27,69,.25);border-top-color:#0b1b45;border-radius:50%;animation:sp .7s linear infinite;flex:0 0 16px}
.btn-google .spin{border-color:rgba(255,255,255,.25);border-top-color:#fff}
@keyframes sp{to{transform:rotate(360deg)}}
.help{font-size:12px;color:rgba(255,255,255,.62);margin-top:6px;line-height:1.45}
a.link{color:#7fa6ff}
.alert{padding:10px 12px;border-radius:10px;font-size:14px;display:flex;gap:10px;align-items:flex-start}.err{background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#fecaca}.ok{background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#dcfce7}.info{background:rgba(127,166,255,.14);border:1px solid rgba(127,166,255,.28);color:#dbeafe}
.alert .ic{flex:0 0 18px;margin-top:1px}
.pw-rule.ok{color:#86efac!important}.pw-rule.ok .pw-dot{color:#86efac}
.auth-hero{background:linear-gradient(180deg,rgba(5,13,38,.18),rgba(5,13,38,.72)), url('<?= h(BASE_URL.'/assets/img/bg-hero.jpg') ?>') center/cover no-repeat}
@media(max-width:767px){.auth-hero{display:none!important}}
:focus-visible{outline:2px solid rgba(127,166,255,.9);outline-offset:2px}
</style>
</head>
<body>
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<div class="hotel-backdrop"></div>
<div class="min-h-screen flex items-center justify-center px-4 py-8 md:py-12">
  <div class="w-full max-w-md md:max-w-5xl lg:max-w-6xl">
    <a href="<?= h(BASE_URL.'/index.php') ?>" class="inline-flex items-center gap-2 text-sm link mb-6">&larr; Kembali ke Beranda</a>
    <div class="glass overflow-hidden md:grid md:grid-cols-[0.95fr_1.05fr]">
      <div class="auth-hero hidden md:flex flex-col justify-between p-8 lg:p-10 min-h-[560px]">
        <div>
          <div class="text-2xl font-bold tracking-[3px]">NEW KENCANA</div>
          <div class="text-[10px] font-semibold tracking-[6px] text-[#7fa6ff] mt-1">HOTEL</div>
        </div>
        <div>
          <h2 class="text-3xl lg:text-4xl font-light leading-snug">Buat akun<br><span class="font-semibold">tamu Anda.</span></h2>
          <p class="text-sm opacity-75 mt-3 max-w-sm">Daftar untuk memudahkan pemesanan kamar, menyimpan data tamu, dan memantau pesanan di <?= h($namaHotel) ?>.</p>
          <div class="flex flex-wrap gap-2 mt-5">
            <span class="text-xs px-3 py-1 rounded-full bg-white/10 border border-white/20">Check-in Cepat</span>
            <span class="text-xs px-3 py-1 rounded-full bg-white/10 border border-white/20">Riwayat Pesanan</span>
            <span class="text-xs px-3 py-1 rounded-full bg-white/10 border border-white/20">Data Tersimpan</span>
          </div>
        </div>
      </div>

      <div class="p-6 sm:p-8 lg:p-10 flex flex-col justify-center">
        <div class="text-center md:text-left mb-6">
          <div class="md:hidden">
            <div class="text-xl font-bold tracking-[3px]">NEW KENCANA</div>
            <div class="text-[10px] font-semibold tracking-[6px] text-[#7fa6ff]">HOTEL</div>
          </div>
          <h1 class="text-xl sm:text-2xl font-semibold mt-4 md:mt-0">Daftar Akun Tamu</h1>
          <p class="text-sm opacity-80 mt-1">Buat akun untuk memudahkan pemesanan & cek pesanan.</p>
        </div>
        <?php if($err): ?><div class="alert err mb-4" role="alert" aria-live="assertive"><svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7.5v5M12 15.5h.01"/></svg><div><?= h($err) ?></div></div><?php endif; ?>
        <form method="post" class="space-y-4" id="registerForm">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="next" value="<?= h($next) ?>">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="text-xs uppercase tracking-wider opacity-80" for="nama">Nama Lengkap</label>
              <input class="inp mt-1" id="nama" name="nama" value="<?= h($nama) ?>" required autocomplete="name" placeholder="Nama sesuai identitas" aria-describedby="namaHelp">
              <p class="help" id="namaHelp">Gunakan nama yang mudah dikenali saat check-in.</p>
            </div>
            <div>
              <label class="text-xs uppercase tracking-wider opacity-80" for="no_hp">Nomor HP/WA</label>
              <input class="inp mt-1" id="no_hp" name="no_hp" value="<?= h($no_hp) ?>" required autocomplete="tel" inputmode="tel" placeholder="Contoh: 081234567890" aria-describedby="hpHelp">
              <p class="help" id="hpHelp">Nomor aktif untuk konfirmasi pesanan.</p>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="text-xs uppercase tracking-wider opacity-80" for="email">Email</label>
              <input class="inp mt-1" id="email" type="email" name="email" value="<?= h($email) ?>" required autocomplete="email" placeholder="nama@email.com" aria-describedby="emailHelp">
              <p class="help" id="emailHelp">Email ini akan digunakan untuk masuk dan reset password.</p>
            </div>
            <div>
              <label class="text-xs uppercase tracking-wider opacity-80" for="negara">Negara</label>
              <input class="inp mt-1" id="negara" name="negara" value="<?= h($negara) ?>" placeholder="Indonesia" autocomplete="country-name" aria-describedby="negaraHelp">
              <p class="help" id="negaraHelp">Opsional, isi negara asal kamu.</p>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label class="text-xs uppercase tracking-wider opacity-80" for="password">Password</label>
              <div class="relative mt-1">
                <input class="inp pr-11" id="password" type="password" name="password" required minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" title="Minimal 8 karakter, wajib ada huruf besar, huruf kecil, angka, dan simbol." autocomplete="new-password" aria-describedby="pw-rules">
                <button type="button" class="pw-toggle absolute right-2 top-1/2 -translate-y-1/2 text-white/70 hover:text-white p-1" data-target="password" aria-label="Tampilkan sandi">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                </button>
              </div>
            </div>
            <div>
              <label class="text-xs uppercase tracking-wider opacity-80" for="password2">Konfirmasi Password</label>
              <div class="relative mt-1">
                <input class="inp pr-11" id="password2" type="password" name="password2" required minlength="8" autocomplete="new-password" aria-describedby="pw2Help">
                <button type="button" class="pw-toggle absolute right-2 top-1/2 -translate-y-1/2 text-white/70 hover:text-white p-1" data-target="password2" aria-label="Tampilkan sandi">
                  <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                </button>
              </div>
              <p class="help" id="pw2Help">Ulangi password yang sama untuk konfirmasi.</p>
            </div>
          </div>
          <div class="space-y-1 text-[11px]" id="pw-rules" aria-live="polite">
            <div data-rule="len" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Minimal 8 karakter</span></div>
            <div data-rule="upper" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Huruf besar (A-Z)</span></div>
            <div data-rule="lower" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Huruf kecil (a-z)</span></div>
            <div data-rule="num" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Angka (0-9)</span></div>
            <div data-rule="sym" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Simbol (!@#$ dll)</span></div>
          </div>
          <button class="btn mt-2" type="submit" id="registerBtn">Daftar</button>
        </form>
        <div class="flex items-center gap-3 my-5">
          <div class="h-px flex-1 bg-white/20"></div>
          <span class="text-xs uppercase tracking-wider opacity-60">atau</span>
          <div class="h-px flex-1 bg-white/20"></div>
        </div>
        <a href="<?= h(BASE_URL.'/pages/google-login.php' . ($next !== '' ? '?next=' . urlencode($next) : '')) ?>" class="btn-google" id="googleBtn" aria-describedby="googleHelp">
          <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.72 1.22 9.22 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.64-.15-3.22-.43-4.74H24v9h12.65c-.55 2.96-2.2 5.48-4.69 7.17l7.2 5.58C43.37 37.4 46.5 31.46 46.5 24.5z"/><path fill="#FBBC05" d="M10.54 28.59A14.5 14.5 0 0 1 9.5 24c0-1.59.27-3.13.76-4.59l-7.98-6.19A23.93 23.93 0 0 0 0 24c0 3.87.93 7.53 2.56 10.78l7.98-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.81l-7.2-5.58c-2 1.35-4.56 2.14-8.7 2.14-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
          <span>Daftar dengan Google</span>
        </a>
        <p class="help text-center md:text-left" id="googleHelp">Kamu akan diarahkan ke Google. Akun tamu akan dibuat otomatis jika email belum terdaftar.</p>
        <p class="text-sm text-center md:text-left mt-5 opacity-80">Sudah punya akun? <a class="link font-medium" href="<?= h(BASE_URL.'/pages/login.php' . ($next !== '' ? '?next=' . urlencode($next) : '')) ?>">Masuk</a></p>
      </div>
    </div>
  </div>
</div>
<script>
(function(){
  document.querySelectorAll('.pw-toggle').forEach(function(btn){
    btn.addEventListener('click',function(){
      var id=btn.getAttribute('data-target'); var inp=document.getElementById(id); if(!inp) return;
      var show=inp.type==='password'; inp.type=show?'text':'password';
      btn.setAttribute('aria-label', show?'Sembunyikan sandi':'Tampilkan sandi');
    });
  });
  var pw=document.getElementById('password'); var rules=document.querySelectorAll('#pw-rules .pw-rule');
  function check(){
    var v=pw?pw.value:''; var ok={len:v.length>=8, upper:/[A-Z]/.test(v), lower:/[a-z]/.test(v), num:/\d/.test(v), sym:/[^A-Za-z0-9]/.test(v)};
    rules.forEach(function(r){ var k=r.getAttribute('data-rule'); var pass=!!ok[k]; r.classList.toggle('ok',pass); r.style.color=pass?'#86efac':'rgba(255,255,255,.55)'; var dot=r.querySelector('.pw-dot'); if(dot) dot.textContent=pass?'✓':'○'; });
  }
  if(pw){ pw.addEventListener('input',check); check(); }

  var form=document.getElementById('registerForm');
  var btn=document.getElementById('registerBtn');
  var g=document.getElementById('googleBtn');
  if(form&&btn){
    form.addEventListener('submit',function(e){
      if(!form.checkValidity()) return;
      if(btn.getAttribute('aria-busy')==='true'){ e.preventDefault(); return; }
      btn.setAttribute('aria-busy','true'); btn.disabled=true;
      btn.innerHTML='<span class="spin" aria-hidden="true"></span><span>Memproses pendaftaran...</span>';
    });
  }
  if(g){
    g.addEventListener('click',function(){
      if(g.getAttribute('aria-busy')==='true') return;
      g.setAttribute('aria-busy','true');
      g.innerHTML='<span class="spin" aria-hidden="true"></span><span>Mengalihkan ke Google...</span>';
    });
  }
})();
</script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body>
</html>