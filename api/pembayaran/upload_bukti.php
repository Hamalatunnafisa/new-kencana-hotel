<?php
require_once __DIR__ . '/../_response.php';

require_method('POST');
$tamu = require_tamu_api();

$idBayar = trim((string)($_POST['id_pembayaran'] ?? ''));
$idPesanan = trim((string)($_POST['id_pemesanan'] ?? ''));

if ($idBayar === '' && $idPesanan === '') {
  json_out(['ok'=>false,'error'=>'id_pembayaran atau id_pemesanan wajib diisi.'], 422);
}
if (!isset($_FILES['bukti']) || !is_array($_FILES['bukti'])) {
  json_out(['ok'=>false,'error'=>'File bukti wajib diunggah (field: bukti).'], 422);
}

$f = $_FILES['bukti'];
if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
  json_out(['ok'=>false,'error'=>'Gagal mengunggah file.'], 422);
}
if (($f['size'] ?? 0) > 5 * 1024 * 1024) {
  json_out(['ok'=>false,'error'=>'Ukuran file maksimal 5MB.'], 422);
}

$tmp = $f['tmp_name'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? finfo_file($finfo, $tmp) : '';
if ($finfo) finfo_close($finfo);
$allowed = ['image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf'];
if (!isset($allowed[$mime])) {
  json_out(['ok'=>false,'error'=>'Format file harus JPG, PNG, atau PDF.'], 422);
}

try {
  // Find pembayaran and verify ownership
  if ($idBayar !== '') {
    $st = $pdo->prepare("SELECT pb.id_pembayaran, pb.id_pemesanan, pb.status_bayar, p.id_tamu
      FROM tb_pembayaran pb JOIN tb_pemesanan p ON p.id_pemesanan=pb.id_pemesanan
      WHERE pb.id_pembayaran=? LIMIT 1");
    $st->execute([$idBayar]);
  } else {
    $st = $pdo->prepare("SELECT pb.id_pembayaran, pb.id_pemesanan, pb.status_bayar, p.id_tamu
      FROM tb_pembayaran pb JOIN tb_pemesanan p ON p.id_pemesanan=pb.id_pemesanan
      WHERE pb.id_pemesanan=? ORDER BY pb.id_pembayaran DESC LIMIT 1");
    $st->execute([$idPesanan]);
  }
  $row = $st->fetch();
  if (!$row) json_out(['ok'=>false,'error'=>'Data pembayaran tidak ditemukan.'], 404);
  if ($row['id_tamu'] !== $tamu['id_tamu']) json_out(['ok'=>false,'error'=>'Anda tidak berhak mengunggah bukti untuk pesanan ini.'], 403);
  if (in_array($row['status_bayar'], ['Success','Failed','Expired'], true)) {
    json_out(['ok'=>false,'error'=>'Pembayaran dengan status ini tidak dapat menerima bukti baru.'], 422);
  }

  $dir = __DIR__ . '/../../uploads/bukti_bayar';
  if (!is_dir($dir)) @mkdir($dir, 0777, true);
  $ext = $allowed[$mime];
  $name = 'bukti_' . preg_replace('/[^A-Za-z0-9_-]/','', $row['id_pembayaran']) . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
  $dest = $dir . '/' . $name;
  if (!move_uploaded_file($tmp, $dest)) {
    json_out(['ok'=>false,'error'=>'Gagal menyimpan file.'], 500);
  }
  $relPath = 'uploads/bukti_bayar/' . $name;

  $st = $pdo->prepare("UPDATE tb_pembayaran SET bukti_bayar=? WHERE id_pembayaran=?");
  $st->execute([$relPath, $row['id_pembayaran']]);

  json_out(['ok'=>true,'data'=>[
    'id_pembayaran'=>$row['id_pembayaran'],
    'id_pemesanan'=>$row['id_pemesanan'],
    'bukti_bayar'=>$relPath,
    'status_bayar'=>$row['status_bayar'],
  ]]);
} catch (Throwable $e) {
  json_out(['ok'=>false,'error'=>'Gagal mengunggah bukti pembayaran.'], 500);
}
