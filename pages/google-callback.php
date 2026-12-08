<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/google.php';

function google_login_fail(string $msg, string $next = ''): void {
  $_SESSION['google_login_error'] = $msg;
  $to = BASE_URL . '/pages/login.php';
  if ($next !== '' && strpos($next, '/') === 0) {
    $to .= '?next=' . urlencode($next);
  }
  header('Location: ' . $to);
  exit;
}

function google_http_post(string $url, array $fields): array {
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_POST => true,
      CURLOPT_POSTFIELDS => http_build_query($fields),
      CURLOPT_HTTPHEADER => ['Accept: application/json'],
      CURLOPT_TIMEOUT => 20,
    ]);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false) throw new RuntimeException('Gagal menghubungi Google: ' . $err);
    $json = json_decode($body, true);
    return ['status' => $status, 'json' => is_array($json) ? $json : [], 'raw' => $body];
  }
  $ctx = stream_context_create([
    'http' => [
      'method' => 'POST',
      'header' => "Content-Type: application/x-www-form-urlencoded\r\nAccept: application/json\r\n",
      'content' => http_build_query($fields),
      'timeout' => 20,
      'ignore_errors' => true,
    ],
  ]);
  $body = @file_get_contents($url, false, $ctx);
  $status = 0;
  if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) $status = (int)$m[1];
  if ($body === false) throw new RuntimeException('Gagal menghubungi Google.');
  $json = json_decode($body, true);
  return ['status' => $status, 'json' => is_array($json) ? $json : [], 'raw' => $body];
}

function google_http_get(string $url, string $accessToken): array {
  if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
      CURLOPT_RETURNTRANSFER => true,
      CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken, 'Accept: application/json'],
      CURLOPT_TIMEOUT => 20,
    ]);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($body === false) throw new RuntimeException('Gagal mengambil data Google: ' . $err);
    $json = json_decode($body, true);
    return ['status' => $status, 'json' => is_array($json) ? $json : [], 'raw' => $body];
  }
  $ctx = stream_context_create([
    'http' => [
      'method' => 'GET',
      'header' => "Authorization: Bearer " . $accessToken . "\r\nAccept: application/json\r\n",
      'timeout' => 20,
      'ignore_errors' => true,
    ],
  ]);
  $body = @file_get_contents($url, false, $ctx);
  $status = 0;
  if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) $status = (int)$m[1];
  if ($body === false) throw new RuntimeException('Gagal mengambil data Google.');
  $json = json_decode($body, true);
  return ['status' => $status, 'json' => is_array($json) ? $json : [], 'raw' => $body];
}

if (tamu_user()) {
  header('Location: ' . BASE_URL . '/index.php');
  exit;
}

if (!google_oauth_configured()) {
  google_login_fail('Login Google belum dikonfigurasi.');
}

$state = (string)($_GET['state'] ?? '');
$code = (string)($_GET['code'] ?? '');
$errParam = (string)($_GET['error'] ?? '');
$expectedState = (string)($_SESSION['google_oauth_state'] ?? '');
$next = (string)($_SESSION['google_oauth_next'] ?? '');
$started = (int)($_SESSION['google_oauth_time'] ?? 0);

unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_next'], $_SESSION['google_oauth_time']);

if ($next !== '' && strpos($next, '/') !== 0) $next = '';

if ($errParam !== '') {
  $msg = $errParam === 'access_denied' ? 'Login Google dibatalkan.' : 'Login Google gagal: ' . $errParam;
  google_login_fail($msg, $next);
}

if ($state === '' || $expectedState === '' || !hash_equals($expectedState, $state)) {
  google_login_fail('Sesi login Google tidak valid. Silakan coba lagi.', $next);
}

if ($started <= 0 || (time() - $started) > 600) {
  google_login_fail('Sesi login Google kedaluwarsa. Silakan coba lagi.', $next);
}

if ($code === '') {
  google_login_fail('Kode otorisasi Google tidak ditemukan.', $next);
}

try {
  $tokenRes = google_http_post('https://oauth2.googleapis.com/token', [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => google_redirect_uri(),
    'grant_type' => 'authorization_code',
  ]);
  if ($tokenRes['status'] < 200 || $tokenRes['status'] >= 300 || empty($tokenRes['json']['access_token'])) {
    google_login_fail('Gagal mendapatkan token dari Google. Pastikan konfigurasi OAuth benar.', $next);
  }
  $accessToken = (string)$tokenRes['json']['access_token'];

  $userRes = google_http_get('https://openidconnect.googleapis.com/v1/userinfo', $accessToken);
  if ($userRes['status'] < 200 || $userRes['status'] >= 300) {
    google_login_fail('Gagal mengambil profil Google.', $next);
  }

  $gu = $userRes['json'];
  $googleId = trim((string)($gu['sub'] ?? ''));
  $email = strtolower(trim((string)($gu['email'] ?? '')));
  $emailVerified = $gu['email_verified'] ?? false;
  $emailVerified = ($emailVerified === true || $emailVerified === 'true' || $emailVerified === 1 || $emailVerified === '1');
  $nama = trim((string)($gu['name'] ?? ''));
  $avatar = trim((string)($gu['picture'] ?? ''));
  if ($avatar !== '' && !preg_match('#^https?://#i', $avatar)) $avatar = '';
  if (strlen($avatar) > 500) $avatar = '';

  if ($googleId === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    google_login_fail('Data akun Google tidak lengkap.', $next);
  }
  if (!$emailVerified) {
    google_login_fail('Email Google belum terverifikasi. Gunakan email yang sudah terverifikasi.', $next);
  }
  if ($nama === '') {
    $nama = strstr($email, '@', true) ?: 'Tamu Google';
  }

  $tamu = null;

  // 1) Cari berdasarkan google_id
  try {
    $st = $pdo->prepare("SELECT * FROM tb_tamu WHERE google_id=? LIMIT 1");
    $st->execute([$googleId]);
    $tamu = $st->fetch() ?: null;
  } catch (Throwable $e) { /* kolom google_id mungkin belum ada */ }

  // 2) Cari berdasarkan email
  if (!$tamu) {
    $st = $pdo->prepare("SELECT * FROM tb_tamu WHERE email=? LIMIT 1");
    $st->execute([$email]);
    $tamu = $st->fetch() ?: null;
  }

  $aktif = !$tamu || !array_key_exists('status_akun', $tamu) || (int)$tamu['status_akun'] === 1;
  if ($tamu && !$aktif) {
    google_login_fail('Akun tamu tidak aktif. Silakan hubungi resepsionis.', $next);
  }

  if ($tamu) {
    // Link akun existing ke Google
    try {
      $upd = $pdo->prepare("UPDATE tb_tamu SET google_id=COALESCE(NULLIF(google_id,''),?), google_avatar=?, last_login=NOW() WHERE id_tamu=?");
      $upd->execute([$googleId, $avatar !== '' ? $avatar : null, $tamu['id_tamu']]);
    } catch (Throwable $e) {
      try {
        $upd = $pdo->prepare("UPDATE tb_tamu SET last_login=NOW() WHERE id_tamu=?");
        $upd->execute([$tamu['id_tamu']]);
      } catch (Throwable $e2) {}
    }
    // Refresh data minimal
    $tamu['google_id'] = $tamu['google_id'] ?: $googleId;
    if ($avatar !== '') $tamu['google_avatar'] = $avatar;
  } else {
    // Buat akun tamu baru
    $id = 'TM-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    for ($i = 0; $i < 5; $i++) {
      $chk = $pdo->prepare("SELECT 1 FROM tb_tamu WHERE id_tamu=? LIMIT 1");
      $chk->execute([$id]);
      if (!$chk->fetch()) break;
      $id = 'TM-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    }
    $randomPass = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

    $inserted = false;
    $attempts = [
      ["INSERT INTO tb_tamu (id_tamu,nama,email,no_hp,negara,password,status_akun,google_id,google_avatar,tgl_daftar,last_login) VALUES (?,?,?,?,?,?,1,?,?,NOW(),NOW())",
        [$id,$nama,$email,'-','Indonesia',$randomPass,$googleId,$avatar !== '' ? $avatar : null]],
      ["INSERT INTO tb_tamu (id_tamu,nama,email,no_hp,password,status_akun,google_id,google_avatar,tgl_daftar,last_login) VALUES (?,?,?,?,?,1,?,?,NOW(),NOW())",
        [$id,$nama,$email,'-',$randomPass,$googleId,$avatar !== '' ? $avatar : null]],
      ["INSERT INTO tb_tamu (id_tamu,nama,email,no_hp,negara,password,status_akun,tgl_daftar) VALUES (?,?,?,?,?,?,1,NOW())",
        [$id,$nama,$email,'-','Indonesia',$randomPass]],
      ["INSERT INTO tb_tamu (id_tamu,nama,email,no_hp,jenis_identitas,no_identitas,tgl_daftar) VALUES (?,?,?,?, 'KTP',?,NOW())",
        [$id,$nama,$email,'-','GOOGLE-' . substr($googleId, 0, 12)]],
    ];
    foreach ($attempts as $a) {
      try {
        $ins = $pdo->prepare($a[0]);
        $ins->execute($a[1]);
        $inserted = true;
        break;
      } catch (Throwable $e) { /* coba skema berikutnya */ }
    }
    if (!$inserted) {
      google_login_fail('Gagal membuat akun tamu dari Google. Pastikan migrasi database sudah dijalankan.', $next);
    }

    $tamu = [
      'id_tamu' => $id,
      'nama' => $nama,
      'email' => $email,
      'no_hp' => '-',
      'negara' => 'Indonesia',
      'status_akun' => 1,
      'google_id' => $googleId,
    ];
  }

  session_regenerate_id(true);
  $_SESSION['tamu'] = [
    'id_tamu' => $tamu['id_tamu'],
    'nama' => $tamu['nama'] ?? $nama,
    'email' => $tamu['email'] ?? $email,
    'no_hp' => $tamu['no_hp'] ?? '-',
    'negara' => $tamu['negara'] ?? 'Indonesia',
  ];

  $needsProfile = in_array(trim((string)($_SESSION['tamu']['no_hp'] ?? '')), ['', '-'], true);
  if ($needsProfile) {
    $_SESSION['profil_notice'] = 'Selamat datang! Lengkapi profil kamu (nama dan nomor HP/WA) agar data pemesanan lebih akurat.';
  }
  $to = ($next !== '' && strpos($next, '/') === 0) ? $next : (BASE_URL . '/index.php');
  if ($needsProfile && $next === '') {
    $to = BASE_URL . '/pages/profil.php';
  }
  header('Location: ' . $to);
  exit;

} catch (Throwable $e) {
  error_log('Google login error: ' . $e->getMessage());
  $msg = 'Terjadi kesalahan saat login Google.';
  $detail = trim($e->getMessage());
  if ($detail !== '') $msg .= ' (' . mb_substr($detail, 0, 180) . ')';
  google_login_fail($msg, $next);
}
