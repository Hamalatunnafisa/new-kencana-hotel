<?php
require_once __DIR__ . '/../config/app.php';
admin_login_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');

// Kamar + tipe + kategori
$roomsStmt = $pdo->query("SELECT k.id_kamar, k.nomor_kamar, k.lantai, k.status_kamar, k.id_tipe,
  t.jenis_tempat_tidur, t.harga, t.id_kategori, kk.nama_kategori
  FROM tb_kamar k
  JOIN tb_tipe_kamar t ON t.id_tipe = k.id_tipe
  JOIN tb_kategori_kamar kk ON kk.id_kategori = t.id_kategori
  ORDER BY k.lantai, CAST(k.nomor_kamar AS UNSIGNED), k.nomor_kamar");
$rooms = $roomsStmt->fetchAll();
$totRooms = count($rooms);
$occRooms = count(array_filter($rooms, fn($r) => $r['status_kamar'] === 'Occupied'));
$mntRooms = count(array_filter($rooms, fn($r) => $r['status_kamar'] === 'Maintenance'));
$avRooms = $totRooms - $occRooms - $mntRooms;
$occPct = $totRooms ? round($occRooms / $totRooms * 100) : 0;

// Tipe summary per kategori
$tipeStmt = $pdo->query("SELECT t.id_tipe, t.jenis_tempat_tidur, t.harga, kk.id_kategori, kk.nama_kategori,
  COUNT(k.id_kamar) AS total_unit,
  SUM(CASE WHEN k.status_kamar='Available' THEN 1 ELSE 0 END) AS unit_available
  FROM tb_tipe_kamar t
  JOIN tb_kategori_kamar kk ON kk.id_kategori = t.id_kategori
  LEFT JOIN tb_kamar k ON k.id_tipe = t.id_tipe
  GROUP BY t.id_tipe, t.jenis_tempat_tidur, t.harga, kk.id_kategori, kk.nama_kategori
  ORDER BY kk.nama_kategori, t.jenis_tempat_tidur");
$kategori = [];
foreach ($tipeStmt->fetchAll() as $tr) {
  $k = $tr['nama_kategori'];
  if (!isset($kategori[$k])) $kategori[$k] = ['nama'=>$k,'id_kategori'=>$tr['id_kategori'],'total'=>0,'available'=>0,'harga_min'=>null,'beds'=>[]];
  $kategori[$k]['total'] += (int)$tr['total_unit'];
  $kategori[$k]['available'] += (int)$tr['unit_available'];
  $kategori[$k]['harga_min'] = $kategori[$k]['harga_min'] === null ? (int)$tr['harga'] : min($kategori[$k]['harga_min'], (int)$tr['harga']);
  $kategori[$k]['beds'][$tr['jenis_tempat_tidur']] = true;
}

// Check-in/out hari ini
$ciStmt = $pdo->prepare("SELECT
  SUM(CASE WHEN status_pesanan IN ('Pending','Confirmed') THEN 1 ELSE 0 END) AS menunggu,
  SUM(CASE WHEN status_pesanan='Checked-in' THEN 1 ELSE 0 END) AS selesai
  FROM tb_pemesanan WHERE tgl_checkin = ?");
$ciStmt->execute([$today]); $ciStat = $ciStmt->fetch() ?: ['menunggu'=>0,'selesai'=>0];
$ciTotal = (int)($ciStat['menunggu'] ?? 0) + (int)($ciStat['selesai'] ?? 0);
$coStmt = $pdo->prepare("SELECT COUNT(*) AS c FROM tb_pemesanan WHERE tgl_checkout = ? AND status_pesanan IN ('Checked-in','Confirmed','Completed')");
$coStmt->execute([$today]); $coTotal = (int)($coStmt->fetch()['c'] ?? 0);

// Revenue hari ini (super)
$revToday = 0; $revYesterday = 0; $revDelta = null;
if ($super) {
  $revStmt = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) AS total FROM tb_pembayaran WHERE status_bayar='Success' AND DATE(tgl_bayar)=?");
  $revStmt->execute([$today]); $revToday = (int)($revStmt->fetch()['total'] ?? 0);
  $y = date('Y-m-d', strtotime('-1 day'));
  $revStmt->execute([$y]); $revYesterday = (int)($revStmt->fetch()['total'] ?? 0);
  if ($revYesterday > 0) $revDelta = round((($revToday - $revYesterday) / $revYesterday) * 100, 1);
}

// Pemesanan terbaru
$bookings = $pdo->query("SELECT p.id_pemesanan, p.sumber, p.tgl_checkin, p.tgl_checkout, p.status_pesanan, t.nama AS tamu,
  (SELECT k2.nomor_kamar FROM tb_detail_pemesanan d2 JOIN tb_kamar k2 ON k2.id_kamar=d2.id_kamar WHERE d2.id_pemesanan=p.id_pemesanan LIMIT 1) AS kamar
  FROM tb_pemesanan p JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  ORDER BY p.tgl_pesan DESC, p.id_pemesanan DESC LIMIT 10")->fetchAll();

// Counts & lists
$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$ciPendStmt = $pdo->prepare("SELECT COUNT(*) c FROM tb_pemesanan WHERE tgl_checkin=? AND status_pesanan IN ('Pending','Confirmed')");
$ciPendStmt->execute([$today]); $ciPending = (int)$ciPendStmt->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];
$payList = $pdo->query("SELECT * FROM tb_pembayaran ORDER BY (status_bayar='Pending') DESC, tgl_bayar DESC, id_pembayaran DESC LIMIT 20")->fetchAll();
$canList = $pdo->query("SELECT b.*, t.nama AS tamu FROM tb_pembatalan b JOIN tb_pemesanan p ON p.id_pemesanan=b.id_pemesanan JOIN tb_tamu t ON t.id_tamu=p.id_tamu ORDER BY (b.status_pembatalan='Requested') DESC, b.tgl_pengajuan DESC LIMIT 20")->fetchAll();
$ciListStmt = $pdo->prepare("SELECT p.id_pemesanan, t.nama AS tamu, (SELECT k2.nomor_kamar FROM tb_detail_pemesanan d2 JOIN tb_kamar k2 ON k2.id_kamar=d2.id_kamar WHERE d2.id_pemesanan=p.id_pemesanan LIMIT 1) AS kamar
  FROM tb_pemesanan p JOIN tb_tamu t ON t.id_tamu=p.id_tamu WHERE p.tgl_checkin=? AND p.status_pesanan IN ('Pending','Confirmed') ORDER BY p.id_pemesanan");
$ciListStmt->execute([$today]); $ciList = $ciListStmt->fetchAll();
$coListStmt = $pdo->prepare("SELECT p.id_pemesanan, t.nama AS tamu, (SELECT k2.nomor_kamar FROM tb_detail_pemesanan d2 JOIN tb_kamar k2 ON k2.id_kamar=d2.id_kamar WHERE d2.id_pemesanan=p.id_pemesanan LIMIT 1) AS kamar
  FROM tb_pemesanan p JOIN tb_tamu t ON t.id_tamu=p.id_tamu WHERE p.tgl_checkout=? AND p.status_pesanan IN ('Checked-in','Confirmed') ORDER BY p.id_pemesanan");
$coListStmt->execute([$today]); $coList = $coListStmt->fetchAll();

if (!function_exists('rp')) { function rp($n){ return 'Rp'.number_format((float)$n,0,',','.'); } }
if (!function_exists('initials')) { function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; } }
if (!function_exists('shortName')) { function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); } }
if (!function_exists('stClass')) { function stClass($st){ return ['Pending'=>'p-warn','Confirmed'=>'p-info','Checked-in'=>'p-ok','Completed'=>'p-mute','Cancelled'=>'p-bad'][$st] ?? 'p-mute'; } }
if (!function_exists('payClass')) { function payClass($st){ return ['Pending'=>'p-warn','Success'=>'p-ok','Failed'=>'p-bad','Expired'=>'p-mute'][$st] ?? 'p-mute'; } }
if (!function_exists('canClass')) { function canClass($st){ return ['Requested'=>'p-warn','Approved'=>'p-ok','Rejected'=>'p-bad','Completed'=>'p-mute'][$st] ?? 'p-mute'; } }
if (!function_exists('dmy')) { function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; } }
if (!function_exists('dm')) { function dm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M',$t):'-'; } }

$hour = (int)date('G');
$greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
$ini = initials($adm['nama']); $nmShort = shortName($adm['nama']);
$roleLabel = $adm['peran']; $roleKey = $super ? 'super' : 'staff';

function icon($name, $class='icon') {
  $p = [
    'home'     => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M10 20v-5h4v5"/>',
    'booking'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h4"/>',
    'key'      => '<circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 9.2-9.2M16 7l3 3"/>',
    'bed'      => '<path d="M3 7v11"/><path d="M3 14h18v4"/><path d="M21 11v7"/><path d="M7 11a2 2 0 1 0 0 .01"/><path d="M7 14v-3h9a5 5 0 0 1 5 5"/>',
    'card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
    'alert'    => '<path d="M12 3 2 20h20z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    'refund'   => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
    'chart'    => '<path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 16v-5"/><path d="M12 16V8"/><path d="M16 16v-3"/>',
    'money'    => '<circle cx="12" cy="12" r="9"/><path d="M15 9.5c-.5-1-1.6-1.5-3-1.5-1.7 0-3 1-3 2.25S10.3 12 12 12s3 .75 3 2.25S13.7 16.5 12 16.5c-1.4 0-2.5-.5-3-1.5"/><path d="M12 6v2m0 8v2"/>',
    'globe'    => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18"/><path d="M12 3a14 14 0 0 0 0 18"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1 1 0 0 0 .2 1.1l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1 1 0 0 0-1.1-.2 1 1 0 0 0-.6.9V20a2 2 0 0 1-4 0v-.1a1 1 0 0 0-.7-.9 1 1 0 0 0-1.1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1 1 0 0 0 .2-1.1 1 1 0 0 0-.9-.6H4a2 2 0 0 1 0-4h.1a1 1 0 0 0 .9-.7 1 1 0 0 0-.2-1.1l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1 1 0 0 0 1.1.2h.1a1 1 0 0 0 .6-.9V4a2 2 0 0 1 4 0v.1a1 1 0 0 0 .6.9 1 1 0 0 0 1.1-.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1 1 0 0 0-.2 1.1v.1a1 1 0 0 0 .9.6H20a2 2 0 0 1 0 4h-.1a1 1 0 0 0-.9.6z"/>',
    'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
    'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
    'crown'    => '<path d="M3 7l4 4 5-7 5 7 4-4v11H3z"/><path d="M3 18h18"/>',
    'shield'   => '<path d="M12 3 4 6v6c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V6z"/>',
    'in'       => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>',
    'out'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
    'bag'      => '<rect x="4" y="7" width="16" height="13" rx="2"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/><path d="M9 12v4M15 12v4"/>',
    'door'     => '<path d="M5 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5z"/><path d="M13 12h.01"/><path d="M17 5h2v14h-2"/>',
    'spark'    => '<path d="M12 3v4M12 17v4M4.9 4.9l2.8 2.8M16.3 16.3l2.8 2.8M3 12h4M17 12h4M4.9 19.1l2.8-2.8M16.3 7.7l2.8-2.8"/>',
    'menu'     => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    'msg'      => '<path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'log'      => '<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0b1b45">
<title>Dashboard · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
</head>
<body>
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<div class="overlay" id="overlay"></div>
<div class="app">
  <aside class="side glass" id="sidebar">
    <div class="logo"><img class="logo-img" src="<?= asset('img/logo-hotel.png') ?>" alt="New Kencana"><div class="logo-txt"><b>NEW KENCANA</b><small>HOTEL · ADMIN</small></div></div>
    <nav class="nav">
      <div class="nav-group">Operasional</div>
      <a class="on" href="./"><span class="ic"><?= icon('home') ?></span><span class="label">Dashboard</span></a>
      <a href="pemesanan/"><span class="ic"><?= icon('booking') ?></span><span class="label">Pemesanan</span></a>
      <a href="pemesanan/checkin.php"><span class="ic"><?= icon('key') ?></span><span class="label">Check-in / Check-out</span></a>
      <a href="kamar/"><span class="ic"><?= icon('bed') ?></span><span class="label">Status Kamar</span></a>
      <a href="kritik/"><span class="ic"><?= icon('msg') ?></span><span class="label">Kritik &amp; Saran</span></a>
      <a href="log/"><span class="ic"><?= icon('log') ?></span><span class="label">Log Aktivitas</span></a>
      <div class="nav-group">Keuangan</div>
      <a href="pembayaran/"><span class="ic"><?= icon('card') ?></span><span class="label">Pembayaran</span><?php if($payPending>0): ?><span class="tag"><?= $payPending ?></span><?php endif; ?></a>
      <a href="denda/"><span class="ic"><?= icon('alert') ?></span><span class="label">Denda</span></a>
      <a href="pembatalan/"><span class="ic"><?= icon('refund') ?></span><span class="label">Pembatalan &amp; Refund</span><?php if($refundReq>0): ?><span class="tag"><?= $refundReq ?></span><?php endif; ?></a>
      <?php if($super): ?><a href="laporan/"><span class="ic"><?= icon('chart') ?></span><span class="label">Laporan Keuangan</span></a>
      <div class="nav-group">Pengelolaan</div>
      <a href="kamar/tipe.php"><span class="ic"><?= icon('money') ?></span><span class="label">Tarif &amp; Tipe Kamar</span></a>
      <a href="pengaturan/konten.php"><span class="ic"><?= icon('globe') ?></span><span class="label">Konten Website</span></a>
      <a href="pengaturan/"><span class="ic"><?= icon('settings') ?></span><span class="label">Pengaturan Sistem</span></a><?php endif; ?>
    </nav>
    <div class="side-foot"><span class="dot"></span><span class="label">DB: db_new_kencana_hotel</span></div>
  </aside>

  <div class="main">
    <header class="top glass">
      <button class="ibtn menu-btn" id="menuBtn" type="button" aria-label="Menu" aria-expanded="false"><?= icon('menu') ?></button>
      <label class="search"><?= icon('search','icon sm') ?><input placeholder="Cari pesanan, tamu, kamar…" aria-label="Cari"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema" aria-label="Ganti tema"></button>
      <a class="prof" href="profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="logout.php" title="Keluar" aria-label="Keluar"><?= icon('logout') ?></a>
    </header>

    <section class="page">
      <div class="ph hero">
        <div>
          <h1><span id="greetText" data-name="<?= e(explode(' ', trim($adm['nama']))[0]) ?>"><?= e($greet) ?></span></h1>
          <p><?= $super ? 'Akses penuh: tarif, laporan keuangan, dan persetujuan refund.' : 'Fokus operasional harian resepsionis.' ?></p>
        </div>
        <div class="ph-act">
          <a class="btn ghost" href="pemesanan/">Lihat Pemesanan</a>
          <a class="btn" href="pemesanan/?ots=1"><?= icon('booking','icon sm') ?> Pemesanan On The Spot</a>
        </div>
      </div>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Check-in hari ini <span><?= icon('in','icon sm') ?></span></div><div class="val"><?= $ciTotal ?> <small>tamu</small></div><div class="note"><?= (int)($ciStat['selesai']??0) ?> selesai · <?= (int)($ciStat['menunggu']??0) ?> menunggu</div></div>
        <div class="card glass stat"><div class="lbl">Check-out hari ini <span><?= icon('out','icon sm') ?></span></div><div class="val"><?= $coTotal ?> <small>kamar</small></div><div class="note"><?= e(dmy($today)) ?></div></div>
        <div class="card glass stat"><div class="lbl">Okupansi kamar <span><?= icon('bed','icon sm') ?></span></div><div class="val"><?= $occPct ?>% <small><?= $occRooms ?> / <?= $totRooms ?></small></div><div class="note"><?= $avRooms ?> tersedia · <?= $mntRooms ?> maintenance</div><div class="bar"><i style="width:<?= $occPct ?>%"></i></div></div>
        <div class="card glass stat<?= $super?'':' lock' ?>">
          <?php if($super): ?>
            <div class="lbl">Pendapatan hari ini <span><?= icon('money','icon sm') ?></span></div>
            <div class="val" style="font-size:24px"><?= e(rp($revToday)) ?></div>
            <div class="note"><?php if($revDelta!==null): ?><span class="<?= $revDelta>=0?'up':'down' ?>"><?= $revDelta>=0?'▲':'▼' ?> <?= e(abs($revDelta)) ?>%</span> dari kemarin<?php else: ?>Pembayaran berhasil<?php endif; ?></div>
          <?php else: ?>
            <div class="lbl">Pendapatan <span><?= icon('shield','icon sm') ?></span></div>
            <div class="val" style="font-size:18px;margin:14px 0 8px">Khusus Super Admin</div>
            <div class="note">Akses laporan dibatasi.</div>
          <?php endif; ?>
        </div>
      </div>

      <div class="sec-t"><h2>Tipe Kamar</h2><a class="btn ghost sm" href="kamar/">Kelola →</a></div>
      <div class="types">
        <?php if(!$kategori): ?><div class="card glass empty">Belum ada data tipe kamar.</div><?php endif; ?>
        <?php foreach($kategori as $k): $beds = implode(' / ', array_keys($k['beds'])); $foto = kategori_foto_url($k['id_kategori'] ?? ''); ?>
        <article class="tc glass">
          <div class="tc-img">
            <?php if($foto): ?>
              <img class="tc-photo" src="<?= e($foto) ?>" alt="<?= e($k['nama']) ?>" loading="lazy">
            <?php else: ?>
              <?= icon('bed','icon lg') ?>
            <?php endif; ?>
            <span class="tc-tag"><?= (int)$k['total'] ?> kamar</span>
          </div>
          <div class="tc-b">
            <h3><?= e($k['nama']) ?></h3>
            <p><?= e($beds ?: '—') ?></p>
            <div class="tc-f">
              <span class="pill <?= $k['available']>0?'p-ok':'p-warn' ?>"><?= (int)$k['available'] ?> tersedia</span>
              <b><?php if($super): ?><?= e(rp($k['harga_min'])) ?><small class="muted" style="font-weight:400">/malam</small><?php else: ?><span class="muted">Tarif terbatas</span><?php endif; ?></b>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>

      <div class="quick">
        <a class="glass" href="pemesanan/?ots=1"><span class="em"><?= icon('booking','icon lg') ?></span><div><b>Pesanan On The Spot</b><span>Walk-in di resepsionis</span></div></a>
        <a class="glass" href="pemesanan/checkin.php"><span class="em"><?= icon('key','icon lg') ?></span><div><b>Check-in Tamu</b><span>Validasi & serah kunci</span></div></a>
        <a class="glass" href="pembayaran/"><span class="em"><?= icon('card','icon lg') ?></span><div><b>Verifikasi Bayar</b><span>Bukti transfer / QRIS</span></div></a>
        <a class="glass" href="kamar/"><span class="em"><?= icon('spark','icon lg') ?></span><div><b>Status Kamar</b><span>Available / Occupied / Maintenance</span></div></a>
      </div>

      <div class="grid2">
        <div class="card glass">
          <div class="card-h"><div><h2>Pemesanan Terbaru</h2><div class="sub">Data pemesanan & tamu</div></div><a class="btn ghost sm" href="pemesanan/">Semua →</a></div>
          <div class="tw"><table><thead><tr><th>Kode</th><th>Tamu</th><th>Kamar</th><th>Menginap</th><th>Status</th></tr></thead><tbody>
            <?php if(!$bookings): ?><tr><td colspan="5" class="empty">Belum ada pemesanan.</td></tr><?php endif; foreach(array_slice($bookings,0,6) as $b): ?>
            <tr><td><b><?= e($b['id_pemesanan']) ?></b></td><td><?= e($b['tamu']) ?><small><?= e($b['sumber']) ?></small></td><td><?= $b['kamar'] ? '#'.e($b['kamar']) : '<span class="muted">-</span>' ?></td><td><?= e(dm($b['tgl_checkin'])) ?> → <?= e(dm($b['tgl_checkout'])) ?></td><td><span class="pill <?= stClass($b['status_pesanan']) ?>"><?= e($b['status_pesanan']) ?></span></td></tr>
            <?php endforeach; ?>
          </tbody></table></div>
        </div>
        <div class="card glass">
          <div class="card-h"><div><h2>Perlu Tindakan</h2><div class="sub">Ringkasan dari database</div></div></div>
          <ul class="tasks">
            <li><span class="em"><?= icon('card') ?></span><div class="txt"><b>Verifikasi pembayaran</b><span><?= $payPending ?> Pending</span></div><a class="btn ghost sm" href="pembayaran/">Buka</a></li>
            <li><span class="em"><?= icon('key') ?></span><div class="txt"><b>Check-in tertunda</b><span><?= $ciPending ?> tamu hari ini</span></div><a class="btn ghost sm" href="pemesanan/checkin.php">Proses</a></li>
            <li><span class="em"><?= icon('spark') ?></span><div class="txt"><b>Kamar maintenance</b><span><?= $mntRooms ?> kamar</span></div><a class="btn ghost sm" href="kamar/">Cek</a></li>
            <li><span class="em"><?= icon('refund') ?></span><div class="txt"><b><?= $super?'Setujui refund':'Pengajuan refund' ?></b><span><?= $refundReq ?> Requested</span></div><a class="btn ghost sm" href="pembatalan/"><?= $super?'Tinjau':'Lihat' ?></a></li>
          </ul>
        </div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Status Kamar</h2><div class="sub"><?= $totRooms ?> kamar terdaftar</div></div>
          <div class="legend"><span><i style="background:var(--ok)"></i>Available</span><span><i style="background:var(--info)"></i>Occupied</span><span><i style="background:var(--warn)"></i>Maintenance</span></div></div>
        <?php $floors=[]; foreach($rooms as $r){ $floors[(int)$r['lantai']][]=$r; } ksort($floors); if(!$floors): ?><div class="empty">Belum ada data kamar.</div><?php endif; foreach($floors as $fl=>$rs): ?>
        <div class="floor">Lantai <?= $fl ?></div>
        <div class="rooms"><?php foreach($rs as $r): $label=str_replace(' Room','',$r['nama_kategori']); ?><div class="rm <?= e($r['status_kamar']) ?>"><b><?= e($r['nomor_kamar']) ?></b><small><?= e($label) ?></small></div><?php endforeach; ?></div>
        <?php endforeach; ?>
      </div>

      <div class="grid2 eq">
        <div class="card glass"><h2>Menunggu Check-in</h2><div class="sub"><?= e(dmy($today)) ?></div><ul class="tasks"><?php if(!$ciList): ?><li class="muted" style="padding:12px 0;list-style:none">Tidak ada.</li><?php endif; foreach($ciList as $c): ?><li><span class="em"><?= icon('bag') ?></span><div class="txt"><b><?= e($c['tamu']) ?></b><span>Kamar <?= $c['kamar']?'#'.e($c['kamar']):'-' ?> · <?= e($c['id_pemesanan']) ?></span></div><a class="btn sm" href="pemesanan/checkin.php">Check-in</a></li><?php endforeach; ?></ul></div>
        <div class="card glass"><h2>Menunggu Check-out</h2><div class="sub"><?= e(dmy($today)) ?></div><ul class="tasks"><?php if(!$coList): ?><li class="muted" style="padding:12px 0;list-style:none">Tidak ada.</li><?php endif; foreach($coList as $c): ?><li><span class="em"><?= icon('door') ?></span><div class="txt"><b><?= e($c['tamu']) ?></b><span>Kamar <?= $c['kamar']?'#'.e($c['kamar']):'-' ?> · <?= e($c['id_pemesanan']) ?></span></div><a class="btn ghost sm" href="pemesanan/checkin.php">Check-out</a></li><?php endforeach; ?></ul></div>
      </div>

      <div class="grid2 eq">
        <div class="card glass"><div class="card-h"><div><h2>Pembayaran Terbaru</h2><div class="sub">Transaksi pembayaran</div></div><a class="btn ghost sm" href="pembayaran/">Semua →</a></div>
          <div class="tw"><table><thead><tr><th>ID</th><th>Pesanan</th><th>Metode</th><th>Jumlah</th><th>Status</th></tr></thead><tbody>
            <?php if(!$payList): ?><tr><td colspan="5" class="empty">Belum ada.</td></tr><?php endif; foreach(array_slice($payList,0,6) as $p): ?>
            <tr><td><b><?= e($p['id_pembayaran']) ?></b></td><td><?= e($p['id_pemesanan']) ?><small><?= e($p['jenis_bayar']) ?></small></td><td><?= e($p['metode_bayar']) ?></td><td><?= e(rp($p['jumlah'])) ?></td><td><span class="pill <?= payClass($p['status_bayar']) ?>"><?= e($p['status_bayar']) ?></span></td></tr>
            <?php endforeach; ?>
          </tbody></table></div></div>
        <div class="card glass"><div class="card-h"><div><h2>Pembatalan &amp; Refund</h2><div class="sub">Pengajuan pembatalan</div></div><a class="btn ghost sm" href="pembatalan/">Semua →</a></div>
          <div class="tw"><table><thead><tr><th>Pesanan</th><th>Tamu</th><th>Refund</th><th>Status</th></tr></thead><tbody>
            <?php if(!$canList): ?><tr><td colspan="4" class="empty">Belum ada.</td></tr><?php endif; foreach(array_slice($canList,0,6) as $c): ?>
            <tr><td><b><?= e($c['id_pemesanan']) ?></b></td><td><?= e($c['tamu']) ?><small><?= e(mb_strimwidth((string)($c['alasan']??''),0,40,'…')) ?></small></td><td><?= $c['persen_refund']!==null?((int)$c['persen_refund'].'%'):'-' ?></td><td><span class="pill <?= canClass($c['status_pembatalan']) ?>"><?= e($c['status_pembatalan']) ?></span></td></tr>
            <?php endforeach; ?>
          </tbody></table></div></div>
      </div>
    </section>
  </div>
</div>
<script src="<?= asset('js/dashboard.js') ?>"></script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body>
</html>
