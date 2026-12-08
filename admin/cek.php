<?php
require_once __DIR__ . '/../config/app.php';
if (!in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) exit('Hanya localhost');
?>
<!DOCTYPE html><meta charset="utf-8"><title>Cek</title>
<body style="font-family:sans-serif;padding:20px;line-height:1.7">
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<h3>1. File & CSS</h3>
<?php
foreach (['assets/css/admin.css','assets/css/login.css','assets/js/admin.js','config/database.php'] as $f) {
  $p = __DIR__ . '/../' . $f;
  echo e($f) . ': ' . (is_file($p) ? filesize($p) . ' byte' . (filesize($p) < 50 ? ' <b style="color:red">(KOSONG!)</b>' : ' ✔') : '<b style="color:red">TIDAK ADA</b>') . '<br>';
}
echo 'BASE_URL: <b>' . e(BASE_URL) . '</b><br>';
echo 'login.php memakai login.css: ' . (strpos(file_get_contents(__DIR__ . '/login.php'), 'login.css') !== false ? '✔ versi baru' : '<b style="color:red">VERSI LAMA</b>') . '<br>';
?>
<h3>2. Akun di database</h3>
<?php foreach ($pdo->query('SELECT id_admin, username, peran, status_aktif, password FROM tb_admin') as $r): ?>
  id=<b>[<?= e($r['id_admin']) ?>]</b> username=<b><?= e($r['username']) ?></b> (<?= e($r['peran']) ?>, aktif=<?= (int)$r['status_aktif'] ?>)
  → password: <?= str_starts_with($r['password'], '$2y$') ? '✔ hash' : '<b style="color:red">BUKAN HASH</b>' ?><br>
<?php endforeach; ?>
<h3>3. Tes password</h3>
<form method="post">
  <input name="u" placeholder="username" value="<?= e($_POST['u'] ?? '') ?>">
  <input name="p" placeholder="password" value="<?= e($_POST['p'] ?? '') ?>">
  <button>Tes</button>
</form>
<?php
if ($_POST) {
  $st = $pdo->prepare('SELECT password FROM tb_admin WHERE username = ?');
  $st->execute([$_POST['u']]);
  $h = $st->fetchColumn();
  echo $h === false ? '<b style="color:red">Username tidak ditemukan</b>'
     : (password_verify($_POST['p'], $h) ? '<b style="color:green">Password COCOK ✔</b>' : '<b style="color:red">Password TIDAK cocok</b>');
}
?>
<p style="color:red">Hapus file ini setelah selesai.</p>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body>