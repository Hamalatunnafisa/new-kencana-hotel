<?php
require_once __DIR__ . '/../_response.php';

require_method('GET');
require_admin_api();
sync_realtime_status($pdo);

try {
  $pendingPesanan = (int)$pdo->query("SELECT COUNT(*) FROM tb_pemesanan WHERE status_pesanan='Pending'")->fetchColumn();
  $pendingBayar = (int)$pdo->query("SELECT COUNT(*) FROM tb_pembayaran WHERE status_bayar='Pending'")->fetchColumn();
  $refundReq = (int)$pdo->query("SELECT COUNT(*) FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetchColumn();
  $st = $pdo->prepare("SELECT COUNT(*) FROM tb_pemesanan WHERE tgl_checkin=? AND status_pesanan IN ('Pending','Confirmed')");
  $st->execute([date('Y-m-d')]);
  $checkinToday = (int)$st->fetchColumn();

  $st2 = $pdo->query("SELECT id_pemesanan, tgl_pesan, status_pesanan, sumber, t.nama AS tamu
    FROM tb_pemesanan p JOIN tb_tamu t ON t.id_tamu=p.id_tamu
    ORDER BY p.tgl_pesan DESC, p.id_pemesanan DESC LIMIT 1");
  $latest = $st2->fetch(PDO::FETCH_ASSOC) ?: null;

  json_out(['ok'=>true,'data'=>[
    'pending_pesanan'=>$pendingPesanan,
    'pending_bayar'=>$pendingBayar,
    'refund_requested'=>$refundReq,
    'checkin_today'=>$checkinToday,
    'latest_pemesanan'=>$latest,
    'server_time'=>date('Y-m-d H:i:s'),
  ]]);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>'Gagal mengambil notifikasi.'], 500);
}
