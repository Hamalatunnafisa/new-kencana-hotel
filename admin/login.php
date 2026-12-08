<?php
require_once __DIR__ . '/../config/app.php';

if (admin_user()) { header('Location: ./'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (($_SESSION['lock'] ?? 0) > time()) {
    $error = 'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.';
  } elseif (!csrf_check($_POST['csrf'] ?? '')) {
    $error = 'Sesi kedaluwarsa, silakan muat ulang halaman.';
  } else {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';

    $st = $pdo->prepare('SELECT * FROM tb_admin WHERE username = ? LIMIT 1');
    $st->execute([$u]);
    $a = $st->fetch();

    if ($a && (int)$a['status_aktif'] === 1 && password_verify($p, $a['password'])) {
      session_regenerate_id(true);
      $_SESSION['admin'] = [
        'id'          => $a['id_admin'],
        'nama'        => $a['nama'],
        'username'    => $a['username'],
        'peran'       => $a['peran'],
        'foto_profil' => $a['foto_profil'] ?? null,
      ];
      unset($_SESSION['try'], $_SESSION['lock']);
      $pdo->prepare('UPDATE tb_admin SET last_login = ? WHERE id_admin = ?')
          ->execute([date('Y-m-d H:i:s'), $a['id_admin']]);
      header('Location: ./');
      exit;
    }

    $_SESSION['try'] = ($_SESSION['try'] ?? 0) + 1;
    if ($_SESSION['try'] >= 5) { $_SESSION['lock'] = time() + 300; $_SESSION['try'] = 0; }
    $error = 'Username atau password salah.';
  }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login Admin · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<link rel="stylesheet" href="<?= asset('css/login.css') ?>">
</head>
<body class="auth-page">
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<button class="theme" data-theme-toggle type="button" aria-label="Ganti tema">☀</button>

<main class="card">
  <section class="hero">
    <div class="logo"><img class="logo-img" src="<?= asset('img/logo-hotel.png') ?>" alt="New Kencana"><div><b>NEW KENCANA</b><small>HOTEL</small></div></div>
    <div>
      <h2>Kelola hotel<br>dengan <b>lebih tenang</b>.</h2>
      <p>Satu tempat untuk reservasi, kamar, pembayaran, dan laporan harian New Kencana Hotel Purbalingga.</p>
      <div class="chips"><span>Reservasi</span><span>Kamar</span><span>Pembayaran</span><span>Laporan</span></div>
    </div>
  </section>

  <section class="form">
    <div class="tag">Portal Admin</div>
    <h1>Selamat datang</h1>
    <p class="sub">Masuk untuk melanjutkan ke dashboard.</p>

    <?php if ($error): ?><div class="alert show"><?= e($error) ?></div><?php endif; ?>

    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

      <label for="u">Username</label>
      <div class="field">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
        <input id="u" name="username" type="text" placeholder="Masukkan username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
      </div>

      <label for="p">Password</label>
      <div class="field">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>
        <input id="p" name="password" type="password" placeholder="Masukkan password" required>
        <button class="eye" data-toggle-pass="p" type="button" aria-label="Lihat password"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
      </div>

      <button class="btn" type="submit">Masuk ke Dashboard</button>
    </form>
    <p class="foot"><a href="<?= BASE_URL ?>/">← Kembali ke website</a></p>
  </section>
</main>
<script src="<?= asset('js/admin.js') ?>"></script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body>
</html>