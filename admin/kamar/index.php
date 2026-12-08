<?php
require_once __DIR__ . '/../../config/app.php';
admin_login_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');
$now = date('H:i');

$msg=''; $err='';
// Sinkronisasi otomatis: status kamar mengikuti data pemesanan/check-in (kecuali Maintenance)
try {
  // kamar yang sedang terisi (Checked-in, tanggal menginap mencakup hari ini)
  $pdo->exec("UPDATE tb_kamar k SET k.status_kamar='Occupied'
    WHERE k.status_kamar!='Maintenance' AND EXISTS (
      SELECT 1 FROM tb_detail_pemesanan d
      JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan
      WHERE d.id_kamar=k.id_kamar AND p.status_pesanan='Checked-in'
        AND p.tgl_checkin <= CURDATE() AND p.tgl_checkout > CURDATE()
    )");
  // kamar tanpa tamu check-in aktif -> Available (jangan ubah Maintenance)
  $pdo->exec("UPDATE tb_kamar k SET k.status_kamar='Available'
    WHERE k.status_kamar!='Maintenance' AND NOT EXISTS (
      SELECT 1 FROM tb_detail_pemesanan d
      JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan
      WHERE d.id_kamar=k.id_kamar AND p.status_pesanan='Checked-in'
        AND p.tgl_checkin <= CURDATE() AND p.tgl_checkout > CURDATE()
    )");
} catch(Throwable $e) { /* abaikan agar halaman tetap tampil */ }

$rooms = $pdo->query("SELECT k.id_kamar,k.nomor_kamar,k.lantai,k.status_kamar,k.catatan,
  t.id_tipe,t.id_kategori,t.jenis_tempat_tidur,t.harga,t.kapasitas,kk.nama_kategori,
  (SELECT p.id_pemesanan FROM tb_detail_pemesanan d JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan
     WHERE d.id_kamar=k.id_kamar AND p.status_pesanan='Checked-in'
       AND p.tgl_checkin <= CURDATE() AND p.tgl_checkout > CURDATE()
     ORDER BY p.tgl_checkin DESC LIMIT 1) AS inhouse_pesanan,
  (SELECT tm.nama FROM tb_detail_pemesanan d JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan JOIN tb_tamu tm ON tm.id_tamu=p.id_tamu
     WHERE d.id_kamar=k.id_kamar AND p.status_pesanan='Checked-in'
       AND p.tgl_checkin <= CURDATE() AND p.tgl_checkout > CURDATE()
     ORDER BY p.tgl_checkin DESC LIMIT 1) AS inhouse_tamu,
  (SELECT p.tgl_checkout FROM tb_detail_pemesanan d JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan
     WHERE d.id_kamar=k.id_kamar AND p.status_pesanan='Checked-in'
       AND p.tgl_checkin <= CURDATE() AND p.tgl_checkout > CURDATE()
     ORDER BY p.tgl_checkin DESC LIMIT 1) AS inhouse_checkout
  FROM tb_kamar k
  JOIN tb_tipe_kamar t ON t.id_tipe=k.id_tipe
  JOIN tb_kategori_kamar kk ON kk.id_kategori=t.id_kategori
  ORDER BY k.lantai, CAST(k.nomor_kamar AS UNSIGNED), k.nomor_kamar")->fetchAll();

$tot = count($rooms);
$cnt = ['Available'=>0,'Occupied'=>0,'Maintenance'=>0];
$floors = [];
foreach ($rooms as $r) { $cnt[$r['status_kamar']] = ($cnt[$r['status_kamar']] ?? 0) + 1; $floors[(int)$r['lantai']] = true; }
ksort($floors); $floors = array_keys($floors);
$occPct = $tot ? round($cnt['Occupied']/$tot*100,1) : 0;

$qf = $_GET['lantai'] ?? 'all';
$qs = $_GET['status'] ?? 'all';
$search = trim($_GET['q'] ?? '');
$filtered = array_filter($rooms, function($r) use ($qf,$qs,$search){
  if ($qf !== 'all' && (string)$r['lantai'] !== (string)$qf) return false;
  if ($qs !== 'all' && $r['status_kamar'] !== $qs) return false;
  if ($search !== '') {
    $hay = strtolower($r['nomor_kamar'].' '.$r['nama_kategori'].' '.$r['jenis_tempat_tidur'].' '.$r['status_kamar']);
    if (strpos($hay, strtolower($search)) === false) return false;
  }
  return true;
});
$grouped = [];
foreach ($filtered as $r) { $grouped[(int)$r['lantai']][] = $r; }
ksort($grouped);

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

if (!function_exists('rp')) { function rp($n){ return 'Rp'.number_format((float)$n,0,',','.'); } }
if (!function_exists('initials')) { function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; } }
if (!function_exists('shortName')) { function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); } }
if (!function_exists('dmy')) { function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; } }
if (!function_exists('stPill')) { function stPill($st){ return ['Available'=>'p-ok','Occupied'=>'p-info','Maintenance'=>'p-warn'][$st] ?? 'p-mute'; } }
if (!function_exists('stLabel')) { function stLabel($st){ return ['Available'=>'Available / Siap','Occupied'=>'Occupied / Terisi','Maintenance'=>'Maintenance / Perbaikan'][$st] ?? $st; } }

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
    'check'=>'<path d="M20 6 9 17l-5-5"/>',
    'filter'=>'<path d="M3 5h18l-7 8v5l-4 2v-7z"/>',
    'msg'=>'<path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'log'=>'<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Status Kamar · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.toolbar{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.toolbar .seg{display:flex;gap:6px;flex-wrap:wrap}
.chip{display:inline-flex;align-items:center;padding:7px 12px;border-radius:999px;border:1px solid var(--glass-border);background:var(--glass);font-size:12px;font-weight:600;color:var(--muted)}
.chip.on{background:var(--accent);color:var(--accent-ink);border-color:var(--accent)}
.room-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px}
.rcard{padding:14px;display:flex;flex-direction:column;gap:10px;min-width:0}
.rfoto{width:100%;aspect-ratio:4/3;border-radius:10px;overflow:hidden;border:1px solid var(--line);background:var(--glass);display:block;color:var(--muted);font-size:12px}
.rfoto img{width:100%;height:100%;object-fit:cover;object-position:center 50%;display:block}
.rcard .head{display:flex;justify-content:space-between;align-items:flex-start;gap:8px}
.rno{font-size:20px;font-weight:700}
.rmeta{font-size:12px;color:var(--muted)}
.rinfo{font-size:12.5px;color:var(--muted);padding:10px;border-radius:8px;background:var(--glass);border:1px solid var(--line)}
.rinfo b{color:var(--text);font-weight:600}
.ract form{display:flex;gap:8px;flex-wrap:wrap}
.ract select{flex:1;min-width:140px;padding:8px 10px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit}
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px;display:flex;gap:8px;align-items:center}
.notice.ok{color:var(--ok);border-color:rgba(74,222,128,.35);background:rgba(74,222,128,.08)}
.notice.err{color:var(--bad);border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
@media(max-width:640px){.room-grid{grid-template-columns:1fr}.toolbar{flex-direction:column;align-items:stretch}.toolbar .search{width:100%;max-width:none}}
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
      <a class="on" href="./"><span class="ic"><?= icon('bed') ?></span><span class="label">Status Kamar</span></a>
      <a href="../kritik/"><span class="ic"><?= icon('msg') ?></span><span class="label">Kritik &amp; Saran</span></a>
            <a href="../log/"><span class="ic"><?= icon('log') ?></span><span class="label">Log Aktivitas</span></a>
      <div class="nav-group">Keuangan</div>
      <a href="../pembayaran/"><span class="ic"><?= icon('card') ?></span><span class="label">Pembayaran</span><?php if($payPending>0): ?><span class="tag"><?= $payPending ?></span><?php endif; ?></a>
      <a href="../denda/"><span class="ic"><?= icon('alert') ?></span><span class="label">Denda</span></a>
      <a href="../pembatalan/"><span class="ic"><?= icon('refund') ?></span><span class="label">Pembatalan &amp; Refund</span><?php if($refundReq>0): ?><span class="tag"><?= $refundReq ?></span><?php endif; ?></a>
      <?php if($super): ?><a href="../laporan/"><span class="ic"><?= icon('chart') ?></span><span class="label">Laporan Keuangan</span></a>
      <div class="nav-group">Pengelolaan</div>
      <a href="tipe.php"><span class="ic"><?= icon('money') ?></span><span class="label">Tarif &amp; Tipe Kamar</span></a>
      <a href="../pengaturan/konten.php"><span class="ic"><?= icon('globe') ?></span><span class="label">Konten Website</span></a>
      <a href="../pengaturan/"><span class="ic"><?= icon('settings') ?></span><span class="label">Pengaturan Sistem</span></a><?php endif; ?>
    </nav>
    <div class="side-foot"><span class="dot"></span><span class="label"><?= e(dmy($today)) ?> · <?= e($now) ?> WIB</span></div>
  </aside>

  <div class="main">
    <header class="top glass">
      <button class="ibtn menu-btn" id="menuBtn" type="button" aria-label="Menu" aria-expanded="false"><?= icon('menu') ?></button>
      <label class="search"><?= icon('search','icon sm') ?><input form="filterForm" name="q" value="<?= e($search) ?>" placeholder="Cari no. kamar / tipe / status…" aria-label="Cari kamar"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
</header>

    <section class="page">
      <div class="ph hero">
        <div><h1>Status Kamar</h1><p>Status & ketersediaan kamar <b>otomatis</b> mengikuti data pemesanan/check-in (diperbarui saat halaman dimuat). Okupansi <?= e($occPct) ?>%.</p></div>
        <div class="ph-act"><a class="btn ghost" href="../">Dashboard</a><a class="btn" href="../pemesanan/checkin.php">Check-in / Check-out</a></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Total kamar <span><?= icon('bed','icon sm') ?></span></div><div class="val"><?= $tot ?> <small>unit</small></div><div class="note">Data tb_kamar</div></div>
        <div class="card glass stat"><div class="lbl">Available <span><?= icon('check','icon sm') ?></span></div><div class="val" style="color:var(--ok)"><?= (int)($cnt['Available']??0) ?> <small>siap</small></div><div class="note">Siap dialokasikan</div></div>
        <div class="card glass stat"><div class="lbl">Occupied <span><?= icon('key','icon sm') ?></span></div><div class="val" style="color:var(--info)"><?= (int)($cnt['Occupied']??0) ?> <small>terisi</small></div><div class="note">Tamu in-house</div></div>
        <div class="card glass stat"><div class="lbl">Maintenance <span><?= icon('alert','icon sm') ?></span></div><div class="val" style="color:var(--warn)"><?= (int)($cnt['Maintenance']??0) ?> <small>unit</small></div><div class="note">Perbaikan / nonaktif</div></div>
      </div>

      <div class="card glass">
        <form id="filterForm" method="get" class="toolbar">
          <div class="seg">
            <a class="chip <?= $qf==='all'?'on':'' ?>" href="?lantai=all&status=<?= urlencode($qs) ?>&q=<?= urlencode($search) ?>">Semua lantai</a>
            <?php foreach($floors as $fl): ?>
              <a class="chip <?= (string)$qf===(string)$fl?'on':'' ?>" href="?lantai=<?= $fl ?>&status=<?= urlencode($qs) ?>&q=<?= urlencode($search) ?>">Lantai <?= $fl ?></a>
            <?php endforeach; ?>
          </div>
          <div class="seg">
            <?php foreach(['all'=>'Semua status','Available'=>'Available','Occupied'=>'Occupied','Maintenance'=>'Maintenance'] as $val=>$lab): ?>
              <a class="chip <?= $qs===$val?'on':'' ?>" href="?lantai=<?= urlencode($qf) ?>&status=<?= $val ?>&q=<?= urlencode($search) ?>"><?= $lab ?></a>
            <?php endforeach; ?>
          </div>
          <button class="btn ghost sm" type="submit"><?= icon('filter','icon sm') ?> Terapkan</button>
        </form>
      </div>

      <?php if(!$grouped): ?>
        <div class="card glass"><div class="empty">Tidak ada kamar yang cocok dengan filter.</div></div>
      <?php endif; ?>

      <?php foreach($grouped as $fl=>$list): ?>
        <div class="card glass">
          <div class="card-h"><div><h2>Lantai <?= $fl ?></h2><div class="sub"><?= count($list) ?> unit ditampilkan</div></div></div>
          <div class="room-grid">
            <?php foreach($list as $r): ?>
              <?php $rfoto = kategori_foto_url($r['id_kategori'] ?? ''); ?>
              <article class="rcard glass">
                <div class="rfoto"><?php if($rfoto): ?><img src="<?= e($rfoto) ?>" alt="<?= e($r['nama_kategori']) ?>"><?php else: ?><span>Foto kamar</span><?php endif; ?></div>
                <div class="head">
                  <div>
                    <div class="rno">#<?= e($r['nomor_kamar']) ?></div>
                    <div class="rmeta"><?= e($r['nama_kategori']) ?> · <?= e($r['jenis_tempat_tidur']) ?></div>
                  </div>
                  <span class="pill <?= stPill($r['status_kamar']) ?>"><?= e($r['status_kamar']) ?></span>
                </div>
                <div class="rinfo">
                  <div><b>ID:</b> <?= e($r['id_kamar']) ?> · <b>Tipe:</b> <?= e($r['id_tipe']) ?></div>
                  <div><b>Kapasitas:</b> <?= (int)$r['kapasitas'] ?> tamu · <b>Tarif:</b> <?= $super?e(rp($r['harga'])).'/malam':'<span class="muted">terbatas</span>' ?></div>
                  <?php if(!empty($r['inhouse_pesanan'])): ?>
                    <div><b>Tamu in-house:</b> <?= e($r['inhouse_tamu'] ?: '-') ?> (<?= e($r['inhouse_pesanan']) ?>) · CO <?= e(dmy($r['inhouse_checkout'])) ?></div>
                  <?php elseif($r['status_kamar']==='Available'): ?>
                    <div><b>Ketersediaan:</b> Tersedia (otomatis)</div>
                  <?php elseif($r['status_kamar']==='Maintenance'): ?>
                    <div><b>Ketersediaan:</b> Dalam perbaikan / nonaktif</div>
                  <?php endif; ?>
                  <?php if(!empty($r['catatan'])): ?><div><b>Catatan:</b> <?= e($r['catatan']) ?></div><?php endif; ?>
                </div>
                <div class="ract"></div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </section>
  </div>
</div>
<script src="<?= asset('js/dashboard.js') ?>"></script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../../includes/lenis.php'; ?>
</body>
</html>