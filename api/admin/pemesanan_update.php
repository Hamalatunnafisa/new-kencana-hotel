<?php
require_once __DIR__ . '/../_response.php';

require_method('POST');
$admin = require_admin_api();
$in = api_input();

$idPesanan = trim((string)($in['id_pemesanan'] ?? ''));
$aksi = strtolower(trim((string)($in['aksi'] ?? $in['status'] ?? '')));

if ($idPesanan === '') json_out(['ok'=>false,'error'=>'id_pemesanan wajib diisi.'], 422);
if ($aksi === '') json_out(['ok'=>false,'error'=>'aksi/status wajib diisi.'], 422);

$map = [
  'confirm' => 'Confirmed',
  'confirmed' => 'Confirmed',
  'checkin' => 'Checked-in',
  'checked-in' => 'Checked-in',
  'checked_in' => 'Checked-in',
  'checkout' => 'Completed',
  'check-out' => 'Completed',
  'complete' => 'Completed',
  'completed' => 'Completed',
  'cancel' => 'Cancelled',
  'cancelled' => 'Cancelled',
  'pending' => 'Pending',
];
if (!isset($map[$aksi])) {
  json_out(['ok'=>false,'error'=>'Aksi tidak valid. Gunakan: confirm, checkin, checkout/complete, cancel, pending.'], 422);
}
$newStatus = $map[$aksi];

try {
  $st = $pdo->prepare("SELECT id_pemesanan, status_pesanan FROM tb_pemesanan WHERE id_pemesanan=? LIMIT 1");
  $st->execute([$idPesanan]);
  $p = $st->fetch();
  if (!$p) json_out(['ok'=>false,'error'=>'Pemesanan tidak ditemukan.'], 404);

  $old = $p['status_pesanan'];
  // Basic transition guard
  $allowed = [
    'Pending' => ['Confirmed','Cancelled'],
    'Confirmed' => ['Checked-in','Cancelled','Pending'],
    'Checked-in' => ['Completed','Cancelled'],
    'Completed' => [],
    'Cancelled' => [],
  ];
  if ($old === $newStatus) {
    json_out(['ok'=>true,'data'=>['id_pemesanan'=>$idPesanan,'status_pesanan'=>$newStatus,'changed'=>false]]);
  }
  if (!in_array($newStatus, $allowed[$old] ?? [], true) && !is_super()) {
    json_out(['ok'=>false,'error'=>"Transisi status $old -> $newStatus tidak diizinkan."], 422);
  }

  $pdo->beginTransaction();
  $st = $pdo->prepare("UPDATE tb_pemesanan SET status_pesanan=?, id_admin=? WHERE id_pemesanan=?");
  $st->execute([$newStatus, $admin['id'], $idPesanan]);

  // If cancelled, optionally mark pending payments as Failed? Better conservative: leave payments; admin handles.
  // If confirmed and there is pending cash/full payment, we can keep as is.

  // Log aktivitas (best-effort)
  try {
    $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin, aksi, nama_tabel, id_data, keterangan, waktu)
      VALUES (?,?,?,?,?,NOW())")
      ->execute([$admin['id'], 'UPDATE_STATUS', 'tb_pemesanan', $idPesanan, "Status $old -> $newStatus"]);
  } catch (Throwable $e) {}

  $pdo->commit();

  json_out(['ok'=>true,'data'=>[
    'id_pemesanan'=>$idPesanan,
    'status_lama'=>$old,
    'status_pesanan'=>$newStatus,
    'changed'=>true,
  ]]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  json_out(['ok'=>false,'error'=>'Gagal memperbarui status pemesanan.'], 500);
}
