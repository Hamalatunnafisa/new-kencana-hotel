<?php
require_once __DIR__ . '/../../config/app.php';
admin_login_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');
$now = date('H:i');

$msg=''; $err='';
function gen_id($pdo,$table,$col,$prefix,$pad=3){
  $st=$pdo->query("SELECT $col FROM $table WHERE $col LIKE '{$prefix}%' ORDER BY $col DESC LIMIT 1");
  $last=$st->fetchColumn();
  $n=$last ? (int)preg_replace('/\D/','',substr($last,strlen($prefix)))+1 : 1;
  return $prefix.str_pad((string)$n,$pad,'0',STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { $err = 'Sesi kedaluwarsa, silakan muat ulang.'; }
  else {
    $act = $_POST['action'] ?? '';
    try {
      if ($act === 'add') {
        $id_p = $_POST['id_pemesanan'] ?? '';
        $jenis = trim($_POST['jenis_denda'] ?? '');
        $nom = (int)($_POST['nominal_denda'] ?? 0);
        $tgl = $_POST['tgl_denda'] ?? $today;
        $ket = trim($_POST['keterangan'] ?? '');
        $stAwal = $_POST['status_denda'] ?? 'Unpaid';
        if (!in_array($stAwal,['Unpaid','Paid','Waived'],true)) $stAwal='Unpaid';
        if ($stAwal==='Waived' && !$super) { $err='Hanya Super Admin yang dapat membebaskan (waive) denda.'; }
        elseif ($id_p==='' || $jenis==='' || $nom<=0) { $err='Pemesanan, jenis, dan nominal denda wajib diisi dengan benar.'; }
        else {
          $id = gen_id($pdo,'tb_denda','id_denda','DND-',3);
          $pdo->prepare("INSERT INTO tb_denda (id_denda,id_pemesanan,id_admin,jenis_denda,nominal_denda,tgl_denda,status_denda,keterangan) VALUES (?,?,?,?,?,?,?,?)")
              ->execute([$id,$id_p,$adm['id'],$jenis,$nom,$tgl,$stAwal,$ket!==''?$ket:null]);
          $msg = "Denda $id berhasil dicatat.";
        }
      } elseif ($act === 'status') {
        $id = $_POST['id_denda'] ?? '';
        $stt = $_POST['status_denda'] ?? '';
        if (!in_array($stt,['Unpaid','Paid','Waived'],true)) { $err='Status tidak valid.'; }
        elseif ($stt==='Waived' && !$super) { $err='Hanya Super Admin yang dapat melakukan waive.'; }
        else {
          $pdo->prepare("UPDATE tb_denda SET status_denda=?, id_admin=? WHERE id_denda=?")->execute([$stt,$adm['id'],$id]);
          $msg = $stt==='Waived' ? "Denda $id dibebaskan (waived)." : "Status denda $id diperbarui.";
        }
      } elseif ($act === 'delete') {
        if (!$super) { $err='Hanya Super Admin yang dapat menghapus data denda.'; }
        else {
          $id = $_POST['id_denda'] ?? '';
          $pdo->prepare("DELETE FROM tb_denda WHERE id_denda=?")->execute([$id]);
          $msg = "Denda $id dihapus.";
        }
      }
    } catch(Throwable $e){ $err='Gagal memproses data. Pastikan pemesanan valid dan ID unik.'; }
  }
}

$q = trim($_GET['q'] ?? '');
$statusF = $_GET['status'] ?? 'all';
if (!in_array($statusF,['all','Unpaid','Paid','Waived'],true)) $statusF='all';
$where = "WHERE 1=1"; $params=[];
if ($statusF!=='all'){ $where.=" AND d.status_denda=?"; $params[]=$statusF; }
if ($q!==''){
  $where.=" AND (d.id_denda LIKE ? OR d.id_pemesanan LIKE ? OR d.jenis_denda LIKE ? OR t.nama LIKE ? OR EXISTS (SELECT 1 FROM tb_detail_pemesanan dp2 JOIN tb_kamar k ON k.id_kamar=dp2.id_kamar WHERE dp2.id_pemesanan=d.id_pemesanan AND k.nomor_kamar LIKE ?))";
  $like="%$q%"; array_push($params,$like,$like,$like,$like,$like);
}
$sql = "SELECT d.*, t.nama AS tamu, p.status_pesanan,
  (SELECT km.nomor_kamar FROM tb_detail_pemesanan dp JOIN tb_kamar km ON km.id_kamar=dp.id_kamar WHERE dp.id_pemesanan=d.id_pemesanan ORDER BY dp.id_detail LIMIT 1) AS nomor_kamar,
  a.nama AS admin_nama
  FROM tb_denda d
  JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  LEFT JOIN tb_admin a ON a.id_admin=d.id_admin
  $where
  ORDER BY d.tgl_denda DESC, d.id_denda DESC
  LIMIT 300";
$st=$pdo->prepare($sql); $st->execute($params); $rows=$st->fetchAll();

$sum = $pdo->query("SELECT
  COALESCE(SUM(nominal_denda),0) total,
  COALESCE(SUM(CASE WHEN status_denda='Unpaid' THEN nominal_denda ELSE 0 END),0) unpaid,
  COALESCE(SUM(CASE WHEN status_denda='Paid' THEN nominal_denda ELSE 0 END),0) paid,
  COALESCE(SUM(CASE WHEN status_denda='Waived' THEN nominal_denda ELSE 0 END),0) waived,
  COUNT(*) cnt,
  SUM(CASE WHEN status_denda='Unpaid' THEN 1 ELSE 0 END) cnt_unpaid,
  SUM(CASE WHEN status_denda='Paid' THEN 1 ELSE 0 END) cnt_paid,
  SUM(CASE WHEN status_denda='Waived' THEN 1 ELSE 0 END) cnt_waived
  FROM tb_denda")->fetch();

$pesananOpt = $pdo->query("SELECT p.id_pemesanan, t.nama AS tamu, p.status_pesanan,
  (SELECT km.nomor_kamar FROM tb_detail_pemesanan dp JOIN tb_kamar km ON km.id_kamar=dp.id_kamar WHERE dp.id_pemesanan=p.id_pemesanan ORDER BY dp.id_detail LIMIT 1) AS kamar
  FROM tb_pemesanan p JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  WHERE p.status_pesanan IN ('Checked-in','Completed','Confirmed','Pending')
  ORDER BY p.tgl_pesan DESC, p.id_pemesanan DESC LIMIT 200")->fetchAll();

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

if (!function_exists('rp')) { function rp($n){ return 'Rp'.number_format((float)$n,0,',','.'); } }
if (!function_exists('initials')) { function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; } }
if (!function_exists('shortName')) { function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); } }
if (!function_exists('dmy')) { function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; } }
if (!function_exists('stPill')) { function stPill($st){ return ['Unpaid'=>'p-warn','Paid'=>'p-ok','Waived'=>'p-info'][$st] ?? 'p-mute'; } }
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
    'log'=>'<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/>',
    'check'=>'<path d="M20 6 9 17l-5-5"/>',
    'plus'=>'<path d="M12 5v14M5 12h14"/>',
    'trash'=>'<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/>',
    'filter'=>'<path d="M3 5h18l-7 8v5l-4 2v-7z"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Denda · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.fbar{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.fg{display:flex;flex-direction:column;gap:4px}
.fg label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.fg input,.fg select,.fg textarea{padding:9px 10px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit;font-size:13px}
.fg textarea{min-height:70px;resize:vertical}
.row{display:flex;gap:10px;flex-wrap:wrap}.row .fg{flex:1;min-width:160px}
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px;display:flex;gap:8px;align-items:center}
.notice.ok{color:var(--ok);border-color:rgba(74,222,128,.35);background:rgba(74,222,128,.08)}
.notice.err{color:var(--bad);border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
.actions{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.actions form{display:inline-flex;gap:6px;align-items:center;margin:0}
.actions select{padding:6px 8px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font-size:12px}
@media(max-width:700px){.fbar,.row{flex-direction:column;align-items:stretch}}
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
            <a href="../log/"><span class="ic"><?= icon('log') ?></span><span class="label">Log Aktivitas</span></a>
      <div class="nav-group">Keuangan</div>
      <a href="../pembayaran/"><span class="ic"><?= icon('card') ?></span><span class="label">Pembayaran</span><?php if($payPending>0): ?><span class="tag"><?= $payPending ?></span><?php endif; ?></a>
      <a class="on" href="./"><span class="ic"><?= icon('alert') ?></span><span class="label">Denda</span></a>
      <a href="../pembatalan/"><span class="ic"><?= icon('refund') ?></span><span class="label">Pembatalan &amp; Refund</span><?php if($refundReq>0): ?><span class="tag"><?= $refundReq ?></span><?php endif; ?></a>
      <?php if($super): ?><a href="../laporan/"><span class="ic"><?= icon('chart') ?></span><span class="label">Laporan Keuangan</span></a>
      <div class="nav-group">Pengelolaan</div>
      <a href="../kamar/tipe.php"><span class="ic"><?= icon('money') ?></span><span class="label">Tarif &amp; Tipe Kamar</span></a>
      <a href="../pengaturan/konten.php"><span class="ic"><?= icon('globe') ?></span><span class="label">Konten Website</span></a>
      <a href="../pengaturan/"><span class="ic"><?= icon('settings') ?></span><span class="label">Pengaturan Sistem</span></a><?php endif; ?>
    </nav>
    <div class="side-foot"><span class="dot"></span><span class="label"><?= e(dmy($today)) ?> · <?= e($now) ?> WIB</span></div>
  </aside>

  <div class="main">
    <header class="top glass">
      <button class="ibtn menu-btn" id="menuBtn" type="button" aria-label="Menu" aria-expanded="false"><?= icon('menu') ?></button>
      <label class="search"><?= icon('search','icon sm') ?><input form="filterForm" name="q" value="<?= e($q) ?>" placeholder="Cari ID denda, pesanan, tamu, kamar, jenis…" aria-label="Cari denda"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
</header>

    <section class="page">
      <div class="ph hero">
        <div><h1>Manajemen Denda</h1><p>Pencatatan dan pengelolaan denda pemesanan. Status: <b>Unpaid</b> (belum dibayar), <b>Paid</b> (lunas), <b>Waived</b> (dibebaskan).<?= $super?'':' Pembebasan (waive) dan hapus data khusus Super Admin.' ?></p></div>
        <div class="ph-act"><a class="btn ghost" href="../">Dashboard</a></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Total nominal denda <span><?= icon('alert','icon sm') ?></span></div><div class="val" style="font-size:22px"><?= e(rp($sum['total']??0)) ?></div><div class="note"><?= (int)($sum['cnt']??0) ?> kasus tercatat</div></div>
        <div class="card glass stat"><div class="lbl">Belum dibayar (Unpaid) <span><?= icon('money','icon sm') ?></span></div><div class="val" style="font-size:22px;color:var(--warn)"><?= e(rp($sum['unpaid']??0)) ?></div><div class="note"><?= (int)($sum['cnt_unpaid']??0) ?> kasus</div></div>
        <div class="card glass stat"><div class="lbl">Lunas (Paid) <span><?= icon('check','icon sm') ?></span></div><div class="val" style="font-size:22px;color:var(--ok)"><?= e(rp($sum['paid']??0)) ?></div><div class="note"><?= (int)($sum['cnt_paid']??0) ?> kasus</div></div>
        <div class="card glass stat"><div class="lbl">Dibebaskan (Waived) <span><?= icon($super?'crown':'shield','icon sm') ?></span></div><div class="val" style="font-size:22px;color:var(--info)"><?= e(rp($sum['waived']??0)) ?></div><div class="note"><?= (int)($sum['cnt_waived']??0) ?> kasus</div></div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Catat denda baru</h2><div class="sub">Simpan ke data denda pemesanan</div></div></div>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">
          <div class="row">
            <div class="fg" style="min-width:260px"><label>Pemesanan / Tamu</label><select name="id_pemesanan" required>
              <option value="">Pilih pemesanan…</option>
              <?php foreach($pesananOpt as $po): ?><option value="<?= e($po['id_pemesanan']) ?>"><?= e($po['id_pemesanan']) ?> — <?= e($po['tamu']) ?><?= $po['kamar']?' (Kamar #'.e($po['kamar']).')':'' ?> · <?= e($po['status_pesanan']) ?></option><?php endforeach; ?>
            </select></div>
            <div class="fg"><label>Jenis denda</label><input name="jenis_denda" maxlength="50" placeholder="mis. Late Check-out, Kerusakan, Kunci Hilang" required></div>
          </div>
          <div class="row">
            <div class="fg"><label>Nominal (Rp)</label><input type="number" name="nominal_denda" min="1" step="1" placeholder="0" required></div>
            <div class="fg"><label>Tanggal denda</label><input type="date" name="tgl_denda" value="<?= e($today) ?>" required></div>
            <div class="fg"><label>Status awal</label><select name="status_denda">
              <option value="Unpaid">Unpaid (belum dibayar)</option>
              <option value="Paid">Paid (lunas)</option>
              <?php if($super): ?><option value="Waived">Waived (dibebaskan)</option><?php endif; ?>
            </select></div>
          </div>
          <div class="fg"><label>Keterangan (opsional)</label><textarea name="keterangan" placeholder="Catatan/detail denda…"></textarea></div>
          <button class="btn" type="submit"><?= icon('plus','icon sm') ?> Simpan denda</button>
        </form>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Daftar denda</h2><div class="sub"><?= count($rows) ?> data ditampilkan (maks 300)</div></div></div>
        <form id="filterForm" method="get" class="fbar" style="margin-bottom:12px">
          <div class="fg"><label>Status</label><select name="status">
            <option value="all" <?= $statusF==='all'?'selected':'' ?>>Semua</option>
            <option value="Unpaid" <?= $statusF==='Unpaid'?'selected':'' ?>>Unpaid</option>
            <option value="Paid" <?= $statusF==='Paid'?'selected':'' ?>>Paid</option>
            <option value="Waived" <?= $statusF==='Waived'?'selected':'' ?>>Waived</option>
          </select></div>
          <div class="fg"><label>&nbsp;</label><button class="btn" type="submit"><?= icon('filter','icon sm') ?> Terapkan</button></div>
        </form>
        <div class="tw"><table><thead><tr><th>ID / Tanggal</th><th>Pemesanan & Tamu</th><th>Jenis & Keterangan</th><th>Nominal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
          <?php if(!$rows): ?><tr><td colspan="6" class="empty">Tidak ada data denda.</td></tr><?php endif; foreach($rows as $r): ?>
          <tr>
            <td><b><?= e($r['id_denda']) ?></b><small><?= e(dmy($r['tgl_denda'])) ?></small></td>
            <td><?= e($r['id_pemesanan']) ?><small><?= e($r['tamu']) ?><?= $r['nomor_kamar']?' · Kamar #'.e($r['nomor_kamar']):'' ?> · <?= e($r['status_pesanan']) ?></small></td>
            <td><b><?= e($r['jenis_denda']) ?></b><?php if(!empty($r['keterangan'])): ?><small style="white-space:pre-wrap"><?= e(mb_strimwidth((string)$r['keterangan'],0,140,'…')) ?></small><?php endif; ?><small>Oleh: <?= e($r['admin_nama'] ?: '-') ?></small></td>
            <td><?= e(rp($r['nominal_denda'])) ?></td>
            <td><span class="pill <?= stPill($r['status_denda']) ?>"><?= e($r['status_denda']) ?></span></td>
            <td><div class="actions">
              <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="status">
                <input type="hidden" name="id_denda" value="<?= e($r['id_denda']) ?>">
                <select name="status_denda" aria-label="Ubah status">
                  <option value="Unpaid" <?= $r['status_denda']==='Unpaid'?'selected':'' ?>>Unpaid</option>
                  <option value="Paid" <?= $r['status_denda']==='Paid'?'selected':'' ?>>Paid</option>
                  <?php if($super): ?><option value="Waived" <?= $r['status_denda']==='Waived'?'selected':'' ?>>Waived</option><?php endif; ?>
                </select>
                <button class="btn sm" type="submit">Simpan</button>
              </form>
              <?php if($super): ?><form method="post" onsubmit="return confirm('Hapus denda ini?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id_denda" value="<?= e($r['id_denda']) ?>"><button class="btn ghost sm" type="submit" title="Hapus"><?= icon('trash','icon sm') ?></button></form><?php endif; ?>
            </div></td>
          </tr>
          <?php endforeach; ?>
        </tbody></table></div>
      </div>
    </section>
  </div>
</div>
<script src="<?= asset('js/dashboard.js') ?>"></script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../../includes/lenis.php'; ?>
</body>
</html>
