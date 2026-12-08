<?php
require_once __DIR__ . '/../../config/app.php';
admin_login_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');
$now = date('H:i');

$q = trim($_GET['q'] ?? '');
$aksiF = trim($_GET['aksi'] ?? 'all');
$tabelF = trim($_GET['tabel'] ?? 'all');
$adminF = trim($_GET['id_admin'] ?? 'all');
$tgl1 = trim($_GET['tgl1'] ?? '');
$tgl2 = trim($_GET['tgl2'] ?? '');

$where = "WHERE 1=1";
$params = [];
if (!$super) { $where .= " AND l.id_admin = ?"; $params[] = $adm['id']; }
if ($aksiF !== '' && $aksiF !== 'all') { $where .= " AND l.aksi = ?"; $params[] = $aksiF; }
if ($tabelF !== '' && $tabelF !== 'all') { $where .= " AND l.nama_tabel = ?"; $params[] = $tabelF; }
if ($super && $adminF !== '' && $adminF !== 'all') { $where .= " AND l.id_admin = ?"; $params[] = $adminF; }
if ($tgl1 !== '') { $where .= " AND DATE(l.waktu) >= ?"; $params[] = $tgl1; }
if ($tgl2 !== '') { $where .= " AND DATE(l.waktu) <= ?"; $params[] = $tgl2; }
if ($q !== '') {
  $where .= " AND (l.aksi LIKE ? OR l.nama_tabel LIKE ? OR l.id_data LIKE ? OR l.keterangan LIKE ? OR COALESCE(a.nama,'') LIKE ? OR COALESCE(l.id_admin,'') LIKE ?)";
  $like = "%$q%"; array_push($params,$like,$like,$like,$like,$like,$like);
}

$baseFrom = "FROM tb_log_aktivitas l LEFT JOIN tb_admin a ON a.id_admin = l.id_admin";

$statWhere = "WHERE 1=1"; $statParams = [];
if (!$super) { $statWhere .= " AND l.id_admin = ?"; $statParams[] = $adm['id']; }
$sumSt = $pdo->prepare("SELECT COUNT(*) cnt,
  COUNT(DISTINCT l.id_admin) admin_cnt,
  COUNT(DISTINCT l.nama_tabel) tabel_cnt,
  SUM(CASE WHEN DATE(l.waktu)=CURDATE() THEN 1 ELSE 0 END) today_cnt,
  MAX(l.waktu) last_time
  $baseFrom $statWhere");
$sumSt->execute($statParams);
$sum = $sumSt->fetch() ?: ['cnt'=>0,'admin_cnt'=>0,'tabel_cnt'=>0,'today_cnt'=>0,'last_time'=>null];

$listSt = $pdo->prepare("SELECT l.*, a.nama AS admin_nama, a.peran AS admin_peran, a.foto_profil AS admin_foto
  $baseFrom $where
  ORDER BY l.waktu DESC, l.id_log DESC
  LIMIT 300");
$listSt->execute($params);
$rows = $listSt->fetchAll();

$aksiOptSt = $pdo->prepare("SELECT DISTINCT aksi FROM tb_log_aktivitas l $statWhere AND aksi IS NOT NULL AND aksi<>'' ORDER BY aksi");
$aksiOptSt->execute($statParams);
$aksiOpts = $aksiOptSt->fetchAll(PDO::FETCH_COLUMN);
$tabelOptSt = $pdo->prepare("SELECT DISTINCT nama_tabel FROM tb_log_aktivitas l $statWhere AND nama_tabel IS NOT NULL AND nama_tabel<>'' ORDER BY nama_tabel");
$tabelOptSt->execute($statParams);
$tabelOpts = $tabelOptSt->fetchAll(PDO::FETCH_COLUMN);
$adminOpts = [];
if ($super) {
  $adminOpts = $pdo->query("SELECT id_admin, nama, peran FROM tb_admin ORDER BY nama")->fetchAll();
}

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; }
function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); }
function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; }
function dtm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y H:i:s',$t):'-'; }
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
    'msg'=>'<path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'filter'=>'<path d="M3 5h18l-7 8v5l-4 2v-7z"/>',
    'log'=>'<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/>',
    'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'db'=>'<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/>',
    'info'=>'<circle cx="12" cy="12" r="9"/><path d="M12 10v6"/><path d="M12 7h.01"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}

$lastTxt = !empty($sum['last_time']) ? dtm($sum['last_time']) : 'Belum ada';
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Log Aktivitas · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.fbar{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.fg{display:flex;flex-direction:column;gap:4px}
.fg label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.fg input,.fg select{padding:9px 10px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit;font-size:13px}
.fg input:focus,.fg select:focus{outline:none;border-color:var(--accent)}
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px;display:flex;gap:8px;align-items:flex-start;background:var(--glass);color:var(--muted)}
.chip{display:inline-flex;align-items:center;gap:6px;padding:4px 8px;border-radius:999px;background:var(--glass2);border:1px solid var(--glass-border);font-size:11px}
.mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px}
.ket{max-width:420px;white-space:pre-wrap;line-height:1.45}
.admcell{display:flex;align-items:center;gap:10px;min-width:180px}
.admav{width:34px;height:34px;border-radius:50%;object-fit:cover;flex:0 0 34px;background:var(--glass2);border:1px solid var(--glass-border)}
.admav.i{display:grid;place-items:center;font-weight:700;font-size:12px;color:var(--accent-ink);background:var(--accent)}
@media(max-width:760px){.fbar{flex-direction:column;align-items:stretch}.fg,.fg input,.fg select{width:100%}.ket{max-width:100%}}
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
      <a href="../kritik/"><span class="ic"><?= icon('msg') ?></span><span class="label">Kritik &amp; Saran</span></a>
      <div class="nav-group">Keuangan</div>
      <a href="../pembayaran/"><span class="ic"><?= icon('card') ?></span><span class="label">Pembayaran</span><?php if($payPending>0): ?><span class="tag"><?= $payPending ?></span><?php endif; ?></a>
      <a href="../denda/"><span class="ic"><?= icon('alert') ?></span><span class="label">Denda</span></a>
      <a href="../pembatalan/"><span class="ic"><?= icon('refund') ?></span><span class="label">Pembatalan &amp; Refund</span><?php if($refundReq>0): ?><span class="tag"><?= $refundReq ?></span><?php endif; ?></a>
      <?php if($super): ?><a href="../laporan/"><span class="ic"><?= icon('chart') ?></span><span class="label">Laporan Keuangan</span></a><?php endif; ?>
      <div class="nav-group">Pengelolaan</div>
      <?php if($super): ?><a href="../kamar/tipe.php"><span class="ic"><?= icon('money') ?></span><span class="label">Tarif &amp; Tipe Kamar</span></a>
      <a href="../pengaturan/konten.php"><span class="ic"><?= icon('globe') ?></span><span class="label">Konten Website</span></a><?php endif; ?>
      <a class="on" href="./"><span class="ic"><?= icon('log') ?></span><span class="label">Log Aktivitas</span></a>
      <?php if($super): ?><a href="../pengaturan/"><span class="ic"><?= icon('settings') ?></span><span class="label">Pengaturan Sistem</span></a><?php endif; ?>
    </nav>
    <div class="side-foot"><span class="dot"></span><span class="label"><?= e(dmy($today)) ?> · <?= e($now) ?> WIB</span></div>
  </aside>

  <div class="main">
    <header class="top glass">
      <button class="ibtn menu-btn" id="menuBtn" type="button" aria-label="Menu" aria-expanded="false"><?= icon('menu') ?></button>
      <label class="search"><?= icon('search','icon sm') ?><form id="qform" method="get" style="display:contents"><input name="q" value="<?= e($q) ?>" placeholder="Cari aksi, tabel, ID data, keterangan, admin…" aria-label="Cari log"></form></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
    </header>

    <section class="page">
      <div class="ph hero">
        <div>
          <h1>Log Aktivitas Sistem</h1>
          <p>Riwayat aktivitas admin yang tercatat di basis data (aksi, tabel/data terkait, keterangan, dan waktu). <?= $super ? 'Super Admin dapat melihat seluruh log.' : 'Sebagai Admin Staff, Anda hanya melihat log aktivitas milik Anda.' ?></p>
        </div>
        <div class="ph-act">
          <span class="chip"><?= icon('clock','icon sm') ?> Terakhir: <?= e($lastTxt) ?></span>
        </div>
      </div>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Total log tercatat <span><?= icon('log','icon sm') ?></span></div><div class="val"><?= (int)$sum['cnt'] ?> <small>entri</small></div><div class="note"><?= $super ? 'Seluruh aktivitas admin' : 'Aktivitas akun Anda' ?></div></div>
        <div class="card glass stat"><div class="lbl">Aktivitas hari ini <span><?= icon('clock','icon sm') ?></span></div><div class="val"><?= (int)$sum['today_cnt'] ?> <small>entri</small></div><div class="note"><?= e(dmy($today)) ?></div></div>
        <div class="card glass stat"><div class="lbl">Tabel terlibat <span><?= icon('db','icon sm') ?></span></div><div class="val"><?= (int)$sum['tabel_cnt'] ?> <small>tabel</small></div><div class="note">Berdasarkan log tercatat</div></div>
        <div class="card glass stat"><div class="lbl">Admin tercatat <span><?= icon('shield','icon sm') ?></span></div><div class="val"><?= (int)$sum['admin_cnt'] ?> <small>admin</small></div><div class="note"><?= $super ? 'ID admin pada log' : 'Cakupan akun Anda' ?></div></div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Filter & Pencarian</h2><div class="sub">Saring berdasarkan aksi, tabel, admin, rentang waktu, atau kata kunci</div></div></div>
        <form method="get" class="fbar" id="filterForm">
          <div class="fg" style="min-width:220px;flex:1"><label>Cari</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Aksi / tabel / ID data / keterangan / admin"></div>
          <div class="fg"><label>Aksi</label><select name="aksi"><option value="all">Semua aksi</option><?php foreach($aksiOpts as $o): ?><option value="<?= e($o) ?>" <?= $aksiF===$o?'selected':'' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
          <div class="fg"><label>Tabel</label><select name="tabel"><option value="all">Semua tabel</option><?php foreach($tabelOpts as $o): ?><option value="<?= e($o) ?>" <?= $tabelF===$o?'selected':'' ?>><?= e($o) ?></option><?php endforeach; ?></select></div>
          <?php if($super): ?><div class="fg"><label>Admin</label><select name="id_admin"><option value="all">Semua admin</option><?php foreach($adminOpts as $o): ?><option value="<?= e($o['id_admin']) ?>" <?= $adminF===$o['id_admin']?'selected':'' ?>><?= e($o['nama'].' ('.$o['id_admin'].')') ?></option><?php endforeach; ?></select></div><?php endif; ?>
          <div class="fg"><label>Dari tanggal</label><input type="date" name="tgl1" value="<?= e($tgl1) ?>"></div>
          <div class="fg"><label>Sampai tanggal</label><input type="date" name="tgl2" value="<?= e($tgl2) ?>"></div>
          <div class="fg"><label>&nbsp;</label><button class="btn" type="submit"><?= icon('filter','icon sm') ?> Terapkan</button></div>
          <div class="fg"><label>&nbsp;</label><a class="btn ghost" href="./">Reset</a></div>
        </form>
        <div class="notice" style="margin-top:12px"><?= icon('info','icon sm') ?> <span>Data ditampilkan apa adanya dari basis data (admin, aksi, tabel, ID data, keterangan, waktu). Fitur audit forensik di luar skema (payload/terminal/IP, hash-chain, ekspor bertanda tangan, stream realtime khusus) tidak ditampilkan karena tidak tersedia pada tabel log.</span></div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Riwayat Log</h2><div class="sub">Menampilkan <?= count($rows) ?> entri<?= ($q!==''||$aksiF!=='all'||$tabelF!=='all'||$adminF!=='all'||$tgl1!==''||$tgl2!=='')?' (terfilter)':'' ?> · maks 300 terbaru</div></div></div>
        <div class="tw"><table>
          <thead><tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>Tabel / ID Data</th><th>Keterangan</th></tr></thead>
          <tbody>
            <?php if(!$rows): ?><tr><td colspan="5" class="empty">Belum ada log aktivitas yang tercatat atau sesuai filter.</td></tr><?php endif; ?>
            <?php foreach($rows as $r): ?>
              <tr>
                <td class="mono" style="white-space:nowrap"><b><?= e(dtm($r['waktu'])) ?></b><div class="muted" style="font-size:11px">#<?= e($r['id_log']) ?></div></td>
                <td>
                  <?php $foto = trim((string)($r['admin_foto'] ?? '')); $nm = (string)($r['admin_nama'] ?? ''); ?>
                  <div class="admcell">
                    <?php if($foto !== ''): ?>
                      <img class="admav" src="<?= e(BASE_URL . '/' . ltrim($foto,'/')) ?>" alt="">
                    <?php else: ?>
                      <span class="admav i"><?= e(initials($nm ?: ($r['id_admin'] ?? 'AD'))) ?></span>
                    <?php endif; ?>
                    <div>
                      <?php if(!empty($r['admin_nama'])): ?>
                        <b><?= e($r['admin_nama']) ?></b>
                        <div class="muted" style="font-size:11px"><?= e($r['id_admin'] ?: '-') ?><?= !empty($r['admin_peran']) ? ' · '.e($r['admin_peran']) : '' ?></div>
                      <?php else: ?>
                        <span class="muted"><?= e($r['id_admin'] ?: 'Sistem / tidak tercatat') ?></span>
                      <?php endif; ?>
                    </div>
                  </div>
                </td>
                <td><span class="pill p-info"><?= e($r['aksi'] ?: '-') ?></span></td>
                <td>
                  <div><b><?= e($r['nama_tabel'] ?: '-') ?></b></div>
                  <div class="muted mono" style="font-size:11px">ID data: <?= e($r['id_data'] !== null && $r['id_data'] !== '' ? $r['id_data'] : '-') ?></div>
                </td>
                <td><div class="ket"><?= e($r['keterangan'] !== null && $r['keterangan'] !== '' ? $r['keterangan'] : '-') ?></div></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table></div>
      </div>

    </section>
  </div>
</div>
<script src="<?= asset('js/dashboard.js') ?>"></script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../../includes/lenis.php'; ?>
</body>
</html>
