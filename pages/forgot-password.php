<?php
require_once __DIR__ . '/../config/app.php';
if (tamu_user()) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$namaHotel = konten('nama_hotel', defined('APP_NAME') ? APP_NAME : 'New Kencana Hotel');
$err = '';
$ok = '';
$email = trim($_POST['email'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'Sesi kedaluwarsa, silakan muat ulang halaman.';
  } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = 'Masukkan email yang valid.';
  } else {
    try {
      $st = $pdo->prepare("SELECT id_tamu,email,nama FROM tb_tamu WHERE email=? LIMIT 1");
      $st->execute([$email]);
      $t = $st->fetch();
      if ($t) {
        $otp = (string)random_int(100000, 999999);
        $hash = password_hash($otp, PASSWORD_DEFAULT);
        $exp = date('Y-m-d H:i:s', time() + 600);
        $pdo->prepare("UPDATE tb_reset_password SET sudah_dipakai=1 WHERE id_tamu=? AND jenis='Reset Password' AND sudah_dipakai=0")
            ->execute([$t['id_tamu']]);
        $pdo->prepare("INSERT INTO tb_reset_password (id_tamu,token,jenis,kadaluarsa,sudah_dipakai) VALUES (?,?,?,?,0)")
            ->execute([$t['id_tamu'], $hash, 'Reset Password', $exp]);

        $nama = trim((string)($t['nama'] ?? 'Tamu'));
        $subject = 'Kode OTP Reset Password - ' . $namaHotel;
        $safeNama = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
        $safeHotel = htmlspecialchars($namaHotel, ENT_QUOTES, 'UTF-8');
        $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
        $html = "<div style='font-family:Arial,sans-serif;line-height:1.6;color:#1f2937'>"
              . "<h2 style='margin:0 0 12px'>Reset Password</h2>"
              . "<p>Halo {$safeNama},</p>"
              . "<p>Gunakan kode OTP berikut untuk mereset password akun {$safeHotel} Anda:</p>"
              . "<div style='font-size:28px;font-weight:700;letter-spacing:6px;margin:16px 0;color:#0b1b45'>{$safeOtp}</div>"
              . "<p>Kode ini berlaku selama <strong>10 menit</strong> dan hanya dapat digunakan sekali.</p>"
              . "<p>Jika Anda tidak meminta reset password, abaikan email ini.</p>"
              . "</div>";
        $alt = "Halo {$nama}, kode OTP reset password {$namaHotel} Anda adalah: {$otp}. Berlaku 10 menit.";
        send_mail((string)$t['email'], $subject, $html, $alt);
      }
      $ok = 'Jika email terdaftar, kode OTP reset password telah dikirim. Silakan cek inbox/spam email Anda.';
    } catch (Throwable $e) {
      $detail = trim($e->getMessage());
      $err = 'Gagal mengirim kode OTP. ' . ($detail !== '' ? 'Detail: ' . $detail : 'Pastikan konfigurasi SMTP di config/mail.php sudah benar.');
    }
  }
}
?>
<!DOCTYPE html><html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lupa Password - <?= h($namaHotel) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<style>
body{font-family:Inter,sans-serif;background:#050d26;color:#fff;min-height:100vh;margin:0}
.hotel-backdrop{position:fixed;inset:0;z-index:-1;background:linear-gradient(rgba(5,13,38,.50),rgba(11,27,69,.62)), url('<?= h(BASE_URL.'/assets/img/bg-hero.jpg') ?>') center/cover no-repeat;transform:translateZ(0)}
.glass{background:rgba(9,18,43,.2);backdrop-filter:blur(18px);border:1px solid rgba(255,255,255,.25);border-radius:10px}
.inp{width:100%;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.2);background:rgba(255,255,255,.08);color:#fff;outline:none;transition:border-color .2s,box-shadow .2s}
.inp:focus{border-color:rgba(127,166,255,.7);box-shadow:0 0 0 4px rgba(127,166,255,.18)}
.btn{width:100%;padding:12px;border-radius:10px;background:#fff;color:#0b1b45;font-weight:600;border:0;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:8px;transition:transform .15s,filter .15s}
.btn:hover{transform:translateY(-1px);filter:brightness(.97)}
.btn:disabled,.btn[aria-busy="true"]{opacity:.72;cursor:not-allowed;transform:none}
.spin{width:16px;height:16px;border:2px solid rgba(11,27,69,.25);border-top-color:#0b1b45;border-radius:50%;animation:sp .7s linear infinite;flex:0 0 16px}
@keyframes sp{to{transform:rotate(360deg)}}
a.link{color:#7fa6ff}
.alert{padding:10px 12px;border-radius:10px;font-size:14px;display:flex;gap:10px;align-items:flex-start}
.alert .ic{flex:0 0 18px;margin-top:1px}
.err{background:rgba(239,68,68,.15);border:1px solid rgba(239,68,68,.3);color:#fecaca}
.ok{background:rgba(34,197,94,.15);border:1px solid rgba(34,197,94,.3);color:#dcfce7}
.help{font-size:12px;color:rgba(255,255,255,.62);margin-top:6px;line-height:1.45}
:focus-visible{outline:2px solid rgba(127,166,255,.9);outline-offset:2px}
</style>
</head><body>
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<div class="hotel-backdrop"></div>
<div class="max-w-md mx-auto px-4 py-10">
  <a href="<?= h(BASE_URL.'/pages/login.php') ?>" class="inline-flex items-center gap-2 text-sm link mb-6">&larr; Kembali ke Masuk</a>
  <div class="glass p-6 md:p-8">
    <h1 class="text-xl font-semibold mb-1">Lupa Password</h1>
    <p class="text-sm opacity-80 mb-4">Masukkan email akun tamu Anda. Kami akan mengirim kode OTP untuk reset password.</p>
    <?php if($err): ?><div class="alert err mb-3 text-sm" role="alert" aria-live="assertive"><svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7.5v5M12 15.5h.01"/></svg><div><?= h($err) ?></div></div><?php endif; ?>
    <?php if($ok): ?>
      <div class="alert ok mb-3 text-sm" role="status" aria-live="polite"><svg class="ic" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12.5 2.5 2.5 4.5-5"/></svg><div><?= h($ok) ?></div></div>
      <a class="btn mb-3" href="<?= h(BASE_URL.'/pages/reset-password.php?email='.urlencode($email)) ?>">Lanjut Reset Password</a>
    <?php endif; ?>
    <form method="post" class="space-y-3" id="forgotForm">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <div>
        <label class="text-xs uppercase tracking-wider opacity-80" for="email">Email</label>
        <input class="inp mt-1" id="email" type="email" name="email" value="<?= h($email) ?>" required autocomplete="email" placeholder="nama@email.com" aria-describedby="emailHelp">
        <p class="help" id="emailHelp">Masukkan email akun tamu. Kode OTP akan dikirim jika email terdaftar.</p>
      </div>
      <button class="btn" type="submit" id="forgotBtn"><?= $ok ? 'Kirim Ulang Kode OTP' : 'Kirim Kode OTP' ?></button>
    </form>
  </div>
</div>
<script>
(function(){
  var form=document.getElementById('forgotForm');
  var btn=document.getElementById('forgotBtn');
  if(form&&btn){
    form.addEventListener('submit',function(){
      if(!form.checkValidity()) return;
      if(btn.getAttribute('aria-busy')==='true') return;
      btn.setAttribute('aria-busy','true'); btn.disabled=true;
      btn.innerHTML='<span class="spin" aria-hidden="true"></span><span>Mengirim OTP...</span>';
    });
  }
})();
</script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body></html>