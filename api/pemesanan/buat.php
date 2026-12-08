<?php
require_once __DIR__ . '/../_response.php';

require_method('POST');
$tamu = require_tamu_api();
$in = api_input();
sync_realtime_status($pdo);

function field($in, $key, $default = '') {
  $v = $in[$key] ?? $default;
  return is_string($v) ? trim($v) : $v;
}

$idKat   = (string) field($in, 'id_kategori', '');
$idTipe  = (string) field($in, 'id_tipe', '');
$checkin = (string) field($in, 'checkin', '');
$checkout= (string) field($in, 'checkout', '');
$dewasa  = max(1, (int) ($in['jumlah_dewasa'] ?? $in['tamu'] ?? 1));
$anak    = max(0, (int) ($in['jumlah_anak'] ?? 0));
$extra   = ((string)($in['extra'] ?? '0') === '1' || $in['extra'] === 1 || $in['extra'] === true) ? 1 : 0;
$nama    = (string) field($in, 'nama', $tamu['nama'] ?? '');
$nowa    = (string) field($in, 'nowa', $tamu['no_hp'] ?? '');
$email   = (string) field($in, 'email', $tamu['email'] ?? '');
$negara  = (string) field($in, 'negara', $tamu['negara'] ?? 'Indonesia');
$untukOrangLain = ((string)($in['untuk_orang_lain'] ?? '0') === '1') ? 1 : 0;
$namaPenghuni = (string) field($in, 'nama_penghuni', '');
$kodeNegaraPenghuni = (string) field($in, 'kode_negara_penghuni', '');
$noHpPenghuni = (string) field($in, 'no_hp_penghuni', '');
$negaraPenghuni = (string) field($in, 'negara_penghuni', '');
$catatan = (string) field($in, 'catatan', '');
$metodeBayar = (string) field($in, 'metode_bayar', field($in, 'pay', 'Cash'));
$jenisBayar = (string) field($in, 'jenis_bayar', 'Penuh');

if (!in_array($metodeBayar, ['Cash','Transfer','QRIS','E-Wallet'], true)) $metodeBayar = 'Cash';
if (!in_array($jenisBayar, ['DP','Penuh'], true)) $jenisBayar = 'Penuh';
if ($negara === '') $negara = 'Indonesia';
if ($untukOrangLain !== 1) { $namaPenghuni=''; $kodeNegaraPenghuni=''; $noHpPenghuni=''; $negaraPenghuni=''; }

$errors = [];
if (!valid_date_ymd($checkin) || !valid_date_ymd($checkout)) $errors['tanggal'] = 'Format tanggal tidak valid (YYYY-MM-DD).';
$inTs = strtotime($checkin); $outTs = strtotime($checkout);
if (!$errors && (!$inTs || !$outTs || $outTs <= $inTs)) $errors['tanggal'] = 'Check-out harus setelah check-in.';
if ($idKat === '' && $idTipe === '') $errors['kamar'] = 'Pilih kategori atau tipe kamar.';
if ($nama === '' || $nowa === '' || $negara === '' || $email === '') $errors['tamu'] = 'Data pemesan wajib lengkap (nama, no HP/WA, negara, email).';
if ($untukOrangLain === 1 && ($namaPenghuni==='' || $kodeNegaraPenghuni==='' || $noHpPenghuni==='' || $negaraPenghuni==='')) {
  $errors['penghuni'] = 'Data penghuni wajib lengkap untuk pemesanan orang lain.';
}
if ($errors) json_out(['ok'=>false,'error'=>'Validasi gagal.','errors'=>$errors], 422);

$nights = max(1, (int) round(($outTs - $inTs) / 86400));

try {
  $pdo->beginTransaction();

  // Lock tipe row to serialize availability check for same tipe
  $tipeSql = "SELECT t.*, kk.nama_kategori, kk.bisa_dipesan_online
              FROM tb_tipe_kamar t
              JOIN tb_kategori_kamar kk ON kk.id_kategori = t.id_kategori
              WHERE " . ($idTipe !== '' ? "t.id_tipe = ?" : "t.id_kategori = ?") . "
              ORDER BY t.harga ASC, t.id_tipe ASC
              LIMIT 1 FOR UPDATE";
  $st = $pdo->prepare($tipeSql);
  $st->execute([$idTipe !== '' ? $idTipe : $idKat]);
  $tipe = $st->fetch();
  if (!$tipe) { $pdo->rollBack(); json_out(['ok'=>false,'error'=>'Tipe/kategori kamar tidak ditemukan.'], 404); }
  if ((int)$tipe['bisa_dipesan_online'] !== 1) { $pdo->rollBack(); json_out(['ok'=>false,'error'=>'Kamar ini tidak dapat dipesan online.'], 422); }

  $kap = max(1, (int)$tipe['kapasitas']);
  if ($dewasa > $kap && $extra !== 1) {
    // allow but warn; not blocking, capacity is informational
  }

  // Availability: total non-maintenance rooms - overlapping active details
  $st = $pdo->prepare("SELECT COUNT(*) FROM tb_kamar WHERE id_tipe = ? AND status_kamar <> 'Maintenance'");
  $st->execute([$tipe['id_tipe']]);
  $totalKamar = (int)$st->fetchColumn();

  $st = $pdo->prepare("SELECT COUNT(*) FROM tb_detail_pemesanan dp
    JOIN tb_pemesanan p ON p.id_pemesanan = dp.id_pemesanan
    WHERE dp.id_tipe = ?
      AND p.status_pesanan IN ('Pending','Confirmed','Checked-in')
      AND NOT (p.tgl_checkout <= ? OR p.tgl_checkin >= ?)");
  $st->execute([$tipe['id_tipe'], $checkin, $checkout]);
  $terpakai = (int)$st->fetchColumn();
  $sisa = $totalKamar - $terpakai;
  if ($sisa <= 0) {
    $pdo->rollBack();
    json_out(['ok'=>false,'error'=>'Kamar tidak tersedia pada tanggal yang dipilih.','data'=>['sisa_kamar'=>max(0,$sisa)]], 409);
  }

  // Pricing from DB
  $hargaMalam = (int)$tipe['harga'];
  $hargaExtra = 0; $dpPersen = 50; $batasBayarJam = 24;
  try {
    $cfg = $pdo->query("SELECT nama_pengaturan,nilai FROM tb_pengaturan WHERE nama_pengaturan IN ('harga_extra_bed','dp_persen','batas_bayar_jam')")->fetchAll();
    foreach ($cfg as $c) {
      if ($c['nama_pengaturan']==='harga_extra_bed') $hargaExtra = (int)$c['nilai'];
      if ($c['nama_pengaturan']==='dp_persen') $dpPersen = (float)$c['nilai'];
      if ($c['nama_pengaturan']==='batas_bayar_jam') $batasBayarJam = (int)$c['nilai'];
    }
  } catch (Throwable $e) {}
  if ($dpPersen <= 0) $dpPersen = 50;
  if ($batasBayarJam <= 0) $batasBayarJam = 24;

  $totalTagihan = ($hargaMalam + ($extra ? $hargaExtra : 0)) * $nights;
  $dpNominal = (int)max((int)ceil($totalTagihan * $dpPersen / 100), 100000);
  if ($dpNominal > $totalTagihan) $dpNominal = $totalTagihan;
  $bayarSekarang = ($jenisBayar === 'DP') ? $dpNominal : $totalTagihan;
  $sisaBayar = max(0, $totalTagihan - $bayarSekarang);

  // Sync tamu info
  try {
    $pdo->prepare("UPDATE tb_tamu SET nama=?, no_hp=?, negara=? WHERE id_tamu=?")
        ->execute([$nama, $nowa, $negara, $tamu['id_tamu']]);
  } catch (Throwable $e) {}

  $idPesanan = gen_num_id_api($pdo, 'tb_pemesanan', 'id_pemesanan', 'PS-', 4);
  $catFull = $catatan;
  if ($extra) $catFull = trim($catFull . ($catFull !== '' ? "\n" : '') . 'Permintaan: Extra bed (1).');

  $ins = $pdo->prepare("INSERT INTO tb_pemesanan
    (id_pemesanan,id_tamu,id_admin,sumber,tgl_pesan,tgl_checkin,tgl_checkout,jumlah_dewasa,jumlah_anak,permintaan_khusus,status_pesanan,untuk_orang_lain,nama_penghuni,kode_negara_penghuni,no_hp_penghuni,negara_penghuni)
    VALUES (?,?,NULL,'Online',NOW(),?,?,?,?,?,'Pending',?,?,?,?,?)");
  $ins->execute([
    $idPesanan, $tamu['id_tamu'], $checkin, $checkout, $dewasa, $anak,
    ($catFull !== '' ? $catFull : null),
    $untukOrangLain,
    ($namaPenghuni !== '' ? $namaPenghuni : null),
    ($kodeNegaraPenghuni !== '' ? $kodeNegaraPenghuni : null),
    ($noHpPenghuni !== '' ? $noHpPenghuni : null),
    ($negaraPenghuni !== '' ? $negaraPenghuni : null),
  ]);

  $idDetail = gen_num_id_api($pdo, 'tb_detail_pemesanan', 'id_detail', 'DT-', 4);
  $pdo->prepare("INSERT INTO tb_detail_pemesanan (id_detail,id_pemesanan,id_tipe,id_kamar,harga_per_malam) VALUES (?,?,?,?,?)")
      ->execute([$idDetail, $idPesanan, $tipe['id_tipe'], null, $hargaMalam]);

  $idBayar = gen_num_id_api($pdo, 'tb_pembayaran', 'id_pembayaran', 'BYR-', 4);
  $batas = date('Y-m-d H:i:s', strtotime('+' . (int)$batasBayarJam . ' hours'));
  $catBayar = $jenisBayar === 'DP'
    ? ('Reservasi online. DP sebesar Rp ' . number_format($bayarSekarang,0,',','.') . ' dari total Rp ' . number_format($totalTagihan,0,',','.') . '. Sisa dilunasi di hotel.')
    : 'Reservasi online. Pembayaran penuh.';
  $pdo->prepare("INSERT INTO tb_pembayaran (id_pembayaran,id_pemesanan,id_admin,metode_bayar,jenis_bayar,jumlah,bukti_bayar,status_bayar,batas_bayar,tgl_bayar,catatan)
    VALUES (?,?,NULL,?,?,?,NULL,'Pending',?,NULL,?)")
      ->execute([$idBayar, $idPesanan, $metodeBayar, $jenisBayar, $bayarSekarang, $batas, $catBayar]);

  $pdo->commit();

  json_out([
    'ok' => true,
    'data' => [
      'id_pemesanan' => $idPesanan,
      'id_pembayaran' => $idBayar,
      'status_pesanan' => 'Pending',
      'status_bayar' => 'Pending',
      'checkin' => $checkin,
      'checkout' => $checkout,
      'malam' => $nights,
      'kamar' => [
        'id_kategori' => $tipe['id_kategori'],
        'nama_kategori' => $tipe['nama_kategori'],
        'id_tipe' => $tipe['id_tipe'],
        'jenis_tempat_tidur' => $tipe['jenis_tempat_tidur'],
        'harga_per_malam' => $hargaMalam,
      ],
      'harga_extra_bed' => $extra ? $hargaExtra : 0,
      'total_tagihan' => $totalTagihan,
      'bayar_sekarang' => $bayarSekarang,
      'sisa_bayar' => $sisaBayar,
      'jenis_bayar' => $jenisBayar,
      'metode_bayar' => $metodeBayar,
      'batas_bayar' => $batas,
    ],
  ], 201);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  json_out(['ok'=>false,'error'=>'Gagal membuat pemesanan.','detail'=>($e->getMessage())], 500);
}
