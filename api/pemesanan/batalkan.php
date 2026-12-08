<?php
require_once __DIR__ . '/../_response.php';

require_method('POST');
$tamu = require_tamu_api();
$in = api_input();

$idPesanan = trim((string)($in['id_pemesanan'] ?? ''));
$alasan = trim((string)($in['alasan'] ?? ''));
$namaBank = trim((string)($in['nama_bank'] ?? ''));
$noRek = trim((string)($in['no_rekening'] ?? ''));
$atasNama = trim((string)($in['atas_nama'] ?? ''));

if ($idPesanan === '') json_out(['ok'=>false,'error'=>'id_pemesanan wajib diisi.'], 422);
if ($alasan === '') json_out(['ok'=>false,'error'=>'Alasan pembatalan wajib diisi.'], 422);

try {
  $st = $pdo->prepare("SELECT id_pemesanan, id_tamu, status_pesanan FROM tb_pemesanan WHERE id_pemesanan=? LIMIT 1");
  $st->execute([$idPesanan]);
  $p = $st->fetch();
  if (!$p) json_out(['ok'=>false,'error'=>'Pemesanan tidak ditemukan.'], 404);
  if ($p['id_tamu'] !== $tamu['id_tamu']) json_out(['ok'=>false,'error'=>'Anda tidak berhak membatalkan pesanan ini.'], 403);
  if (in_array($p['status_pesanan'], ['Cancelled','Completed'], true)) {
    json_out(['ok'=>false,'error'=>'Pesanan tidak dapat dibatalkan pada status ini.'], 422);
  }
  if ($p['status_pesanan'] === 'Checked-in') {
    json_out(['ok'=>false,'error'=>'Pesanan sudah check-in. Hubungi resepsionis untuk pembatalan.'], 422);
  }

  $st = $pdo->prepare("SELECT id_pembatalan, status_pembatalan FROM tb_pembatalan WHERE id_pemesanan=? LIMIT 1");
  $st->execute([$idPesanan]);
  $existing = $st->fetch();
  if ($existing) {
    json_out(['ok'=>false,'error'=>'Pengajuan pembatalan sudah ada.','data'=>['id_pembatalan'=>$existing['id_pembatalan'],'status_pembatalan'=>$existing['status_pembatalan']]], 409);
  }

  $idBtl = gen_num_id_api($pdo, 'tb_pembatalan', 'id_pembatalan', 'BTL-', 3);
  $st = $pdo->prepare("INSERT INTO tb_pembatalan (id_pembatalan,id_pemesanan,id_admin,tgl_pengajuan,alasan,status_pembatalan,nama_bank,no_rekening,atas_nama)
    VALUES (?,?,NULL,CURDATE(),?,'Requested',?,?,?)");
  $st->execute([
    $idBtl, $idPesanan, $alasan,
    $namaBank !== '' ? $namaBank : null,
    $noRek !== '' ? $noRek : null,
    $atasNama !== '' ? $atasNama : null,
  ]);

  json_out(['ok'=>true,'data'=>[
    'id_pembatalan'=>$idBtl,
    'id_pemesanan'=>$idPesanan,
    'status_pembatalan'=>'Requested',
    'tgl_pengajuan'=>date('Y-m-d'),
  ]], 201);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>'Gagal mengajukan pembatalan.'], 500);
}
