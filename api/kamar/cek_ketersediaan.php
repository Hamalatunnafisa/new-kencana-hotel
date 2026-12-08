<?php
require_once __DIR__ . '/../_response.php';

require_method('GET');
sync_realtime_status($pdo);

$checkin  = trim((string)($_GET['checkin'] ?? ''));
$checkout = trim((string)($_GET['checkout'] ?? ''));
$idKat    = trim((string)($_GET['kategori'] ?? ''));
$idTipe   = trim((string)($_GET['tipe'] ?? ''));

if (!valid_date_ymd($checkin) || !valid_date_ymd($checkout)) {
  json_out(['ok' => false, 'error' => 'Format tanggal tidak valid. Gunakan YYYY-MM-DD.'], 422);
}
$inTs = strtotime($checkin);
$outTs = strtotime($checkout);
if (!$inTs || !$outTs || $outTs <= $inTs) {
  json_out(['ok' => false, 'error' => 'Tanggal check-out harus setelah check-in.'], 422);
}
$nights = max(1, (int) round(($outTs - $inTs) / 86400));

try {
  $where = ["kk.id_kategori <> 'STD'", "kk.nama_kategori NOT LIKE '%Standard%'", 'kk.bisa_dipesan_online = 1'];
  $params = [];
  if ($idKat !== '') { $where[] = 'kk.id_kategori = ?'; $params[] = $idKat; }
  if ($idTipe !== '') { $where[] = 't.id_tipe = ?'; $params[] = $idTipe; }

  $sql = "SELECT
      kk.id_kategori, kk.nama_kategori, kk.deskripsi, kk.foto,
      t.id_tipe, t.jenis_tempat_tidur, t.ukuran, t.lebar, t.panjang, t.kapasitas, t.harga,
      (SELECT COUNT(*) FROM tb_kamar km WHERE km.id_tipe = t.id_tipe) AS total_kamar,
      (SELECT COUNT(*) FROM tb_kamar km
        WHERE km.id_tipe = t.id_tipe
          AND km.status_kamar <> 'Maintenance'
          AND km.id_kamar NOT IN (
            SELECT dp.id_kamar
            FROM tb_detail_pemesanan dp
            JOIN tb_pemesanan p ON p.id_pemesanan = dp.id_pemesanan
            WHERE dp.id_kamar IS NOT NULL
              AND p.status_pesanan IN ('Pending','Confirmed','Checked-in')
              AND NOT (p.tgl_checkout <= ? OR p.tgl_checkin >= ?)
          )
      ) AS sisa_kamar
    FROM tb_tipe_kamar t
    JOIN tb_kategori_kamar kk ON kk.id_kategori = t.id_kategori
    WHERE " . implode(' AND ', $where) . "
    ORDER BY kk.nama_kategori ASC, t.harga ASC, t.jenis_tempat_tidur ASC";

  $execParams = array_merge([$checkin, $checkout], $params);
  $st = $pdo->prepare($sql);
  $st->execute($execParams);
  $rows = $st->fetchAll();

  // Group by kategori
  $cats = [];
  foreach ($rows as $r) {
    $kid = $r['id_kategori'];
    if (!isset($cats[$kid])) {
      $cats[$kid] = [
        'id_kategori' => $kid,
        'nama_kategori' => $r['nama_kategori'],
        'deskripsi' => $r['deskripsi'],
        'foto' => $r['foto'],
        'harga_min' => (int)$r['harga'],
        'sisa_kamar_total' => 0,
        'total_kamar' => 0,
        'tipe' => [],
      ];
    }
    $sisa = max(0, (int)$r['sisa_kamar']);
    $total = max(0, (int)$r['total_kamar']);
    $cats[$kid]['sisa_kamar_total'] += $sisa;
    $cats[$kid]['total_kamar'] += $total;
    $cats[$kid]['harga_min'] = min($cats[$kid]['harga_min'], (int)$r['harga']);
    $cats[$kid]['tipe'][] = [
      'id_tipe' => $r['id_tipe'],
      'jenis_tempat_tidur' => $r['jenis_tempat_tidur'],
      'ukuran' => (float)$r['ukuran'],
      'lebar' => (float)$r['lebar'],
      'panjang' => (float)$r['panjang'],
      'kapasitas' => (int)$r['kapasitas'],
      'harga' => (int)$r['harga'],
      'total_kamar' => $total,
      'sisa_kamar' => $sisa,
      'tersedia' => $sisa > 0,
    ];
  }

  json_out([
    'ok' => true,
    'data' => [
      'checkin' => $checkin,
      'checkout' => $checkout,
      'malam' => $nights,
      'kategori' => array_values($cats),
    ],
  ]);
} catch (Throwable $e) {
  json_out(['ok' => false, 'error' => 'Gagal memeriksa ketersediaan.'], 500);
}
