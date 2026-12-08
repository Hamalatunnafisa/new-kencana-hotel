<?php
require_once __DIR__ . '/../../config/app.php';
admin_login_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');
$now = date('H:i');

if (!function_exists('rp')) { function rp($n){ return 'Rp'.number_format((float)$n,0,',','.'); } }
if (!function_exists('initials')) { function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; } }
if (!function_exists('shortName')) { function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); } }
if (!function_exists('dmy')) { function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; } }
if (!function_exists('stClass')) { function stClass($st){ return ['Pending'=>'p-warn','Confirmed'=>'p-info','Checked-in'=>'p-ok','Completed'=>'p-mute','Cancelled'=>'p-bad'][$st] ?? 'p-mute'; } }

$msg = '';$err='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { $err = 'Sesi kedaluwarsa, silakan muat ulang.'; }
  else {
    $act = $_POST['action'] ?? ''; $id = $_POST['id_pemesanan'] ?? '';
    try {
      if ($act === 'checkin' && $id) {
        $pdo->beginTransaction();
        $st = $pdo->prepare("UPDATE tb_pemesanan SET status_pesanan='Checked-in' WHERE id_pemesanan=? AND status_pesanan IN ('Pending','Confirmed')");
        $st->execute([$id]);
        if ($st->rowCount()) {
          // auto-assign kamar jika belum ditetapkan
          $ps = $pdo->prepare("SELECT tgl_checkin,tgl_checkout FROM tb_pemesanan WHERE id_pemesanan=? LIMIT 1");
          $ps->execute([$id]); $pinfo = $ps->fetch();
          if ($pinfo) {
            $ds = $pdo->prepare("SELECT id_detail,id_tipe FROM tb_detail_pemesanan WHERE id_pemesanan=? AND (id_kamar IS NULL OR id_kamar='') ORDER BY id_detail");
            $ds->execute([$id]);
            foreach ($ds->fetchAll() as $d) {
              $ks = $pdo->prepare("SELECT k.id_kamar FROM tb_kamar k
                WHERE k.id_tipe=? AND k.status_kamar!='Maintenance'
                AND NOT EXISTS (
                  SELECT 1 FROM tb_detail_pemesanan dx JOIN tb_pemesanan px ON px.id_pemesanan=dx.id_pemesanan
                  WHERE dx.id_kamar=k.id_kamar AND px.status_pesanan IN ('Pending','Confirmed','Checked-in')
                    AND NOT (px.tgl_checkout <= ? OR px.tgl_checkin >= ?)
                )
                ORDER BY k.lantai, CAST(k.nomor_kamar AS UNSIGNED), k.nomor_kamar LIMIT 1");
              $ks->execute([$d['id_tipe'], $pinfo['tgl_checkin'], $pinfo['tgl_checkout']]);
              $kmr = $ks->fetch();
              if ($kmr) { $pdo->prepare("UPDATE tb_detail_pemesanan SET id_kamar=? WHERE id_detail=?")->execute([$kmr['id_kamar'],$d['id_detail']]); }
            }
          }
          $km = $pdo->prepare("SELECT k.id_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=?");
          $km->execute([$id]);
          foreach ($km->fetchAll() as $k) { $pdo->prepare("UPDATE tb_kamar SET status_kamar='Occupied' WHERE id_kamar=? AND status_kamar!='Maintenance'")->execute([$k['id_kamar']]); }
          $pdo->commit(); $msg = "Check-in berhasil untuk $id. Kamar ditetapkan/ditandai terisi.";
          try{ $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin,aksi,nama_tabel,id_data,keterangan,waktu) VALUES (?,?,?,?,?,NOW())")->execute([$adm['id'],'CHECKIN','tb_pemesanan',$id,'Check-in pemesanan '.$id]); }catch(Throwable $e){}
        } else { $pdo->rollBack(); $err = "Data tidak dapat diproses."; }
      } elseif ($act === 'checkout' && $id) {
        $pdo->beginTransaction();
        $st = $pdo->prepare("UPDATE tb_pemesanan SET status_pesanan='Completed' WHERE id_pemesanan=? AND status_pesanan='Checked-in'");
        $st->execute([$id]);
        if ($st->rowCount()) {
          $km = $pdo->prepare("SELECT k.id_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=?");
          $km->execute([$id]);
          foreach ($km->fetchAll() as $k) { $pdo->prepare("UPDATE tb_kamar SET status_kamar='Available' WHERE id_kamar=?")->execute([$k['id_kamar']]); }
          $pdo->commit(); $msg = "Check-out berhasil untuk $id.";
          try{ $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin,aksi,nama_tabel,id_data,keterangan,waktu) VALUES (?,?,?,?,?,NOW())")->execute([$adm['id'],'CHECKOUT','tb_pemesanan',$id,'Check-out pemesanan '.$id]); }catch(Throwable $e){}
        } else { $pdo->rollBack(); $err = "Data tidak dapat diproses."; }
      }
    } catch (Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); $err = 'Gagal memproses data.'; }
  }
}

// Lists
$ciDue = $pdo->prepare("SELECT p.id_pemesanan, p.status_pesanan, p.tgl_checkin, p.tgl_checkout, p.sumber,
  t.nama AS tamu, t.no_identitas,
  (SELECT k.nomor_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nomor_kamar,
  (SELECT k.status_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS status_kamar,
  (SELECT kk.nama_kategori FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nama_kategori,
  (SELECT tk.jenis_tempat_tidur FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS jenis_tempat_tidur
  FROM tb_pemesanan p
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  WHERE p.tgl_checkin=? AND p.status_pesanan IN ('Pending','Confirmed')
  ORDER BY (p.status_pesanan='Confirmed') DESC, p.id_pemesanan");
$ciDue->execute([$today]); $ciDue = $ciDue->fetchAll();

$ciDone = $pdo->prepare("SELECT p.id_pemesanan, p.status_pesanan, t.nama AS tamu,
  (SELECT k.nomor_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nomor_kamar,
  (SELECT kk.nama_kategori FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nama_kategori
  FROM tb_pemesanan p
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  WHERE p.tgl_checkin=? AND p.status_pesanan='Checked-in'
  ORDER BY p.id_pemesanan DESC");
$ciDone->execute([$today]); $ciDone = $ciDone->fetchAll();

$coDue = $pdo->prepare("SELECT p.id_pemesanan, p.status_pesanan, p.tgl_checkout, t.nama AS tamu,
  (SELECT k.nomor_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nomor_kamar,
  (SELECT kk.nama_kategori FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nama_kategori,
  COALESCE((SELECT SUM(nominal_denda) FROM tb_denda dn WHERE dn.id_pemesanan=p.id_pemesanan AND dn.status_denda='Unpaid'),0) AS denda
  FROM tb_pemesanan p
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  WHERE p.tgl_checkout<=? AND p.status_pesanan='Checked-in'
  ORDER BY p.tgl_checkout, p.id_pemesanan");
$coDue->execute([$today]); $coDue = $coDue->fetchAll();

$coDone = $pdo->prepare("SELECT p.id_pemesanan, t.nama AS tamu,
  (SELECT k.nomor_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nomor_kamar,
  COALESCE((SELECT SUM(nominal_denda) FROM tb_denda dn WHERE dn.id_pemesanan=p.id_pemesanan),0) AS denda
  FROM tb_pemesanan p
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  WHERE p.tgl_checkout=? AND p.status_pesanan='Completed'
  ORDER BY p.id_pemesanan DESC
  LIMIT 10");
$coDone->execute([$today]); $coDone = $coDone->fetchAll();

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];
$ini = initials($adm['nama']); $nmShort = shortName($adm['nama']);
$roleLabel = $adm['peran']; $roleKey = $super ? 'super' : 'staff';
$selId = $_GET['id'] ?? ($ciDue[0]['id_pemesanan'] ?? '');
$sel = null; foreach($ciDue as $r){ if($r['id_pemesanan']===$selId){ $sel=$r; break; } }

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
    'in'=>'<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>',
    'out'=>'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
    'bag'=>'<rect x="4" y="7" width="16" height="13" rx="2"/><path d="M9 7V5a3 3 0 0 1 6 0v2"/><path d="M9 12v4M15 12v4"/>',
    'door'=>'<path d="M5 3h10a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5z"/><path d="M13 12h.01"/><path d="M17 5h2v14h-2"/>',
    'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
    'check'=>'<path d="M20 6 9 17l-5-5"/>',
    'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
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
<title>Check-in / Check-out · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.split{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1fr);gap:16px;align-items:start}
@media(max-width:1100px){.split{grid-template-columns:1fr}}
.sel-row{background:rgba(127,166,255,.12)}
.sel-row td{border-bottom-color:rgba(127,166,255,.2)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
@media(max-width:640px){.form-grid{grid-template-columns:1fr}}
.field{display:flex;flex-direction:column;gap:6px}
.field label{font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--muted);font-weight:600}
.field .box{padding:10px 12px;border-radius:8px;background:var(--glass);border:1px solid var(--glass-border);color:var(--text);min-height:42px;display:flex;align-items:center}
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px}
.notice.ok{color:var(--ok);border-color:rgba(74,222,128,.35);background:rgba(74,222,128,.08)}
.notice.err{color:var(--bad);border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
.kv{display:grid;grid-template-columns:1fr auto;gap:6px 12px;font-size:13px}.kv .k{color:var(--muted)}.kv .v{text-align:right;font-weight:600}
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
      <a href="./"><span class="ic"><?= icon('booking') ?></span><span class="label">Pemesanan</span></a>
      <a class="on" href="checkin.php"><span class="ic"><?= icon('key') ?></span><span class="label">Check-in / Check-out</span></a>
      <a href="../kamar/"><span class="ic"><?= icon('bed') ?></span><span class="label">Status Kamar</span></a>
      <a href="../kritik/"><span class="ic"><?= icon('msg') ?></span><span class="label">Kritik &amp; Saran</span></a>
      <a href="../log/"><span class="ic"><?= icon('log') ?></span><span class="label">Log Aktivitas</span></a>
      <div class="nav-group">Keuangan</div>
      <a href="../pembayaran/"><span class="ic"><?= icon('card') ?></span><span class="label">Pembayaran</span><?php if($payPending>0): ?><span class="tag"><?= $payPending ?></span><?php endif; ?></a>
      <a href="../denda/"><span class="ic"><?= icon('alert') ?></span><span class="label">Denda</span></a>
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
      <label class="search"><?= icon('search','icon sm') ?><input placeholder="Cari pesanan, tamu, kamar…" aria-label="Cari"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
</header>

    <section class="page">
      <div class="ph hero">
        <div><h1>Check-in / Check-out Tamu</h1><p>Kelola kedatangan dan keberangkatan berdasarkan <b>tb_pemesanan</b>, <b>tb_tamu</b>, <b>tb_detail_pemesanan</b>, dan <b>tb_kamar</b>. <?= e(dmy($today)) ?></p></div>
        <div class="ph-act"><a class="btn ghost" href="./">Daftar Pemesanan</a><a class="btn" href="../">Dashboard</a></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>
      <?php $overdueCount = count(array_filter($coDue, fn($r)=>($r['tgl_checkout'] ?? '') < $today)); if($overdueCount > 0): ?>
        <div class="notice glass" style="color:#fbbf24;border-color:rgba(251,191,36,.35);background:rgba(251,191,36,.08)"><?= icon('alert','icon sm') ?> Ada <b><?= $overdueCount ?></b> tamu lewat tanggal check-out dan masih berstatus Checked-in. Silakan proses check-out di bagian “Daftar Check-out”.</div>
      <?php endif; ?>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Tamu masuk hari ini <span><?= icon('in','icon sm') ?></span></div><div class="val"><?= count($ciDue)+count($ciDone) ?> <small>reservasi</small></div><div class="note"><?= count($ciDone) ?> selesai · <?= count($ciDue) ?> menunggu</div></div>
        <div class="card glass stat"><div class="lbl">Tamu keluar hari ini <span><?= icon('out','icon sm') ?></span></div><div class="val"><?= count($coDue)+count($coDone) ?> <small>kamar</small></div><div class="note"><?= count($coDone) ?> selesai · <?= count($coDue) ?> proses</div></div>
        <div class="card glass stat"><div class="lbl">Antrean check-in <span><?= icon('bag','icon sm') ?></span></div><div class="val"><?= count($ciDue) ?> <small>tamu</small></div><div class="note">Status Pending / Confirmed</div></div>
        <div class="card glass stat"><div class="lbl">Siap check-out <span><?= icon('door','icon sm') ?></span></div><div class="val"><?= count($coDue) ?> <small>tamu</small></div><div class="note">Status Checked-in, checkout ≤ hari ini</div></div>
      </div>

      <div class="split">
        <div class="page" style="gap:16px">
          <div class="card glass">
            <div class="card-h"><div><h2>Antrean Check-in Hari Ini</h2><div class="sub">Tamu dengan tgl_checkin = <?= e(dmy($today)) ?> (Pending/Confirmed)</div></div><span class="pill p-info"><?= count($ciDue) ?> menunggu</span></div>
            <div class="tw"><table><thead><tr><th>Kode / Tamu</th><th>Kamar</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
              <?php if(!$ciDue): ?><tr><td colspan="5" class="empty">Tidak ada antrean check-in.</td></tr><?php endif; foreach($ciDue as $r): $isSel=$r['id_pemesanan']===$selId; ?>
              <tr class="<?= $isSel?'sel-row':'' ?>">
                <td><b><?= e($r['id_pemesanan']) ?></b><small><?= e($r['tamu']) ?></small></td>
                <td><?= $r['nomor_kamar']?'<b>#'.e($r['nomor_kamar']).'</b><small>'.e(trim(($r['nama_kategori']??'').' '.($r['jenis_tempat_tidur']??''))).'</small>':'<span class="muted">Belum assign</span>' ?></td>
                <td><?= e(dmy($r['tgl_checkin'])) ?><small>s/d <?= e(dmy($r['tgl_checkout'])) ?></small></td>
                <td><span class="pill <?= stClass($r['status_pesanan']) ?>"><?= e($r['status_pesanan']) ?></span></td>
                <td><a class="btn ghost sm" href="?id=<?= urlencode($r['id_pemesanan']) ?>">Pilih</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody></table></div>
          </div>

          <div class="card glass">
            <div class="card-h"><div><h2>Sudah Check-in (Hari Ini)</h2><div class="sub">Berhasil diproses hari ini</div></div><span class="pill p-ok"><?= count($ciDone) ?> tamu</span></div>
            <div class="tw"><table><thead><tr><th>Kode</th><th>Tamu</th><th>Kamar</th><th>Status</th></tr></thead><tbody>
              <?php if(!$ciDone): ?><tr><td colspan="4" class="empty">Belum ada.</td></tr><?php endif; foreach($ciDone as $r): ?>
              <tr><td><b><?= e($r['id_pemesanan']) ?></b></td><td><?= e($r['tamu']) ?></td><td><?= $r['nomor_kamar']?'#'.e($r['nomor_kamar']).' <small>'.e($r['nama_kategori']??'').'</small>':'-' ?></td><td><span class="pill p-ok">Checked-in</span></td></tr>
              <?php endforeach; ?>
            </tbody></table></div>
          </div>
        </div>

        <div class="page" style="gap:16px">
          <div class="card glass">
            <div class="card-h"><div><h2>Proses Check-in</h2><div class="sub">Pilih tamu dari antrean lalu konfirmasi</div></div></div>
            <?php if(!$sel): ?>
              <div class="empty">Pilih tamu dari tabel antrean untuk diproses.</div>
            <?php else: ?>
              <div class="form-grid" style="margin-bottom:14px">
                <div class="field"><label>Kode Pemesanan</label><div class="box"><b><?= e($sel['id_pemesanan']) ?></b></div></div>
                <div class="field"><label>Nama Tamu</label><div class="box"><?= e($sel['tamu']) ?></div></div>
                <div class="field"><label>No. Identitas</label><div class="box"><?= e($sel['no_identitas'] ?? '-') ?></div></div>
                <div class="field"><label>Sumber</label><div class="box"><?= e($sel['sumber']) ?></div></div>
                <div class="field"><label>Kamar</label><div class="box" style="display:flex;align-items:center;gap:10px">
                  <?php
                    $rk = '';
                    $nk = strtolower((string)($sel['nama_kategori'] ?? ''));
                    if (strpos($nk,'deluxe')!==false) $rk='assets/img/kamar/deluxe.jpeg';
                    elseif (strpos($nk,'smart')!==false) $rk='assets/img/kamar/smart.jpeg';
                    elseif (strpos($nk,'superior')!==false) $rk='assets/img/kamar/superior.jpeg';
                    if ($rk): ?><img src="<?= e(BASE_URL.'/'.$rk) ?>" alt="Foto kamar" style="width:72px;height:54px;object-fit:cover;object-position:center 68%;border-radius:6px;border:1px solid var(--line);flex-shrink:0"><?php endif; ?>
                  <span><?= $sel['nomor_kamar'] ? '#'.e($sel['nomor_kamar']).' • '.e(trim(($sel['nama_kategori']??'').' '.($sel['jenis_tempat_tidur']??''))) : 'Belum ditetapkan' ?></span>
                </div></div>
                <div class="field"><label>Periode Menginap</label><div class="box"><?= e(dmy($sel['tgl_checkin'])) ?> → <?= e(dmy($sel['tgl_checkout'])) ?></div></div>
              </div>
              <div class="card glass" style="padding:14px;margin-bottom:14px;background:var(--glass2)">
                <h2 style="font-size:14px;margin-bottom:8px">Checklist</h2>
                <ul class="tasks" style="margin:0">
                  <li><span class="em"><?= icon('booking') ?></span><div class="txt"><b>Verifikasi identitas tamu</b><span>Pastikan data identitas sesuai (tb_tamu)</span></div></li>
                  <li><span class="em"><?= icon('key') ?></span><div class="txt"><b>Penyerahan kunci kamar</b><span>Kamar <?= $sel['nomor_kamar']?'#'.e($sel['nomor_kamar']):'-' ?> (<?= e($sel['status_kamar'] ?? '-') ?>)</span></div></li>
                  <li><span class="em"><?= icon('check') ?></span><div class="txt"><b>Konfirmasi check-in</b><span>Status pesanan → Checked-in, kamar → Occupied</span></div></li>
                </ul>
              </div>
              <form method="post" onsubmit="return confirm('Proses check-in untuk <?= e($sel['id_pemesanan']) ?>?');" style="display:flex;gap:10px;flex-wrap:wrap">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="checkin">
                <input type="hidden" name="id_pemesanan" value="<?= e($sel['id_pemesanan']) ?>">
                <button class="btn" type="submit"><?= icon('check','icon sm') ?> Konfirmasi Check-in</button>
                <a class="btn ghost" href="checkin.php">Batal</a>
              </form>
            <?php endif; ?>
          </div>

          <div class="card glass">
            <div class="card-h"><div><h2>Daftar Check-out</h2><div class="sub">Tamu Checked-in dengan tgl_checkout ≤ hari ini</div></div><span class="pill p-warn"><?= count($coDue) ?> proses</span></div>
            <div class="tw"><table><thead><tr><th>Kode / Tamu</th><th>Kamar</th><th>Denda</th><th>Aksi</th></tr></thead><tbody>
              <?php if(!$coDue): ?><tr><td colspan="4" class="empty">Tidak ada tamu untuk check-out.</td></tr><?php endif; foreach($coDue as $r): $over = ($r['tgl_checkout'] ?? '') < $today; ?>
              <tr style="<?= $over ? 'background:rgba(251,191,36,.08)' : '' ?>">
                <td>
                  <b><?= e($r['id_pemesanan']) ?></b><small><?= e($r['tamu']) ?></small>
                  <?php if($over): ?><div><span class="pill p-warn" style="margin-top:4px">Lewat checkout</span></div><?php endif; ?>
                </td>
                <td><?= $r['nomor_kamar']?'#'.e($r['nomor_kamar']).'<small>'.e($r['nama_kategori']??'').'</small>':'-' ?><small>CO: <?= e(dmy($r['tgl_checkout'] ?? '')) ?></small></td>
                <td><?= (int)$r['denda']>0 ? '<span class="pill p-bad">'.e(rp($r['denda'])).'</span>' : '<span class="pill p-ok">Nihil</span>' ?></td>
                <td>
                  <form method="post" onsubmit="return confirm('Proses check-out untuk <?= e($r['id_pemesanan']) ?>?');">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="checkout">
                    <input type="hidden" name="id_pemesanan" value="<?= e($r['id_pemesanan']) ?>">
                    <button class="btn sm" type="submit" style="white-space:nowrap"><?= icon('out','icon sm') ?> Check-out</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody></table></div>
            <?php if($coDone): ?>
              <div style="margin-top:14px;padding-top:12px;border-top:1px solid var(--line)">
                <div class="sub" style="margin-bottom:8px">Selesai check-out hari ini</div>
                <div class="kv">
                  <?php foreach($coDone as $r): ?>
                    <div class="k"><?= e($r['id_pemesanan']) ?> · <?= e($r['tamu']) ?> <?= $r['nomor_kamar']?'(#'.e($r['nomor_kamar']).')':'' ?></div>
                    <div class="v"><?= (int)$r['denda']>0?e(rp($r['denda'])):'Selesai' ?></div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
  </div>
</div>
<script src="<?= asset('js/dashboard.js') ?>"></script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../../includes/lenis.php'; ?>
</body>
</html>
