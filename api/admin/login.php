<?php
require_once __DIR__ . '/../_response.php';

require_method('POST');
$in = api_input();

$username = trim((string)($in['username'] ?? ''));
$password = (string)($in['password'] ?? '');

if ($username === '' || $password === '') {
  json_out(['ok'=>false,'error'=>'Username dan password wajib diisi.'], 422);
}

// Optional CSRF check if provided
if (isset($in['csrf']) && $in['csrf'] !== '' && !csrf_check((string)$in['csrf'])) {
  json_out(['ok'=>false,'error'=>'CSRF token tidak valid.'], 403);
}

if (($_SESSION['lock'] ?? 0) > time()) {
  json_out(['ok'=>false,'error'=>'Terlalu banyak percobaan. Coba lagi beberapa menit lagi.'], 429);
}

try {
  $st = $pdo->prepare("SELECT * FROM tb_admin WHERE username = ? LIMIT 1");
  $st->execute([$username]);
  $a = $st->fetch();

  $ok = $a && password_verify($password, (string)$a['password']);
  if ($ok && array_key_exists('status_aktif', $a)) $ok = ((int)$a['status_aktif'] === 1);

  if (!$ok) {
    $_SESSION['try'] = ($_SESSION['try'] ?? 0) + 1;
    if ($_SESSION['try'] >= 5) { $_SESSION['lock'] = time() + 300; $_SESSION['try'] = 0; }
    json_out(['ok'=>false,'error'=>'Username atau password salah.'], 401);
  }

  session_regenerate_id(true);
  $_SESSION['admin'] = [
    'id'          => $a['id_admin'],
    'nama'        => $a['nama'],
    'username'    => $a['username'],
    'peran'       => $a['peran'],
    'foto_profil' => $a['foto_profil'] ?? null,
  ];
  unset($_SESSION['try'], $_SESSION['lock']);

  try {
    $pdo->prepare("UPDATE tb_admin SET last_login=? WHERE id_admin=?")->execute([date('Y-m-d H:i:s'), $a['id_admin']]);
  } catch (Throwable $e) {}

  json_out(['ok'=>true,'data'=>[
    'id'=>$a['id_admin'],
    'nama'=>$a['nama'],
    'username'=>$a['username'],
    'peran'=>$a['peran'],
  ]]);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>'Gagal login.'], 500);
}
