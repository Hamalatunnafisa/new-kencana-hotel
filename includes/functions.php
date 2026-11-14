<?php
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function asset(string $path): string {
  $f = __DIR__ . '/../assets/' . $path;
  return BASE_URL . '/assets/' . $path . '?v=' . (is_file($f) ? filemtime($f) : time());
}

function csrf_token() {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}
function csrf_check($t) {
  return !empty($_SESSION['csrf']) && is_string($t) && hash_equals($_SESSION['csrf'], $t);
}

function admin_user()  { return $_SESSION['admin'] ?? null; }
function is_super()    { return (admin_user()['peran'] ?? '') === 'Super Admin'; }

function admin_login_required() {
  if (!admin_user()) { header('Location: ' . BASE_URL . '/admin/login.php'); exit; }
  // hydrate foto_profil for existing sessions
  if (!array_key_exists('foto_profil', $_SESSION['admin'])) {
    try {
      global $pdo;
      $st = $pdo->prepare('SELECT foto_profil FROM tb_admin WHERE id_admin = ? LIMIT 1');
      $st->execute([$_SESSION['admin']['id']]);
      $_SESSION['admin']['foto_profil'] = $st->fetchColumn() ?: null;
    } catch (Throwable $e) { $_SESSION['admin']['foto_profil'] = null; }
  }
}
function super_required() {
  admin_login_required();
  if (!is_super()) { http_response_code(403); exit('Akses ditolak: khusus Super Admin.'); }
}