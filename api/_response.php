<?php
require_once __DIR__ . '/../config/app.php';

function json_out($data, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store');
  echo json_encode($data, JSON_UNESCAPED_UNICODE);
  exit;
}

function json_body(): array {
  $ct = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
  if (stripos($ct, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (is_array($data)) return $data;
  }
  if (!empty($_POST)) return $_POST;
  $raw = file_get_contents('php://input');
  $data = json_decode($raw ?: '', true);
  return is_array($data) ? $data : [];
}

function require_method(string ...$methods): void {
  $m = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
  if (!in_array($m, $methods, true)) {
    json_out(['ok' => false, 'error' => 'Method not allowed'], 405);
  }
}

function require_tamu_api(): array {
  $t = tamu_user();
  if (!$t) json_out(['ok' => false, 'error' => 'Unauthorized. Silakan login terlebih dahulu.'], 401);
  return $t;
}

function require_admin_api(bool $superOnly = false): array {
  $a = admin_user();
  if (!$a) json_out(['ok' => false, 'error' => 'Unauthorized. Silakan login admin.'], 401);
  if ($superOnly && !is_super()) json_out(['ok' => false, 'error' => 'Forbidden.'], 403);
  return $a;
}

function api_input(): array {
  $body = json_body();
  return array_merge($_GET, $body);
}

function valid_date_ymd(?string $d): bool {
  if (!$d || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
  $dt = DateTime::createFromFormat('Y-m-d', $d);
  return $dt && $dt->format('Y-m-d') === $d;
}

function gen_num_id_api(PDO $pdo, string $table, string $col, string $prefix, int $pad = 3): string {
  $st = $pdo->query("SELECT `$col` FROM `$table` WHERE `$col` LIKE " . $pdo->quote($prefix . '%') . " ORDER BY `$col` DESC LIMIT 1");
  $last = $st->fetchColumn();
  $n = $last ? ((int) preg_replace('/\D/', '', substr((string)$last, strlen($prefix))) + 1) : 1;
  return $prefix . str_pad((string)$n, $pad, '0', STR_PAD_LEFT);
}

/**
 * Auto-sync status realtime berdasarkan tanggal:
 * - Checked-in yang sudah lewat tgl_checkout -> Completed, kamar kembali Available.
 * Aman dipanggil berulang (idempotent).
 */
function sync_realtime_status(PDO $pdo): void {
  $today = date('Y-m-d');
  try {
    $st = $pdo->prepare("SELECT id_pemesanan FROM tb_pemesanan WHERE status_pesanan='Checked-in' AND tgl_checkout <= ? LIMIT 50");
    $st->execute([$today]);
    $ids = $st->fetchAll(PDO::FETCH_COLUMN);
    if (!$ids) return;
    $pdo->beginTransaction();
    foreach ($ids as $id) {
      $pdo->prepare("UPDATE tb_pemesanan SET status_pesanan='Completed' WHERE id_pemesanan=? AND status_pesanan='Checked-in'")
          ->execute([$id]);
      $st2 = $pdo->prepare("SELECT id_kamar FROM tb_detail_pemesanan WHERE id_pemesanan=? AND id_kamar IS NOT NULL");
      $st2->execute([$id]);
      $kamarIds = $st2->fetchAll(PDO::FETCH_COLUMN);
      if ($kamarIds) {
        $ph = implode(',', array_fill(0, count($kamarIds), '?'));
        $upd = $pdo->prepare("UPDATE tb_kamar SET status_kamar='Available' WHERE id_kamar IN ($ph) AND status_kamar <> 'Maintenance'");
        $upd->execute($kamarIds);
      }
      try {
        $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin, aksi, nama_tabel, id_data, keterangan, waktu) VALUES (NULL,'AUTO_CHECKOUT','tb_pemesanan',?, ?, NOW())")
            ->execute([$id, 'Auto-complete: checkout date passed']);
      } catch (Throwable $e) {}
    }
    $pdo->commit();
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
  }
}
