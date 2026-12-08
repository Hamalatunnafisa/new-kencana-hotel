<?php
require_once __DIR__ . '/../../config/app.php';
super_required();
$adm = admin_user();
$today = date('Y-m-d');

function rp($n){ return 'Rp'.number_format((float)$n,0,',','.'); }
function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; }
function dtm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d/m/Y H:i',$t):'-'; }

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

$params = [$dariDT,$sampaiDT];
$wMet = '';
if ($metode !== 'all') { $wMet = ' AND metode_bayar=?'; $params[]=$metode; }
$rev = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) total, COUNT(*) cnt FROM tb_pembayaran WHERE status_bayar='Success' AND tgl_bayar BETWEEN ? AND ? $wMet");
$rev->execute($params); $revRow = $rev->fetch();
$gross = (int)($revRow['total'] ?? 0);
$cntTrx = (int)($revRow['cnt'] ?? 0);
$avgTrx = $cntTrx ? (int)round($gross/$cntTrx) : 0;

$todayQ = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) total, COUNT(*) cnt FROM tb_pembayaran WHERE status_bayar='Success' AND DATE(tgl_bayar)=?");
$todayQ->execute([$today]); $rt = $todayQ->fetch();
$todaySum = (int)($rt['total']??0); $todayCnt = (int)($rt['cnt']??0);

$byMet = $pdo->prepare("SELECT metode_bayar, COALESCE(SUM(jumlah),0) total, COUNT(*) cnt FROM tb_pembayaran WHERE status_bayar='Success' AND tgl_bayar BETWEEN ? AND ? GROUP BY metode_bayar ORDER BY total DESC");
$byMet->execute([$dariDT,$sampaiDT]);
$metMap = [];
foreach($byMet->fetchAll() as $m){ $metMap[$m['metode_bayar']] = $m; }
foreach(['Cash','Transfer','QRIS','E-Wallet'] as $mm){ if(!isset($metMap[$mm])) $metMap[$mm]=['metode_bayar'=>$mm,'total'=>0,'cnt'=>0]; }

$byJenis = $pdo->prepare("SELECT jenis_bayar, COALESCE(SUM(jumlah),0) total, COUNT(*) cnt FROM tb_pembayaran WHERE status_bayar='Success' AND tgl_bayar BETWEEN ? AND ? GROUP BY jenis_bayar ORDER BY total DESC");
$byJenis->execute([$dariDT,$sampaiDT]);
$jenisRows = $byJenis->fetchAll();

$denda = $pdo->prepare("SELECT status_denda, COALESCE(SUM(nominal_denda),0) total, COUNT(*) cnt FROM tb_denda WHERE tgl_denda BETWEEN ? AND ? GROUP BY status_denda");
$denda->execute([$dari,$sampai]);
$dendaMap = ['Unpaid'=>['total'=>0,'cnt'=>0],'Paid'=>['total'=>0,'cnt'=>0],'Waived'=>['total'=>0,'cnt'=>0]];
foreach($denda->fetchAll() as $d){ $dendaMap[$d['status_denda']] = ['total'=>(int)$d['total'],'cnt'=>(int)$d['cnt']]; }

$refund = $pdo->prepare("SELECT status_pembatalan, COALESCE(SUM(nominal_refund),0) total, COUNT(*) cnt FROM tb_pembatalan WHERE DATE(COALESCE(tgl_proses, tgl_pengajuan)) BETWEEN ? AND ? GROUP BY status_pembatalan");
$refund->execute([$dari,$sampai]);
$refundMap = ['Requested'=>['total'=>0,'cnt'=>0],'Approved'=>['total'=>0,'cnt'=>0],'Rejected'=>['total'=>0,'cnt'=>0],'Completed'=>['total'=>0,'cnt'=>0]];
foreach($refund->fetchAll() as $r){ $refundMap[$r['status_pembatalan']] = ['total'=>(int)$r['total'],'cnt'=>(int)$r['cnt']]; }
$refundOut = $refundMap['Completed']['total'] + $refundMap['Approved']['total'];
$netAdj = $dendaMap['Paid']['total'] - $refundOut;

$jParams = [$dariDT,$sampaiDT];
$jW = '';
if ($metode !== 'all') { $jW = ' AND pb.metode_bayar=?'; $jParams[]=$metode; }
$jurnal = $pdo->prepare("SELECT pb.id_pembayaran, pb.id_pemesanan, pb.metode_bayar, pb.jenis_bayar, pb.jumlah, pb.status_bayar, pb.tgl_bayar, pb.batas_bayar,
  t.nama AS tamu,
  (SELECT k.nomor_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=pb.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nomor_kamar
  FROM tb_pembayaran pb
  JOIN tb_pemesanan p ON p.id_pemesanan=pb.id_pemesanan
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  WHERE COALESCE(pb.tgl_bayar, pb.batas_bayar) BETWEEN ? AND ? $jW
  ORDER BY COALESCE(pb.tgl_bayar, pb.batas_bayar) DESC, pb.id_pembayaran DESC
  LIMIT 300");
$jurnal->execute($jParams);
$jRows = $jurnal->fetchAll();

$dendaList = $pdo->prepare("SELECT d.*, t.nama AS tamu FROM tb_denda d JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan JOIN tb_tamu t ON t.id_tamu=p.id_tamu WHERE d.tgl_denda BETWEEN ? AND ? ORDER BY d.tgl_denda DESC, d.id_denda DESC LIMIT 100");
$dendaList->execute([$dari,$sampai]); $dendaRows = $dendaList->fetchAll();
$canList = $pdo->prepare("SELECT b.*, t.nama AS tamu FROM tb_pembatalan b JOIN tb_pemesanan p ON p.id_pemesanan=b.id_pemesanan JOIN tb_tamu t ON t.id_tamu=p.id_tamu WHERE DATE(COALESCE(b.tgl_proses,b.tgl_pengajuan)) BETWEEN ? AND ? ORDER BY COALESCE(b.tgl_proses,b.tgl_pengajuan) DESC LIMIT 100");
$canList->execute([$dari,$sampai]); $canRows = $canList->fetchAll();

$printedAt = date('d/m/Y H:i');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Keuangan (Cetak) · <?= e(APP_NAME) ?></title>
<style>
:root{--text:#111827;--muted:#6b7280;--line:#e5e7eb;--head:#f9fafb;--accent:#2563eb}
*{box-sizing:border-box} body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:var(--text);background:#fff;font-size:12px;line-height:1.45}
.wrap{max-width:1100px;margin:0 auto;padding:24px}
.toolbar{position:sticky;top:0;background:#fff;border-bottom:1px solid var(--line);padding:12px 24px;display:flex;gap:10px;align-items:center;justify-content:space-between}
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 14px;border-radius:8px;border:1px solid var(--line);background:#fff;color:var(--text);text-decoration:none;font-weight:600;cursor:pointer}
.btn.primary{background:var(--accent);color:#fff;border-color:var(--accent)}
h1{margin:0;font-size:22px} h2{margin:0 0 8px;font-size:15px} .sub{color:var(--muted);margin:4px 0 0}
.header{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:16px;padding-bottom:12px;border-bottom:2px solid #111827}
.meta{font-size:12px;color:var(--muted)} .badge{display:inline-block;padding:2px 8px;border:1px solid var(--line);border-radius:999px;font-size:11px;color:var(--muted)}
.grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:14px 0}
.card{border:1px solid var(--line);border-radius:10px;padding:12px}
.card .lbl{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.card .val{font-size:18px;font-weight:700;margin-top:4px}
.card .note{font-size:11px;color:var(--muted);margin-top:4px}
.cols{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:14px 0}
table{width:100%;border-collapse:collapse;font-size:11.5px}
th,td{padding:8px 8px;border-bottom:1px solid var(--line);text-align:left;vertical-align:top}
th{background:var(--head);font-size:10.5px;text-transform:uppercase;letter-spacing:.03em;color:#374151}
.r{text-align:right} .muted{color:var(--muted)} .section{margin-top:18px}
.kv{display:flex;justify-content:space-between;gap:10px;padding:6px 0;border-bottom:1px solid var(--line)} .kv:last-child{border:0}
.footer{margin-top:20px;padding-top:10px;border-top:1px solid var(--line);display:flex;justify-content:space-between;color:var(--muted);font-size:11px}
@media(max-width:900px){.grid{grid-template-columns:repeat(2,1fr)}.cols{grid-template-columns:1fr}}
@media print{.toolbar{display:none}.wrap{padding:0;max-width:none} body{font-size:11px} .card,.section{break-inside:avoid} @page{margin:14mm}}
</style>
</head>
<body>
<?php include __DIR__ . '/../../includes/page-loader.php'; ?>
<div class="toolbar">
  <div><strong>Laporan Keuangan (Cetak/PDF)</strong> <span class="badge"><?= e(dmy($dari)) ?> – <?= e(dmy($sampai)) ?><?= $metode!=='all'?' · '.$metode:'' ?></span></div>
  <div style="display:flex;gap:8px"><button class="btn primary" onclick="window.print()">Cetak / Simpan PDF</button><a class="btn" href="index.php?<?= e(http_build_query(['preset'=>$preset,'dari'=>$dari,'sampai'=>$sampai,'metode'=>$metode])) ?>">Kembali</a></div>
</div>
<div class="wrap">
  <div class="header">
    <div>
      <h1><?= e(APP_NAME) ?></h1>
      <div class="sub"><strong>Laporan Keuangan</strong></div>
      <div class="meta" style="margin-top:6px">Periode: <b><?= e(dmy($dari)) ?></b> s/d <b><?= e(dmy($sampai)) ?></b><?= $metode!=='all'?' · Metode: <b>'.e($metode).'</b>':'' ?></div>
    </div>
    <div class="meta" style="text-align:right">
      <div>Dicetak: <?= e($printedAt) ?> WIB</div>
      <div>Oleh: <?= e($adm['nama'] ?? 'Admin') ?> (Super Admin)</div>
    </div>
  </div>

  <div class="grid">
    <div class="card"><div class="lbl">Pendapatan periode (Success)</div><div class="val"><?= e(rp($gross)) ?></div><div class="note"><?= $cntTrx ?> transaksi · rata-rata <?= e(rp($avgTrx)) ?></div></div>
    <div class="card"><div class="lbl">Pendapatan hari ini</div><div class="val"><?= e(rp($todaySum)) ?></div><div class="note"><?= $todayCnt ?> transaksi · <?= e(dmy($today)) ?></div></div>
    <div class="card"><div class="lbl">Denda (Paid / Unpaid)</div><div class="val"><?= e(rp($dendaMap['Paid']['total'])) ?></div><div class="note">Unpaid <?= e(rp($dendaMap['Unpaid']['total'])) ?> · Waived <?= e(rp($dendaMap['Waived']['total'])) ?></div></div>
    <div class="card"><div class="lbl">Refund diproses / Bersih</div><div class="val"><?= e(rp($refundOut)) ?></div><div class="note">Penyesuaian bersih: <?= e(rp($netAdj)) ?></div></div>
  </div>

  <div class="cols">
    <div class="card">
      <h2>Komposisi metode bayar (Success)</h2>
      <?php foreach(['Cash','Transfer','QRIS','E-Wallet'] as $mm): $m=$metMap[$mm]; ?>
        <div class="kv"><span><?= e($mm) ?> <span class="muted">(<?= (int)$m['cnt'] ?> trx)</span></span><strong><?= e(rp($m['total'])) ?></strong></div>
      <?php endforeach; ?>
    </div>
    <div class="card">
      <h2>Ringkasan & penyesuaian</h2>
      <div class="kv"><span>Jenis bayar (Success)</span><span style="text-align:right"><?php if(!$jenisRows): ?><span class="muted">-</span><?php else: foreach($jenisRows as $j){ echo '<div><b>'.e($j['jenis_bayar']).'</b> '.e(rp($j['total'])).' <span class="muted">('.(int)$j['cnt'].')</span></div>'; } endif; ?></span></div>
      <div class="kv"><span>Denda (P/U/W)</span><strong><?= e(rp($dendaMap['Paid']['total'])) ?> / <?= e(rp($dendaMap['Unpaid']['total'])) ?> / <?= e(rp($dendaMap['Waived']['total'])) ?></strong></div>
      <div class="kv"><span>Refund (Approved+Completed / Requested)</span><strong><?= e(rp($refundOut)) ?> / <?= e(rp($refundMap['Requested']['total'])) ?></strong></div>
      <div class="kv"><span>Penyesuaian bersih</span><strong><?= e(rp($netAdj)) ?></strong></div>
    </div>
  </div>

  <div class="section">
    <h2>Jurnal transaksi pembayaran</h2>
    <div class="meta"><?= count($jRows) ?> baris (maks 300) · rentang periode terpilih</div>
    <table>
      <thead><tr><th>Waktu</th><th>ID Bayar</th><th>Pesanan</th><th>Tamu</th><th>Kamar</th><th>Metode</th><th>Jenis</th><th class="r">Jumlah</th><th>Status</th></tr></thead>
      <tbody>
      <?php if(!$jRows): ?><tr><td colspan="9" class="muted">Tidak ada transaksi pada periode ini.</td></tr><?php endif; foreach($jRows as $j): ?>
        <tr>
          <td><?= e(dtm($j['tgl_bayar'] ?: $j['batas_bayar'])) ?></td>
          <td><?= e($j['id_pembayaran']) ?></td>
          <td><?= e($j['id_pemesanan']) ?></td>
          <td><?= e($j['tamu']) ?></td>
          <td><?= $j['nomor_kamar'] ? '#'.e($j['nomor_kamar']) : '-' ?></td>
          <td><?= e($j['metode_bayar']) ?></td>
          <td><?= e($j['jenis_bayar']) ?></td>
          <td class="r"><?= e(rp($j['jumlah'])) ?></td>
          <td><?= e($j['status_bayar']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="cols section">
    <div>
      <h2>Denda (periode)</h2>
      <table><thead><tr><th>ID</th><th>Tanggal</th><th>Pesanan / Tamu</th><th>Jenis</th><th class="r">Nominal</th><th>Status</th></tr></thead><tbody>
        <?php if(!$dendaRows): ?><tr><td colspan="6" class="muted">Tidak ada denda.</td></tr><?php endif; foreach($dendaRows as $d): ?>
          <tr><td><?= e($d['id_denda']) ?></td><td><?= e(dmy($d['tgl_denda'])) ?></td><td><?= e($d['id_pemesanan']) ?><br><span class="muted"><?= e($d['tamu']) ?></span></td><td><?= e($d['jenis_denda']) ?></td><td class="r"><?= e(rp($d['nominal_denda'])) ?></td><td><?= e($d['status_denda']) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
    <div>
      <h2>Pembatalan & Refund (periode)</h2>
      <table><thead><tr><th>ID</th><th>Pengajuan</th><th>Pesanan / Tamu</th><th class="r">Refund</th><th>Status</th></tr></thead><tbody>
        <?php if(!$canRows): ?><tr><td colspan="5" class="muted">Tidak ada pembatalan.</td></tr><?php endif; foreach($canRows as $c): ?>
          <tr><td><?= e($c['id_pembatalan']) ?></td><td><?= e(dmy($c['tgl_pengajuan'])) ?></td><td><?= e($c['id_pemesanan']) ?><br><span class="muted"><?= e($c['tamu']) ?></span></td><td class="r"><?= $c['nominal_refund']!==null?e(rp($c['nominal_refund'])):'-' ?></td><td><?= e($c['status_pembatalan']) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>

  <div class="footer">
    <div>Pendapatan periode dihitung dari pembayaran berstatus Success pada rentang terpilih. Dokumen ini bersifat cetak/PDF dari sistem.</div>
    <div><?= e(APP_NAME) ?></div>
  </div>
</div>
<script>window.addEventListener('load', function(){ /* auto print optional: uncomment -> */ /* window.print(); */ });</script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
</body>
</html>
