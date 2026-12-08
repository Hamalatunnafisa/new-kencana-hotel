<?php
require_once __DIR__ . '/../_response.php';

require_method('GET');

$id = trim((string)($_GET['id_pemesanan'] ?? $_GET['kode'] ?? ''));
$verifier = trim((string)($_GET['verifier'] ?? $_GET['no_hp'] ?? $_GET['email'] ?? ''));

if ($id === '') json_out(['ok'=>false,'error'=>'id_pemesanan wajib diisi.'], 422);

try {
  // If tamu logged in and owns booking, allow without verifier
  $tamu = tamu_user();
  $owned = false;
  if ($tamu) {
    $st = $pdo->prepare("SELECT id_pemesanan FROM tb_pemesanan WHERE id_pemesanan=? AND id_tamu=? LIMIT 1");
    $st->execute([$id, $tamu['id_tamu']]);
    $owned = (bool)$st->fetchColumn();
  }

  if (!$owned && $verifier === '') {
    json_out(['ok'=>false,'error'=>'Masukkan no HP atau email pemesan untuk verifikasi.'], 422);
  }

  $sql = "SELECT p.*, t.nama, t.email, t.no_hp, t.negara
          FROM tb_pemesanan p
          JOIN tb_tamu t ON t.id_tamu = p.id_tamu
          WHERE p.id_pemesanan = ? LIMIT 1";
  $st = $pdo->prepare($sql);
  $st->execute([$id]);
  $p = $st->fetch();
  if (!$p) json_out(['ok'=>false,'error'=>'Pemesanan tidak ditemukan.'], 404);

  if (!$owned) {
    $v = preg_replace('/\s+/', '', strtolower($verifier));
    $okVer = in_array($v, [
      preg_replace('/\s+/', '', strtolower((string)$p['no_hp'])),
      preg_replace('/\s+/', '', strtolower((string)$p['email'])),
    ], true);
    if (!$okVer) json_out(['ok'=>false,'error'=>'Verifikasi gagal. Data tidak cocok.'], 403);
  }

  $st = $pdo->prepare("SELECT dp.*, t.jenis_tempat_tidur, kk.nama_kategori
    FROM tb_detail_pemesanan dp
    JOIN tb_tipe_kamar t ON t.id_tipe = dp.id_tipe
    JOIN tb_kategori_kamar kk ON kk.id_kategori = t.id_kategori
    WHERE dp.id_pemesanan=?");
  $st->execute([$id]);
  $details = $st->fetchAll();

  $st = $pdo->prepare("SELECT id_pembayaran, metode_bayar, jenis_bayar, jumlah, status_bayar, batas_bayar, tgl_bayar, bukti_bayar
    FROM tb_pembayaran WHERE id_pemesanan=? ORDER BY tgl_bayar DESC, id_pembayaran DESC");
  $st->execute([$id]);
  $pays = $st->fetchAll();

  $st = $pdo->prepare("SELECT id_pembatalan, status_pembatalan, persen_refund, nominal_refund, tgl_pengajuan, tgl_proses, alasan
    FROM tb_pembatalan WHERE id_pemesanan=? ORDER BY tgl_pengajuan DESC LIMIT 1");
  $st->execute([$id]);
  $batal = $st->fetch() ?: null;

  $inTs = strtotime($p['tgl_checkin']); $outTs = strtotime($p['tgl_checkout']);
  $nights = ($inTs && $outTs) ? max(1, (int)round(($outTs-$inTs)/86400)) : 1;

  json_out(['ok'=>true,'data'=>[
    'id_pemesanan' => $p['id_pemesanan'],
    'status_pesanan' => $p['status_pesanan'],
    'sumber' => $p['sumber'],
    'tgl_pesan' => $p['tgl_pesan'],
    'checkin' => $p['tgl_checkin'],
    'checkout' => $p['tgl_checkout'],
    'malam' => $nights,
    'jumlah_dewasa' => (int)$p['jumlah_dewasa'],
    'jumlah_anak' => (int)$p['jumlah_anak'],
    'tamu' => ['nama'=>$p['nama'],'email'=>$p['email'],'no_hp'=>$p['no_hp'],'negara'=>$p['negara']],
    'detail' => array_map(function($d){
      return [
        'id_detail'=>$d['id_detail'],'id_tipe'=>$d['id_tipe'],'id_kamar'=>$d['id_kamar'],
        'nama_kategori'=>$d['nama_kategori'],'jenis_tempat_tidur'=>$d['jenis_tempat_tidur'],
        'harga_per_malam'=>(int)$d['harga_per_malam']
      ];
    }, $details),
    'pembayaran' => array_map(function($x){
      return [
        'id_pembayaran'=>$x['id_pembayaran'],'metode_bayar'=>$x['metode_bayar'],'jenis_bayar'=>$x['jenis_bayar'],
        'jumlah'=>(int)$x['jumlah'],'status_bayar'=>$x['status_bayar'],'batas_bayar'=>$x['batas_bayar'],
        'tgl_bayar'=>$x['tgl_bayar'],'bukti_bayar'=>$x['bukti_bayar']
      ];
    }, $pays),
    'pembatalan' => $batal,
  ]]);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>'Gagal mengambil status pemesanan.'], 500);
}
