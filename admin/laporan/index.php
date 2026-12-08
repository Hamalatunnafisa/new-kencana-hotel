<?php
require_once __DIR__ . '/../../config/app.php';
super_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');
$now = date('H:i');

if (!function_exists('rp')) { function rp($n){ return 'Rp'.number_format((float)$n,0,',','.'); } }
if (!function_exists('initials')) { function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; } }
if (!function_exists('shortName')) { function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); } }
if (!function_exists('dmy')) { function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; } }
if (!function_exists('dtm')) { function dtm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y H:i',$t):'-'; } }
if (!function_exists('payClass')) { function payClass($st){ return ['Pending'=>'p-warn','Success'=>'p-ok','Failed'=>'p-bad','Expired'=>'p-mute'][$st] ?? 'p-mute'; } }
if (!function_exists('dendaClass')) { function dendaClass($st){ return ['Unpaid'=>'p-warn','Paid'=>'p-ok','Waived'=>'p-mute'][$st] ?? 'p-mute'; } }
if (!function_exists('canClass')) { function canClass($st){ return ['Requested'=>'p-warn','Approved'=>'p-ok','Rejected'=>'p-bad','Completed'=>'p-mute'][$st] ?? 'p-mute'; } }

$preset = $_GET['preset'] ?? 'bulan';
$dari = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';
if ($preset === 'hari') { $dari = $today; $sampai = $today; }
elseif ($preset === '7hari') { $dari = date('Y-m-d', strtotime('-6 days')); $sampai = $today; }
elseif ($preset === 'bulan') { $dari = date('Y-m-01'); $sampai = $today; }
if (!$dari || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$dari)) $dari = date('Y-m-01');
if (!$sampai || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$sampai)) $sampai = $today;
if ($dari > $sampai) { $tmp=$dari; $dari=$sampai; $sampai=$tmp; }
$dariDT = $dari.' 00:00:00';
$sampaiDT = $sampai.' 23:59:59';
$metode = $_GET['metode'] ?? 'all';
$metodeAllowed = ['all','Cash','Transfer','QRIS','E-Wallet'];
if (!in_array($metode,$metodeAllowed,true)) $metode='all';

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

// Revenue (Success payments in period)
$params = [$dariDT,$sampaiDT];
$wMet = '';
if ($metode !== 'all') { $wMet = ' AND metode_bayar=?'; $params[]=$metode; }
$rev = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) total, COUNT(*) cnt FROM tb_pembayaran WHERE status_bayar='Success' AND tgl_bayar BETWEEN ? AND ? $wMet");
$rev->execute($params); $revRow = $rev->fetch();
$gross = (int)($revRow['total'] ?? 0);
$cntTrx = (int)($revRow['cnt'] ?? 0);
$avgTrx = $cntTrx ? (int)round($gross/$cntTrx) : 0;

// Today
$revToday = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) total, COUNT(*) cnt FROM tb_pembayaran WHERE status_bayar='Success' AND DATE(tgl_bayar)=?");
$revToday->execute([$today]); $rt = $revToday->fetch();
$todaySum = (int)($rt['total']??0); $todayCnt = (int)($rt['cnt']??0);

// By method (period, ignore metode filter for breakdown to stay informative)
$byMet = $pdo->prepare("SELECT metode_bayar, COALESCE(SUM(jumlah),0) total, COUNT(*) cnt FROM tb_pembayaran WHERE status_bayar='Success' AND tgl_bayar BETWEEN ? AND ? GROUP BY metode_bayar ORDER BY total DESC");
$byMet->execute([$dariDT,$sampaiDT]);
$metRows = $byMet->fetchAll();
$metMap = [];
foreach($metRows as $m){ $metMap[$m['metode_bayar']] = $m; }
foreach(['Cash','Transfer','QRIS','E-Wallet'] as $mm){ if(!isset($metMap[$mm])) $metMap[$mm]=['metode_bayar'=>$mm,'total'=>0,'cnt'=>0]; }

// By jenis_bayar
$byJenis = $pdo->prepare("SELECT jenis_bayar, COALESCE(SUM(jumlah),0) total, COUNT(*) cnt FROM tb_pembayaran WHERE status_bayar='Success' AND tgl_bayar BETWEEN ? AND ? GROUP BY jenis_bayar ORDER BY total DESC");
$byJenis->execute([$dariDT,$sampaiDT]);
$jenisRows = $byJenis->fetchAll();

// Denda in period (by tgl_denda)
$denda = $pdo->prepare("SELECT status_denda, COALESCE(SUM(nominal_denda),0) total, COUNT(*) cnt FROM tb_denda WHERE tgl_denda BETWEEN ? AND ? GROUP BY status_denda");
$denda->execute([$dari,$sampai]);
$dendaMap = ['Unpaid'=>['total'=>0,'cnt'=>0],'Paid'=>['total'=>0,'cnt'=>0],'Waived'=>['total'=>0,'cnt'=>0]];
foreach($denda->fetchAll() as $d){ $dendaMap[$d['status_denda']] = ['total'=>(int)$d['total'],'cnt'=>(int)$d['cnt']]; }
$dendaNet = $dendaMap['Paid']['total'];

// Refunds in period (by tgl_proses date if exists else tgl_pengajuan)
$refund = $pdo->prepare("SELECT status_pembatalan, COALESCE(SUM(nominal_refund),0) total, COUNT(*) cnt FROM tb_pembatalan WHERE DATE(COALESCE(tgl_proses, tgl_pengajuan)) BETWEEN ? AND ? GROUP BY status_pembatalan");
$refund->execute([$dari,$sampai]);
$refundMap = ['Requested'=>['total'=>0,'cnt'=>0],'Approved'=>['total'=>0,'cnt'=>0],'Rejected'=>['total'=>0,'cnt'=>0],'Completed'=>['total'=>0,'cnt'=>0]];
foreach($refund->fetchAll() as $r){ $refundMap[$r['status_pembatalan']] = ['total'=>(int)$r['total'],'cnt'=>(int)$r['cnt']]; }
$refundOut = $refundMap['Completed']['total'] + $refundMap['Approved']['total'];

// Pending payments amount (all time, actionable)
$pendingAmt = $pdo->query("SELECT COALESCE(SUM(jumlah),0) t FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['t'] ?? 0;

// Jurnal transaksi (payments in period)
$jParams = [$dariDT,$sampaiDT];
$jW = '';
if ($metode !== 'all') { $jW = ' AND pb.metode_bayar=?'; $jParams[]=$metode; }
$jurnal = $pdo->prepare("SELECT pb.id_pembayaran, pb.id_pemesanan, pb.metode_bayar, pb.jenis_bayar, pb.jumlah, pb.status_bayar, pb.tgl_bayar, pb.batas_bayar,
  t.nama AS tamu,
  (SELECT k.nomor_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=pb.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nomor_kamar,
  (SELECT kk.nama_kategori FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori WHERE d.id_pemesanan=pb.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS kategori
  FROM tb_pembayaran pb
  JOIN tb_pemesanan p ON p.id_pemesanan=pb.id_pemesanan
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  WHERE COALESCE(pb.tgl_bayar, pb.batas_bayar) BETWEEN ? AND ? $jW
  ORDER BY COALESCE(pb.tgl_bayar, pb.batas_bayar) DESC, pb.id_pembayaran DESC
  LIMIT 200");
$jurnal->execute($jParams);
$jRows = $jurnal->fetchAll();

// Denda & pembatalan detail (period) for transparency
$dendaList = $pdo->prepare("SELECT d.*, p.id_pemesanan, t.nama AS tamu FROM tb_denda d JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan JOIN tb_tamu t ON t.id_tamu=p.id_tamu WHERE d.tgl_denda BETWEEN ? AND ? ORDER BY d.tgl_denda DESC, d.id_denda DESC LIMIT 50");
$dendaList->execute([$dari,$sampai]); $dendaRows = $dendaList->fetchAll();
$canList = $pdo->prepare("SELECT b.*, t.nama AS tamu FROM tb_pembatalan b JOIN tb_pemesanan p ON p.id_pemesanan=b.id_pemesanan JOIN tb_tamu t ON t.id_tamu=p.id_tamu WHERE DATE(COALESCE(b.tgl_proses,b.tgl_pengajuan)) BETWEEN ? AND ? ORDER BY COALESCE(b.tgl_proses,b.tgl_pengajuan) DESC LIMIT 50");
$canList->execute([$dari,$sampai]); $canRows = $canList->fetchAll();

$ini = initials($adm['nama']); $nmShort = shortName($adm['nama']);
$roleLabel = $adm['peran']; $roleKey = $super ? 'super' : 'staff';

function icon($name, $class='icon') {
  $p = [
    'home'=>'<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20h14V9.5"/><path d="M10 20v-5h4v5"/>',
    'booking'=>'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M9 17h4"/>',
    'key'=>'<circle cx="8" cy="15" r="4"/><path d="m10.8 12.2 9.2-9.2M16 7l3 3"/>',
    'bed'=>'<path d="M3 7v11"/><path d="M3 14h18v4"/><path d="M21 11v7"/><path d="M7 11a2 2 0 1 0 0 .01"/><path d="M7 14v-3h9a5 5 0 0 1 5 5"/>',
    'card'=>'<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
    'alert'=>'<path d="M12 3 2 20h20z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    'refund'=>'<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
    'chart'=>'<path d="M4 20V4"/><path d="M4 20h16"/><path d="M8 16v-5"/><path d="M12 16V8"/><path d="M16 16v-3"/>',
    'money'=>'<circle cx="12" cy="12" r="9"/><path d="M15 9.5c-.5-1-1.6-1.5-3-1.5-1.7 0-3 1-3 2.25S10.3 12 12 12s3 .75 3 2.25S13.7 16.5 12 16.5c-1.4 0-2.5-.5-3-1.5"/><path d="M12 6v2m0 8v2"/>',
    'globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18"/><path d="M12 3a14 14 0 0 0 0 18"/>',
    'settings'=>'<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1 1 0 0 0 .2 1.1l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1 1 0 0 0-1.1-.2 1 1 0 0 0-.6.9V20a2 2 0 0 1-4 0v-.1a1 1 0 0 0-.7-.9 1 1 0 0 0-1.1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1 1 0 0 0 .2-1.1 1 1 0 0 0-.9-.6H4a2 2 0 0 1 0-4h.1a1 1 0 0 0 .9-.7 1 1 0 0 0-.2-1.1l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1 1 0 0 0 1.1.2h.1a1 1 0 0 0 .6-.9V4a2 2 0 0 1 4 0v.1a1 1 0 0 0 .6.9 1 1 0 0 0 1.1-.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1 1 0 0 0-.2 1.1v.1a1 1 0 0 0 .9.6H20a2 2 0 0 1 0 4h-.1a1 1 0 0 0-.9.6z"/>',
    'search'=>'<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
    'logout'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
    'crown'=>'<path d="M3 7l4 4 5-7 5 7 4-4v11H3z"/><path d="M3 18h18"/>',
    'shield'=>'<path d="M12 3 4 6v6c0 5 3.5 8.5 8 10 4.5-1.5 8-5 8-10V6z"/>',
    'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
    'filter'=>'<path d="M3 5h18l-7 8v5l-4 2v-7z"/>',
    'print'=>'<path d="M6 9V3h12v6"/><rect x="4" y="13" width="16" height="8" rx="2"/><path d="M6 17h12"/><path d="M8 13v8M16 13v8"/>',
    'cal'=>'<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Laporan Keuangan · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.fbar{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.fbar .fg{display:flex;flex-direction:column;gap:4px}
.fbar label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.fbar input,.fbar select{padding:8px 10px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit;font-size:13px}
.chips{display:flex;flex-wrap:wrap;gap:6px}
.chip{display:inline-flex;align-items:center;padding:7px 12px;border-radius:999px;border:1px solid var(--glass-border);background:var(--glass);font-size:12px;font-weight:600;color:var(--muted);text-decoration:none}
.chip.on{background:var(--accent);color:var(--accent-ink);border-color:var(--accent)}
.split{display:grid;grid-template-columns:1.2fr .8fr;gap:14px}
.mini{font-size:12px;color:var(--muted)}
.kv{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--line);font-size:13px}
.kv:last-child{border-bottom:0}
.barlist .row{margin:10px 0}
.barlist .top{display:flex;justify-content:space-between;gap:8px;font-size:13px;margin-bottom:4px}
.barlist .track{height:8px;border-radius:999px;background:var(--glass2);overflow:hidden}
.barlist .fill{height:100%;border-radius:999px;background:var(--accent)}
@media(max-width:1000px){.split{grid-template-columns:1fr}}
@media(max-width:640px){.fbar{flex-direction:column;align-items:stretch}.fbar .fg{width:100%}}
@media print{.side,.top,.ph-act,.fbar .btn,.no-print{display:none!important}.app{display:block}.main{margin:0}.page{padding:0}.card,.glass{box-shadow:none}}
</style>
</head>
<body>
<?php include __DIR__ . '/../../includes/page-loader.php'; ?>
<div class="overlay" id="overlay"></div>
<div class="app">
  <aside class="side glass" id="sidebar">
    <div class="logo"><img class="logo-img" src="<?= asset('img/logo-hotel.png') ?>" alt="New Kencana"><div class="logo-txt"><b>NEW KENCANA</b><small>HOTEL · ADMIN</small></div></div>
    <nav class="nav">
      <div class="nav-group">Operasional</div>
      <a href="../"><span class="ic"><?= icon('home') ?></span><span class="label">Dashboard</span></a>
      <a href="../pemesanan/"><span class="ic"><?= icon('booking') ?></span><span class="label">Pemesanan</span></a>
      <a href="../pemesanan/checkin.php"><span class="ic"><?= icon('key') ?></span><span class="label">Check-in / Check-out</span></a>
      <a href="../kamar/"><span class="ic"><?= icon('bed') ?></span><span class="label">Status Kamar</span></a>
      <div class="nav-group">Keuangan</div>
      <a href="../pembayaran/"><span class="ic"><?= icon('card') ?></span><span class="label">Pembayaran</span><?php if($payPending>0): ?><span class="tag"><?= $payPending ?></span><?php endif; ?></a>
      <a href="../denda/"><span class="ic"><?= icon('alert') ?></span><span class="label">Denda</span></a>
      <a href="../pembatalan/"><span class="ic"><?= icon('refund') ?></span><span class="label">Pembatalan &amp; Refund</span><?php if($refundReq>0): ?><span class="tag"><?= $refundReq ?></span><?php endif; ?></a>
      <a class="on" href="./"><span class="ic"><?= icon('chart') ?></span><span class="label">Laporan Keuangan</span></a>
      <div class="nav-group">Pengelolaan</div>
      <a href="../kamar/tipe.php"><span class="ic"><?= icon('money') ?></span><span class="label">Tarif &amp; Tipe Kamar</span></a>
      <a href="../pengaturan/konten.php"><span class="ic"><?= icon('globe') ?></span><span class="label">Konten Website</span></a>
      <a href="../pengaturan/"><span class="ic"><?= icon('settings') ?></span><span class="label">Pengaturan Sistem</span></a>
    </nav>
    <div class="side-foot"><span class="dot"></span><span class="label"><?= e(dmy($today)) ?> · <?= e($now) ?> WIB</span></div>
  </aside>

  <div class="main">
    <header class="top glass">
      <button class="ibtn menu-btn" id="menuBtn" type="button" aria-label="Menu" aria-expanded="false"><?= icon('menu') ?></button>
      <label class="search"><?= icon('search','icon sm') ?><input placeholder="Cari…" aria-label="Cari" onfocus="location.hash='#jurnal'"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon('crown','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
</header>

    <section class="page">
      <div class="ph hero">
        <div><h1>Laporan Keuangan</h1><p>Ringkasan pendapatan, denda, dan pembatalan/refund. Periode: <b><?= e(dmy($dari)) ?></b> – <b><?= e(dmy($sampai)) ?></b>. Akses Super Admin.</p></div>
        <div class="ph-act"><a class="btn ghost" href="cetak.php?<?= e(http_build_query(['preset'=>$preset,'dari'=>$dari,'sampai'=>$sampai,'metode'=>$metode])) ?>" target="_blank"><?= icon('print','icon sm') ?> Cetak / PDF</a><a class="btn" href="../">Dashboard</a></div>
      </div>

      <div class="card glass">
        <form method="get" class="fbar">
          <div class="fg" style="min-width:260px">
            <label>Preset periode</label>
            <div class="chips">
              <?php foreach(['hari'=>'Hari ini','7hari'=>'7 hari','bulan'=>'Bulan ini','custom'=>'Custom'] as $k=>$v): ?>
                <a class="chip <?= $preset===$k?'on':'' ?>" href="?preset=<?= $k ?><?= $k==='custom'?'&dari='.urlencode($dari).'&sampai='.urlencode($sampai):'' ?>&metode=<?= urlencode($metode) ?>"><?= $v ?></a>
              <?php endforeach; ?>
            </div>
          </div>
          <input type="hidden" name="preset" value="custom">
          <div class="fg"><label>Dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
          <div class="fg"><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
          <div class="fg"><label>Metode bayar</label><select name="metode">
            <?php foreach($metodeAllowed as $m): ?><option value="<?= e($m) ?>" <?= $metode===$m?'selected':'' ?>><?= $m==='all'?'Semua metode':$m ?></option><?php endforeach; ?>
          </select></div>
          <div class="fg"><label>&nbsp;</label><button class="btn" type="submit"><?= icon('filter','icon sm') ?> Terapkan</button></div>
        </form>
        <div class="mini" style="margin-top:10px">Catatan: pendapatan dihitung dari pembayaran berstatus <b>Success</b> berdasarkan waktu bayar. Jurnal menampilkan pembayaran dalam rentang waktu periode terpilih. Fitur pajak/eskro, audit laci kas, dan tutup buku tidak tersimpan di database.</div>
      </div>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Pendapatan periode <span><?= icon('money','icon sm') ?></span></div><div class="val" style="font-size:22px"><?= e(rp($gross)) ?></div><div class="note"><?= $cntTrx ?> transaksi Success · rata-rata <?= e(rp($avgTrx)) ?></div></div>
        <div class="card glass stat"><div class="lbl">Pendapatan hari ini <span><?= icon('card','icon sm') ?></span></div><div class="val" style="font-size:22px;color:var(--ok)"><?= e(rp($todaySum)) ?></div><div class="note"><?= $todayCnt ?> transaksi · <?= e(dmy($today)) ?></div></div>
        <div class="card glass stat"><div class="lbl">Denda & Refund (periode) <span><?= icon('alert','icon sm') ?></span></div><div class="val" style="font-size:18px"><span style="color:var(--ok)">+<?= e(rp($dendaMap['Paid']['total'])) ?></span> <small>denda paid</small></div><div class="note">Refund diproses: <?= e(rp($refundOut)) ?> · Denda unpaid: <?= e(rp($dendaMap['Unpaid']['total'])) ?></div></div>
        <div class="card glass stat"><div class="lbl">Menunggu verifikasi <span><?= icon('refund','icon sm') ?></span></div><div class="val" style="font-size:22px;color:var(--warn)"><?= e(rp($pendingAmt)) ?></div><div class="note"><?= $payPending ?> pembayaran Pending (seluruh data)</div></div>
      </div>

      <div class="split">
        <div class="card glass">
          <div class="card-h"><div><h2>Komposisi metode bayar</h2><div class="sub">Pembayaran Success · periode terpilih</div></div></div>
          <div class="barlist">
            <?php $maxM = 0; foreach($metMap as $m) $maxM=max($maxM,(int)$m['total']); foreach(['Cash','Transfer','QRIS','E-Wallet'] as $mm): $m=$metMap[$mm]; $pct=$maxM?round($m['total']/$maxM*100):0; ?>
              <div class="row"><div class="top"><span><b><?= e($mm) ?></b> <span class="muted">(<?= (int)$m['cnt'] ?> trx)</span></span><span><b><?= e(rp($m['total'])) ?></b> <?= $gross?'<span class="muted">· '.round($m['total']/$gross*100,1).'%</span>':'' ?></span></div><div class="track"><div class="fill" style="width:<?= $pct ?>%"></div></div></div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="card glass">
          <div class="card-h"><div><h2>Ringkasan & penyesuaian</h2><div class="sub">Agregat periode</div></div></div>
          <div class="kv"><span>Jenis bayar (Success)</span><span><?php if(!$jenisRows): ?><span class="muted">-</span><?php else: foreach($jenisRows as $j){ echo '<div style="text-align:right"><b>'.e($j['jenis_bayar']).'</b> '.e(rp($j['total'])).' <span class="muted">('.(int)$j['cnt'].')</span></div>'; } endif; ?></span></div>
          <div class="kv"><span>Denda (Paid / Unpaid / Waived)</span><span style="text-align:right"><?= e(rp($dendaMap['Paid']['total'])) ?> / <?= e(rp($dendaMap['Unpaid']['total'])) ?> / <?= e(rp($dendaMap['Waived']['total'])) ?><div class="muted"><?= (int)$dendaMap['Paid']['cnt'] ?> / <?= (int)$dendaMap['Unpaid']['cnt'] ?> / <?= (int)$dendaMap['Waived']['cnt'] ?> data</div></span></div>
          <div class="kv"><span>Refund pembatalan (Approved+Completed / Requested)</span><span style="text-align:right"><?= e(rp($refundOut)) ?> / <?= e(rp($refundMap['Requested']['total'])) ?><div class="muted"><?= (int)($refundMap['Approved']['cnt']+$refundMap['Completed']['cnt']) ?> / <?= (int)$refundMap['Requested']['cnt'] ?> pengajuan</div></span></div>
          <div class="kv"><span>Penyesuaian bersih (denda paid - refund diproses)</span><span><b style="color:<?= ($dendaNet-$refundOut)>=0?'var(--ok)':'var(--bad)' ?>"><?= e(rp($dendaNet-$refundOut)) ?></b></span></div>
        </div>
      </div>

      <div class="card glass" id="jurnal">
        <div class="card-h"><div><h2>Jurnal transaksi pembayaran</h2><div class="sub"><?= count($jRows) ?> baris (maks 200) · periode terpilih</div></div></div>
        <div class="tw"><table><thead><tr><th>Waktu</th><th>ID Bayar</th><th>Pesanan / Tamu</th><th>Kamar</th><th>Metode / Jenis</th><th>Jumlah</th><th>Status</th></tr></thead><tbody>
          <?php if(!$jRows): ?><tr><td colspan="7" class="empty">Tidak ada transaksi pada periode ini.</td></tr><?php endif; foreach($jRows as $j): ?>
          <tr>
            <td><?= e(dtm($j['tgl_bayar'] ?: $j['batas_bayar'])) ?><small><?= $j['tgl_bayar']?'tgl_bayar':'batas_bayar' ?></small></td>
            <td><b><?= e($j['id_pembayaran']) ?></b></td>
            <td><?= e($j['id_pemesanan']) ?><small><?= e($j['tamu']) ?></small></td>
            <td><?= $j['nomor_kamar'] ? '#'.e($j['nomor_kamar']) : '<span class="muted">-</span>' ?><small><?= e($j['kategori'] ?: '') ?></small></td>
            <td><?= e($j['metode_bayar']) ?><small><?= e($j['jenis_bayar']) ?></small></td>
            <td><?= e(rp($j['jumlah'])) ?></td>
            <td><span class="pill <?= payClass($j['status_bayar']) ?>"><?= e($j['status_bayar']) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody></table></div>
      </div>

      <div class="grid2 eq">
        <div class="card glass"><div class="card-h"><div><h2>Denda (periode)</h2><div class="sub">Rincian denda pada periode terpilih</div></div><a class="btn ghost sm no-print" href="../denda/">Kelola →</a></div>
          <div class="tw"><table><thead><tr><th>ID</th><th>Pesanan</th><th>Jenis</th><th>Nominal</th><th>Status</th></tr></thead><tbody>
            <?php if(!$dendaRows): ?><tr><td colspan="5" class="empty">Tidak ada denda.</td></tr><?php endif; foreach($dendaRows as $d): ?>
            <tr><td><b><?= e($d['id_denda']) ?></b><small><?= e(dmy($d['tgl_denda'])) ?></small></td><td><?= e($d['id_pemesanan']) ?><small><?= e($d['tamu']) ?></small></td><td><?= e($d['jenis_denda']) ?></td><td><?= e(rp($d['nominal_denda'])) ?></td><td><span class="pill <?= dendaClass($d['status_denda']) ?>"><?= e($d['status_denda']) ?></span></td></tr>
            <?php endforeach; ?>
          </tbody></table></div></div>
        <div class="card glass"><div class="card-h"><div><h2>Pembatalan & Refund (periode)</h2><div class="sub">Rincian pembatalan & refund pada periode terpilih</div></div><a class="btn ghost sm no-print" href="../pembatalan/">Kelola →</a></div>
          <div class="tw"><table><thead><tr><th>ID</th><th>Pesanan</th><th>Refund</th><th>Status</th></tr></thead><tbody>
            <?php if(!$canRows): ?><tr><td colspan="4" class="empty">Tidak ada pembatalan.</td></tr><?php endif; foreach($canRows as $c): ?>
            <tr><td><b><?= e($c['id_pembatalan']) ?></b><small><?= e(dmy($c['tgl_pengajuan'])) ?></small></td><td><?= e($c['id_pemesanan']) ?><small><?= e($c['tamu']) ?></small></td><td><?= $c['nominal_refund']!==null?e(rp($c['nominal_refund'])):'-' ?><small><?= $c['persen_refund']!==null?((int)$c['persen_refund'].'%'):'-' ?></small></td><td><span class="pill <?= canClass($c['status_pembatalan']) ?>"><?= e($c['status_pembatalan']) ?></span></td></tr>
            <?php endforeach; ?>
          </tbody></table></div></div>
      </div>

    </section>
  </div>
</div>
<script src="<?= asset('js/dashboard.js') ?>"></script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../../includes/lenis.php'; ?>
</body>
</html>
