<?php
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
  session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
  session_start();
}

$root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE_URL', ($doc && stripos($root, $doc) === 0) ? rtrim(substr($root, strlen($doc)), '/') : '/newkencana');
define('APP_NAME', 'New Kencana Hotel');

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/functions.php';