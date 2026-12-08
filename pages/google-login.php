<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/google.php';

if (tamu_user()) {
  header('Location: ' . BASE_URL . '/index.php');
  exit;
}

if (!google_oauth_configured()) {
  $_SESSION['google_login_error'] = 'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET di config/google.php.';
  $nextParam = trim($_GET['next'] ?? '');
  $to = BASE_URL . '/pages/login.php';
  if ($nextParam !== '' && strpos($nextParam, '/') === 0) $to .= '?next=' . urlencode($nextParam);
  header('Location: ' . $to);
  exit;
}

$next = trim($_GET['next'] ?? '');
if ($next !== '' && strpos($next, '/') !== 0) {
  $next = '';
}

$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;
$_SESSION['google_oauth_next'] = $next;
$_SESSION['google_oauth_time'] = time();

$params = http_build_query([
  'client_id' => GOOGLE_CLIENT_ID,
  'redirect_uri' => google_redirect_uri(),
  'response_type' => 'code',
  'scope' => 'openid email profile',
  'state' => $state,
  'prompt' => 'select_account',
  'access_type' => 'online',
  'include_granted_scopes' => 'true',
]);

header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . $params);
exit;
