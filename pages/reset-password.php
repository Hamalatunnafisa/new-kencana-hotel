<?php
require_once __DIR__ . '/../config/app.php';
if (function_exists('tamu_user') && tamu_user()) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$namaHotel = konten('nama_hotel', defined('APP_NAME') ? APP_NAME : 'New Kencana Hotel');
$err = '';
$ok = '';
$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$email = trim($_GET['email'] ?? ($_POST['email'] ?? ''));
$kode = trim($_POST['kode'] ?? '');
$mode = $token !== '' ? 'link' : 'otp';
$valid = false;
$reset = null;

if ($mode === 'link') {
  try {
    $st = $pdo->prepare("SELECT r.*, t.email, t.nama FROM tb_reset_password r JOIN tb_tamu t ON t.id_tamu=r.id_tamu WHERE r.token=? LIMIT 1");
    $st->execute([$token]);
    $reset = $st->fetch();
    $exp = $reset['kadaluarsa'] ?? ($reset['waktu_kadaluarsa'] ?? null);
    if ($reset && (int)($reset['sudah_dipakai'] ?? 0) === 0 && $exp && strtotime($exp) >= time()) {
      $valid = true;
    } elseif ($reset) {
      $err = 'Tautan reset sudah tidak berlaku atau sudah digunakan.';
    } else {
      $err = 'Tautan reset tidak valid.';
    }
  } catch (Throwable $e) {
    $err = 'Gagal memvalidasi tautan reset.';
  }
} else {
  $valid = true; // OTP form always shown; validated on submit
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'Sesi kedaluwarsa, silakan muat ulang halaman.';
  } else {
    $p1 = (string)($_POST['password'] ?? '');
    $p2 = (string)($_POST['password2'] ?? '');
    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}$/', $p1)) {
      $err = 'Password harus minimal 8 karakter dan mengandung huruf besar, huruf kecil, angka, serta simbol.';
    } elseif ($p1 !== $p2) {
      $err = 'Konfirmasi password tidak sama.';
    } elseif ($mode === 'otp') {
      if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Masukkan email yang valid.';
      } elseif (!preg_match('/^\d{6}$/', $kode)) {
        $err = 'Kode OTP harus 6 digit angka.';
      } else {
        try {
          $st = $pdo->prepare("SELECT r.*, t.email, t.nama FROM tb_reset_password r JOIN tb_tamu t ON t.id_tamu=r.id_tamu WHERE t.email=? AND r.jenis='Reset Password' AND r.sudah_dipakai=0 ORDER BY r.kadaluarsa DESC, r.id_reset DESC LIMIT 5");
          $st->execute([$email]);
          $rows = $st->fetchAll();
          $match = null;
          foreach ($rows as $r) {
            $exp = $r['kadaluarsa'] ?? ($r['waktu_kadaluarsa'] ?? null);
            if ($exp && strtotime($exp) >= time() && password_verify($kode, (string)$r['token'])) {
              $match = $r; break;
            }
          }
          if (!$match) {
            $err = 'Kode OTP salah, sudah kedaluwarsa, atau sudah digunakan.';
          } else {
            $hash = password_hash($p1, PASSWORD_DEFAULT);
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE tb_tamu SET password=? WHERE id_tamu=?")->execute([$hash, $match['id_tamu']]);
            $pdo->prepare("UPDATE tb_reset_password SET sudah_dipakai=1 WHERE id_reset=?")->execute([$match['id_reset']]);
            $pdo->commit();
            $ok = 'Password berhasil direset. Silakan masuk dengan password baru.';
            $valid = false;
          }
        } catch (Throwable $e) {
          if ($pdo->inTransaction()) $pdo->rollBack();
          $err = 'Gagal mereset password. Silakan coba lagi.';
        }
      }
    } elseif ($mode === 'link' && $valid && $reset) {
      try {
        $hash = password_hash($p1, PASSWORD_DEFAULT);
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE tb_tamu SET password=? WHERE id_tamu=?")->execute([$hash, $reset['id_tamu']]);
        $pdo->prepare("UPDATE tb_reset_password SET sudah_dipakai=1 WHERE id_reset=?")->execute([$reset['id_reset']]);
        $pdo->commit();
        $ok = 'Password berhasil direset. Silakan masuk dengan password baru.';
        $valid = false;
      } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $err = 'Gagal mereset password.';
        $valid = true;
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reset Password - <?= h($namaHotel) ?></title>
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
.spin{width:16px;height:16px;border:2px solid rgba(11,27,69,.25);border-top-color:#0b1b45;border-radius:50%;animation:sp .7s linear infinite;flex:0 0 16px}
@keyframes sp{to{transform:rotate(360deg)}}
a.link{color:#7fa6ff}
.alert{padding:10px 12px;border-radius:10px;font-size:14px;display:flex;gap:10px;align-items:flex-start}.alert .ic{flex:0 0 18px;margin-top:1px}.err{background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#fecaca}.ok{background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#dcfce7}
.help{font-size:12px;color:rgba(255,255,255,.62);margin-top:6px;line-height:1.45}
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
  <div class="w-full max-w-md md:max-w-4xl lg:max-w-5xl">
    <a href="<?= h(BASE_URL.'/pages/login.php') ?>" class="inline-flex items-center gap-2 text-sm link mb-6">&larr; Kembali ke Masuk</a>
    <div class="glass overflow-hidden md:grid md:grid-cols-2">
      <div class="auth-hero hidden md:flex flex-col justify-between p-8 lg:p-10 min-h-[520px]">
        <div>
          <div class="text-2xl font-bold tracking-[3px]">NEW KENCANA</div>
          <div class="text-[10px] font-semibold tracking-[6px] text-[#7fa6ff] mt-1">HOTEL</div>
        </div>
        <div>
          <h2 class="text-3xl lg:text-4xl font-light leading-snug">Atur ulang<br><span class="font-semibold">password Anda.</span></h2>
          <p class="text-sm opacity-75 mt-3 max-w-sm">Masukkan kode OTP yang dikirim ke email Anda, lalu buat password baru untuk akun tamu <?= h($namaHotel) ?>.</p>
          <div class="flex flex-wrap gap-2 mt-5">
            <span class="text-xs px-3 py-1 rounded-full bg-white/10 border border-white/20">Kode OTP</span>
            <span class="text-xs px-3 py-1 rounded-full bg-white/10 border border-white/20">Berlaku 10 Menit</span>
            <span class="text-xs px-3 py-1 rounded-full bg-white/10 border border-white/20">Sekali Pakai</span>
          </div>
        </div>
      </div>

      <div class="p-6 sm:p-8 lg:p-10 flex flex-col justify-center">
        <div class="text-center md:text-left mb-6">
          <div class="md:hidden">
            <div class="text-xl font-bold tracking-[3px]">NEW KENCANA</div>
            <div class="text-[10px] font-semibold tracking-[6px] text-[#7fa6ff]">HOTEL</div>
          </div>
          <h1 class="text-xl sm:text-2xl font-semibold mt-4 md:mt-0">Reset Password</h1>
          <?php if($mode==='link' && $valid && $reset): ?>
            <p class="text-sm opacity-80 mt-1">Atur password baru untuk akun <strong><?= h($reset['email']) ?></strong>.</p>
          <?php else: ?>
            <p class="text-sm opacity-80 mt-1">Masukkan email, kode OTP, dan password baru Anda.</p>
          <?php endif; ?>
        </div>

        <?php if($err): ?><div class="alert err mb-4" role="alert" aria-live="assertive"><svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7.5v5M12 15.5h.01"/></svg><div><?= h($err) ?></div></div><?php endif; ?>
        <?php if($ok): ?>
          <div class="alert ok mb-4" role="status" aria-live="polite"><svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12.5 2.5 2.5 4.5-5"/></svg><div><?= h($ok) ?></div></div>
          <a class="btn" href="<?= h(BASE_URL.'/pages/login.php') ?>">Masuk</a>
        <?php endif; ?>

        <?php if(!$ok && ($valid || $mode==='otp')): ?>
        <form method="post" class="space-y-4" id="resetForm">
          <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
          <?php if($mode==='link'): ?>
            <input type="hidden" name="token" value="<?= h($token) ?>">
          <?php else: ?>
            <div>
              <label class="text-xs uppercase tracking-wider opacity-80" for="email">Email</label>
              <input class="inp mt-1" id="email" type="email" name="email" value="<?= h($email) ?>" required autocomplete="email" placeholder="nama@email.com" aria-describedby="emailHelp">
              <p class="help" id="emailHelp">Gunakan email yang sama dengan yang menerima kode OTP.</p>
            </div>
            <div>
              <label class="text-xs uppercase tracking-wider opacity-80" for="kode">Kode OTP</label>
              <input class="inp mt-1" id="kode" type="text" name="kode" value="<?= h($kode) ?>" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="6 digit kode" required aria-describedby="otpHelp">
              <p class="help" id="otpHelp">Masukkan 6 digit kode OTP dari email. Kode berlaku 10 menit.</p>
            </div>
          <?php endif; ?>

          <div>
            <label class="text-xs uppercase tracking-wider opacity-80" for="password">Password Baru</label>
            <div class="relative mt-1">
              <input class="inp pr-11" id="password" type="password" name="password" required minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" title="Minimal 8 karakter, wajib ada huruf besar, huruf kecil, angka, dan simbol." autocomplete="new-password" aria-describedby="pw-rules">
              <button type="button" class="pw-toggle absolute right-2 top-1/2 -translate-y-1/2 text-white/70 hover:text-white p-1" data-target="password" aria-label="Tampilkan sandi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
              </button>
            </div>
                        <div class="mt-2 space-y-1 text-[11px]" id="pw-rules" aria-live="polite">
              <div data-rule="len" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Minimal 8 karakter</span></div>
              <div data-rule="upper" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Huruf besar (A-Z)</span></div>
              <div data-rule="lower" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Huruf kecil (a-z)</span></div>
              <div data-rule="num" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Angka (0-9)</span></div>
              <div data-rule="sym" class="pw-rule flex items-center gap-2 text-white/55"><span class="pw-dot">○</span><span>Simbol (!@#$ dll)</span></div>
            </div>
          </div>

          <div>
            <label class="text-xs uppercase tracking-wider opacity-80" for="password2">Konfirmasi Password Baru</label>
            <div class="relative mt-1">
              <input class="inp pr-11" id="password2" type="password" name="password2" required minlength="8" autocomplete="new-password" aria-describedby="pw2Help">
              <button type="button" class="pw-toggle absolute right-2 top-1/2 -translate-y-1/2 text-white/70 hover:text-white p-1" data-target="password2" aria-label="Tampilkan sandi">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
              </button>
            </div>
            <p class="help" id="pw2Help">Ulangi password baru yang sama untuk konfirmasi.</p>
          </div>

          <button class="btn" type="submit" id="resetBtn">Simpan Password Baru</button>
        </form>
        <?php if($mode==='otp'): ?>
          <p class="text-sm text-center md:text-left mt-5 opacity-80">Belum dapat kode? <a class="link font-medium" href="<?= h(BASE_URL.'/pages/forgot-password.php') ?>">Kirim ulang OTP</a></p>
        <?php endif; ?>
        <?php elseif(!$ok): ?>
          <a class="link text-sm" href="<?= h(BASE_URL.'/pages/forgot-password.php') ?>">Minta kode OTP baru</a>
        <?php endif; ?>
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
  var form=document.getElementById('resetForm');
  var btn=document.getElementById('resetBtn');
  if(form&&btn){
    form.addEventListener('submit',function(){
      if(!form.checkValidity()) return;
      if(btn.getAttribute('aria-busy')==='true') return;
      btn.setAttribute('aria-busy','true'); btn.disabled=true;
      btn.innerHTML='<span class="spin" aria-hidden="true"></span><span>Menyimpan password...</span>';
    });
  }
})();
</script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body>
</html>