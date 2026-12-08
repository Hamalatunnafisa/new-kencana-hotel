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

function tamu_user() { return $_SESSION['tamu'] ?? null; }
function tamu_login_required($redirect = null) {
  if (!tamu_user()) {
    $to = $redirect ?: (BASE_URL . '/pages/login.php');
    header('Location: ' . $to); exit;
  }
}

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

if (!function_exists('h')) {
  function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('rp')) {
  function rp($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

function kategori_foto_url(string $id_kategori, ?string $fotoDb = null): string {
  $fotoDb = trim((string)$fotoDb);
  if ($fotoDb !== '') {
    if (preg_match('~^https?://~i', $fotoDb)) return $fotoDb;
    return BASE_URL . '/' . ltrim($fotoDb, '/');
  }
  $map = [
    'DLX' => 'assets/img/kamar/deluxe.jpeg',
    'SMT' => 'assets/img/kamar/smart.jpeg',
    'SUP' => 'assets/img/kamar/superior.jpeg',
  ];
  if (isset($map[$id_kategori])) return BASE_URL . '/' . $map[$id_kategori];
  $guess = 'assets/img/kamar/' . strtolower($id_kategori) . '.jpeg';
  $root = dirname(__DIR__);
  if (is_file($root . '/' . $guess)) return BASE_URL . '/' . $guess;
  foreach (['jpg','png','webp'] as $ext) {
    $g = 'assets/img/kamar/' . strtolower($id_kategori) . '.' . $ext;
    if (is_file($root . '/' . $g)) return BASE_URL . '/' . $g;
  }
  return BASE_URL . '/assets/img/kamar/room.jpg';
}
}
if (!function_exists('cfg')) {
  function cfg($key, $default = '') {
    global $pdo; static $c = null;
    if ($c === null) {
      $c = [];
      try { foreach ($pdo->query("SELECT nama_pengaturan,nilai FROM tb_pengaturan") as $r) { $c[$r['nama_pengaturan']] = $r['nilai']; } } catch (Throwable $e) {}
    }
    return array_key_exists($key, $c) && $c[$key] !== null && $c[$key] !== '' ? $c[$key] : $default;
  }
}
if (!function_exists('konten')) {
  function konten($kunci, $default = '') {
    global $pdo; static $k = null;
    if ($k === null) {
      $k = [];
      try { foreach ($pdo->query("SELECT kunci_konten,isi FROM tb_konten") as $r) { $k[$r['kunci_konten']] = $r['isi']; } } catch (Throwable $e) {}
    }
    return array_key_exists($kunci, $k) && $k[$kunci] !== null && $k[$kunci] !== '' ? $k[$kunci] : $default;
  }
}

if (!function_exists('send_mail')) {
  function send_mail(string $to, string $subject, string $html, string $alt = ''): bool {
    $mailCfg = __DIR__ . '/../config/mail.php';
    if (is_file($mailCfg)) require_once $mailCfg;

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (is_file($autoload)) require_once $autoload;

    if (!class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
      throw new RuntimeException('PHPMailer belum terpasang. Jalankan composer install.');
    }

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->CharSet = 'UTF-8';
    $mail->isSMTP();
    $mail->Host = defined('MAIL_HOST') ? MAIL_HOST : '';
    $mail->Port = defined('MAIL_PORT') ? (int)MAIL_PORT : 587;
    $mail->SMTPAuth = (defined('MAIL_USERNAME') && MAIL_USERNAME !== '');
    $mail->Username = defined('MAIL_USERNAME') ? MAIL_USERNAME : '';
    $mail->Password = defined('MAIL_PASSWORD') ? MAIL_PASSWORD : '';
    $enc = defined('MAIL_ENCRYPTION') ? strtolower((string)MAIL_ENCRYPTION) : 'tls';
    if ($enc === 'ssl') $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
    elseif ($enc === 'tls') $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    else $mail->SMTPSecure = '';

    $from = defined('MAIL_FROM') ? MAIL_FROM : 'no-reply@example.com';
    $fromName = defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'Hotel';
    $mail->setFrom($from, $fromName);
    $mail->addAddress($to);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $html;
    $mail->AltBody = $alt !== '' ? $alt : trim(strip_tags($html));
    $mail->send();
    return true;
  }
}