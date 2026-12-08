<?php
require_once __DIR__ . '/../_response.php';

require_method('GET');
sync_realtime_status($pdo);

$idKat = trim((string)($_GET['kategori'] ?? ''));

try {
  $where = ["kk.id_kategori <> 'STD'", "kk.nama_kategori NOT LIKE '%Standard%'"];
  $params = [];
  if ($idKat !== '') { $where[] = 'kk.id_kategori = ?'; $params[] = $idKat; }

  $sql = "SELECT
      kk.id_kategori, kk.nama_kategori, kk.deskripsi, kk.foto, kk.bisa_dipesan_online,
      t.id_tipe, t.jenis_tempat_tidur, t.ukuran, t.lebar, t.panjang, t.kapasitas, t.harga,
      (SELECT COUNT(*) FROM tb_kamar km WHERE km.id_tipe = t.id_tipe) AS total_kamar,
      (SELECT COUNT(*) FROM tb_kamar km WHERE km.id_tipe = t.id_tipe AND km.status_kamar='Available') AS kamar_available
    FROM tb_tipe_kamar t
    JOIN tb_kategori_kamar kk ON kk.id_kategori = t.id_kategori
    WHERE " . implode(' AND ', $where) . "
    ORDER BY kk.nama_kategori ASC, t.harga ASC, t.jenis_tempat_tidur ASC";
  $st = $pdo->prepare($sql);
  $st->execute($params);
  $rows = $st->fetchAll();

  // Fasilitas per tipe
  $fas = [];
  try {
    $st2 = $pdo->query("SELECT tf.id_tipe, fk.nama_fasilitas FROM tb_tipe_fasilitas tf JOIN tb_fasilitas_kamar fk ON fk.id_fasilitas_kamar=tf.id_fasilitas_kamar ORDER BY fk.nama_fasilitas");
    foreach ($st2 as $r) { $fas[$r['id_tipe']][] = $r['nama_fasilitas']; }
  } catch (Throwable $e) {}

  $cats = [];
  foreach ($rows as $r) {
    $kid = $r['id_kategori'];
    if (!isset($cats[$kid])) {
      $cats[$kid] = [
        'id_kategori' => $kid,
        'nama_kategori' => $r['nama_kategori'],
        'deskripsi' => $r['deskripsi'],
        'foto' => $r['foto'],
        'bisa_dipesan_online' => (int)$r['bisa_dipesan_online'] === 1,
        'harga_min' => (int)$r['harga'],
        'tipe' => [],
      ];
    }
    $cats[$kid]['harga_min'] = min($cats[$kid]['harga_min'], (int)$r['harga']);
    $cats[$kid]['tipe'][] = [
      'id_tipe' => $r['id_tipe'],
      'jenis_tempat_tidur' => $r['jenis_tempat_tidur'],
      'ukuran' => (float)$r['ukuran'],
      'lebar' => (float)$r['lebar'],
      'panjang' => (float)$r['panjang'],
      'kapasitas' => (int)$r['kapasitas'],
      'harga' => (int)$r['harga'],
      'total_kamar' => (int)$r['total_kamar'],
      'kamar_available' => (int)$r['kamar_available'],
      'fasilitas' => $fas[$r['id_tipe']] ?? [],
    ];
  }

  json_out(['ok' => true, 'data' => ['kategori' => array_values($cats)]]);
} catch (Throwable $e) {
  json_out(['ok' => false, 'error' => 'Gagal mengambil daftar tipe kamar.'], 500);
}
