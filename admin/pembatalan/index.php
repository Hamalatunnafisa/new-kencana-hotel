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
        $tgl = $_POST['tgl_pengajuan'] ?? $today;
        $alasan = trim($_POST['alasan'] ?? '');
        $bank = trim($_POST['nama_bank'] ?? '');
        $rek = trim($_POST['no_rekening'] ?? '');
        $an = trim($_POST['atas_nama'] ?? '');
        if ($id_p === '') { $err = 'Pemesanan wajib dipilih.'; }
        else {
          $stP = $pdo->prepare("SELECT id_pemesanan, status_pesanan FROM tb_pemesanan WHERE id_pemesanan=? LIMIT 1");
          $stP->execute([$id_p]);
          $pes = $stP->fetch();
          if (!$pes) {
            $err = 'Pemesanan tidak ditemukan.';
          } elseif (in_array($pes['status_pesanan'], ['Checked-in', 'Completed', 'Cancelled'], true)) {
            $err = 'Pembatalan/refund tidak dapat diajukan untuk pesanan dengan status ' . $pes['status_pesanan'] . '.';
          } else {
            $id = gen_id($pdo, 'tb_pembatalan', 'id_pembatalan', 'BTL-', 3);
            $pdo->prepare("INSERT INTO tb_pembatalan (id_pembatalan,id_pemesanan,id_admin,tgl_pengajuan,alasan,status_pembatalan,nama_bank,no_rekening,atas_nama) VALUES (?,?,?,?,?,'Requested',?,?,?)")
                ->execute([$id, $id_p, $adm['id'], $tgl, $alasan !== '' ? $alasan : null, $bank !== '' ? $bank : null, $rek !== '' ? $rek : null, $an !== '' ? $an : null]);
            $msg = "Pengajuan pembatalan $id berhasil dicatat (Requested).";
          }
        }
      } elseif ($act === 'update') {
        $id = $_POST['id_pembatalan'] ?? '';
        $status = $_POST['status_pembatalan'] ?? '';
        $allowed = ['Requested','Approved','Rejected','Completed'];
        if (!in_array($status,$allowed,true)) { $err='Status tidak valid.'; }
        elseif (!$super && in_array($status,['Approved','Rejected','Completed'],true)) { $err='Hanya Super Admin yang dapat menyetujui/menolak/menyelesaikan refund.'; }
        else {
          $persen = $_POST['persen_refund'] !== '' ? (int)$_POST['persen_refund'] : null;
          $nom = $_POST['nominal_refund'] !== '' ? (int)$_POST['nominal_refund'] : null;
          $bank = trim($_POST['nama_bank'] ?? '');
          $rek = trim($_POST['no_rekening'] ?? '');
          $an = trim($_POST['atas_nama'] ?? '');
          $tglProses = null;
          if (in_array($status,['Approved','Rejected','Completed'],true)) $tglProses = date('Y-m-d H:i:s');

          $pdo->beginTransaction();
          $stB = $pdo->prepare("SELECT b.id_pembatalan, b.id_pemesanan, p.status_pesanan FROM tb_pembatalan b JOIN tb_pemesanan p ON p.id_pemesanan=b.id_pemesanan WHERE b.id_pembatalan=? LIMIT 1 FOR UPDATE");
          $stB->execute([$id]);
          $btl = $stB->fetch();
          if (!$btl) { $pdo->rollBack(); $err='Data pembatalan tidak ditemukan.'; }
          else {
            $idPesanan = $btl['id_pemesanan'];
            $stPesanan = $btl['status_pesanan'];

            if (in_array($status, ['Approved', 'Completed'], true) && in_array($stPesanan, ['Checked-in', 'Completed'], true)) {
              $pdo->rollBack();
              $err = 'Refund tidak dapat disetujui karena pesanan sudah ' . strtolower($stPesanan === 'Checked-in' ? 'check-in' : 'selesai') . '. Batalkan/selesaikan proses menginap terlebih dahulu sesuai kebijakan.';
            } else {
              $stPay = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM tb_pembayaran WHERE id_pemesanan=? AND status_bayar='Success'");
              $stPay->execute([$idPesanan]);
              $totalDibayar = (int)$stPay->fetchColumn();
              if ($nom !== null && $nom < 0) {
                $pdo->rollBack();
                $err = 'Nominal refund tidak valid.';
              } elseif ($nom !== null && $nom > $totalDibayar) {
                $pdo->rollBack();
                $err = 'Nominal refund melebihi total pembayaran sukses (Rp ' . number_format($totalDibayar, 0, ',', '.') . ').';
              } else {
                $pdo->prepare("UPDATE tb_pembatalan SET id_admin=?, status_pembatalan=?, persen_refund=?, nominal_refund=?, nama_bank=?, no_rekening=?, atas_nama=?, tgl_proses=? WHERE id_pembatalan=?")
                    ->execute([$adm['id'], $status, $persen, $nom, $bank !== '' ? $bank : null, $rek !== '' ? $rek : null, $an !== '' ? $an : null, $tglProses, $id]);

                $sinkron = '';
                if (in_array($status, ['Approved', 'Completed'], true)) {
                  if (in_array($stPesanan, ['Pending', 'Confirmed'], true)) {
                    $pdo->prepare("UPDATE tb_pemesanan SET status_pesanan='Cancelled' WHERE id_pemesanan=? AND status_pesanan IN ('Pending','Confirmed')")
                        ->execute([$idPesanan]);
                    $km = $pdo->prepare("SELECT DISTINCT id_kamar FROM tb_detail_pemesanan WHERE id_pemesanan=? AND id_kamar IS NOT NULL");
                    $km->execute([$idPesanan]);
                    foreach ($km->fetchAll() as $k) {
                      $idKamar = $k['id_kamar'];
                      $cek = $pdo->prepare("SELECT COUNT(*) FROM tb_detail_pemesanan d JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan WHERE d.id_kamar=? AND p.id_pemesanan<>? AND p.status_pesanan IN ('Pending','Confirmed','Checked-in')");
                      $cek->execute([$idKamar, $idPesanan]);
                      if ((int)$cek->fetchColumn() === 0) {
                        $pdo->prepare("UPDATE tb_kamar SET status_kamar='Available' WHERE id_kamar=? AND status_kamar<>'Maintenance'")->execute([$idKamar]);
                      }
                    }
                    $sinkron = ' Status pesanan disinkronkan ke Cancelled dan kamar terkait dilepas.';
                  } elseif ($stPesanan === 'Cancelled') {
                    $sinkron = ' Status pesanan sudah Cancelled.';
                  }
                } elseif ($status === 'Rejected') {
                  $sinkron = ' Status pesanan tidak diubah karena pembatalan ditolak.';
                } elseif ($status === 'Requested') {
                  $sinkron = ' Status pembatalan dikembalikan ke Requested.';
                }

                $pdo->commit();
                $msg = "Data pembatalan $id diperbarui." . $sinkron;
              }
            }
          }
        }
      } elseif ($act === 'delete') {
        if (!$super) { $err='Hanya Super Admin yang dapat menghapus data pembatalan.'; }
        else {
          $id = $_POST['id_pembatalan'] ?? '';
          $pdo->prepare("DELETE FROM tb_pembatalan WHERE id_pembatalan=?")->execute([$id]);
          $msg = "Data pembatalan $id dihapus.";
        }
      }
    } catch(Throwable $e){ if($pdo->inTransaction()) $pdo->rollBack(); $err='Gagal memproses data. Pastikan pemesanan valid, belum pernah diajukan pembatalan, dan ID unik.'; }
  }
}

$q = trim($_GET['q'] ?? '');
$statusF = $_GET['status'] ?? 'all';
if (!in_array($statusF,['all','Requested','Approved','Rejected','Completed'],true)) $statusF='all';
$where = "WHERE 1=1"; $params=[];
if ($statusF!=='all'){ $where.=" AND b.status_pembatalan=?"; $params[]=$statusF; }
if ($q!==''){
  $where.=" AND (b.id_pembatalan LIKE ? OR b.id_pemesanan LIKE ? OR t.nama LIKE ? OR b.alasan LIKE ? OR b.no_rekening LIKE ? OR b.atas_nama LIKE ?)";
  $like="%$q%"; array_push($params,$like,$like,$like,$like,$like,$like);
}
$sql = "SELECT b.*, t.nama AS tamu, p.tgl_checkin, p.tgl_checkout, p.status_pesanan,
  v.total_biaya, v.total_dibayar,
  (SELECT km.nomor_kamar FROM tb_detail_pemesanan dp JOIN tb_kamar km ON km.id_kamar=dp.id_kamar WHERE dp.id_pemesanan=b.id_pemesanan ORDER BY dp.id_detail LIMIT 1) AS nomor_kamar,
  a.nama AS admin_nama
  FROM tb_pembatalan b
  JOIN tb_pemesanan p ON p.id_pemesanan=b.id_pemesanan
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  LEFT JOIN v_total_pemesanan v ON v.id_pemesanan=b.id_pemesanan
  LEFT JOIN tb_admin a ON a.id_admin=b.id_admin
  $where
  ORDER BY FIELD(b.status_pembatalan,'Requested','Approved','Completed','Rejected'), b.tgl_pengajuan DESC, b.id_pembatalan DESC
  LIMIT 300";
$st=$pdo->prepare($sql); $st->execute($params); $rows=$st->fetchAll();

$sum = $pdo->query("SELECT
  COUNT(*) cnt,
  COALESCE(SUM(nominal_refund),0) total_refund,
  SUM(CASE WHEN status_pembatalan='Requested' THEN 1 ELSE 0 END) req,
  SUM(CASE WHEN status_pembatalan='Approved' THEN 1 ELSE 0 END) apr,
  SUM(CASE WHEN status_pembatalan='Completed' THEN 1 ELSE 0 END) cmp,
  SUM(CASE WHEN status_pembatalan='Rejected' THEN 1 ELSE 0 END) rej,
  COALESCE(SUM(CASE WHEN status_pembatalan='Requested' THEN nominal_refund ELSE 0 END),0) req_nom,
  COALESCE(SUM(CASE WHEN status_pembatalan IN ('Approved','Completed') THEN nominal_refund ELSE 0 END),0) out_nom
  FROM tb_pembatalan")->fetch();

$pesananOpt = $pdo->query("SELECT p.id_pemesanan, t.nama AS tamu, p.status_pesanan, p.tgl_checkin,
  v.total_dibayar, v.total_biaya,
  (SELECT km.nomor_kamar FROM tb_detail_pemesanan dp JOIN tb_kamar km ON km.id_kamar=dp.id_kamar WHERE dp.id_pemesanan=p.id_pemesanan ORDER BY dp.id_detail LIMIT 1) AS kamar
  FROM tb_pemesanan p
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  LEFT JOIN v_total_pemesanan v ON v.id_pemesanan=p.id_pemesanan
  WHERE p.id_pemesanan NOT IN (SELECT id_pemesanan FROM tb_pembatalan)
    AND p.status_pesanan IN ('Pending','Confirmed')
  ORDER BY p.tgl_pesan DESC, p.id_pemesanan DESC LIMIT 200")->fetchAll();

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

if (!function_exists('rp')) { function rp($n){ if($n===null||$n==='') return '-'; return 'Rp'.number_format((float)$n,0,',','.'); } }
if (!function_exists('initials')) { function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; } }
if (!function_exists('shortName')) { function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); } }
if (!function_exists('dmy')) { function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; } }
if (!function_exists('dtm')) { function dtm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y H:i',$t):'-'; } }
if (!function_exists('stPill')) { function stPill($st){ return ['Requested'=>'p-warn','Approved'=>'p-info','Rejected'=>'p-bad','Completed'=>'p-ok'][$st] ?? 'p-mute'; } }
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
    'edit'=>'<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Pembatalan & Refund · <?= e(APP_NAME) ?></title>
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
.row{display:flex;gap:10px;flex-wrap:wrap}.row .fg{flex:1;min-width:150px}
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px;display:flex;gap:8px;align-items:center}
.notice.ok{color:var(--ok);border-color:rgba(74,222,128,.35);background:rgba(74,222,128,.08)}
.notice.err{color:var(--bad);border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
.actions{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.actions form{display:inline-flex;gap:6px;align-items:center;margin:0}
.actions select,.actions input{padding:6px 8px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font-size:12px}
.detail{font-size:12px;color:var(--muted);margin-top:4px}
.editbox{margin-top:8px;padding:10px;border:1px solid var(--line);border-radius:8px;background:var(--glass)}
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
      <a href="../denda/"><span class="ic"><?= icon('alert') ?></span><span class="label">Denda</span></a>
      <a class="on" href="./"><span class="ic"><?= icon('refund') ?></span><span class="label">Pembatalan &amp; Refund</span><?php if($refundReq>0): ?><span class="tag"><?= $refundReq ?></span><?php endif; ?></a>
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
      <label class="search"><?= icon('search','icon sm') ?><input form="filterForm" name="q" value="<?= e($q) ?>" placeholder="Cari ID pembatalan, pesanan, tamu, alasan, rekening…" aria-label="Cari"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
</header>

    <section class="page">
      <div class="ph hero">
        <div><h1>Pembatalan &amp; Refund</h1><p>Pengelolaan pengajuan pembatalan dan pengembalian dana. Status: Requested, Approved, Rejected, Completed.<?= $super?'':' Persetujuan/penolakan/penyelesaian refund khusus Super Admin.' ?></p></div>
        <div class="ph-act"><a class="btn ghost" href="../">Dashboard</a></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Total pengajuan <span><?= icon('refund','icon sm') ?></span></div><div class="val"><?= (int)($sum['cnt']??0) ?> <small>kasus</small></div><div class="note">Nilai refund tercatat: <?= e(rp($sum['total_refund']??0)) ?></div></div>
        <div class="card glass stat"><div class="lbl">Menunggu (Requested) <span><?= icon('alert','icon sm') ?></span></div><div class="val" style="color:var(--warn)"><?= (int)($sum['req']??0) ?> <small>kasus</small></div><div class="note">Nominal tercatat: <?= e(rp($sum['req_nom']??0)) ?></div></div>
        <div class="card glass stat"><div class="lbl">Disetujui/Selesai <span><?= icon('check','icon sm') ?></span></div><div class="val" style="color:var(--ok)"><?= (int)(($sum['apr']??0)+($sum['cmp']??0)) ?> <small>kasus</small></div><div class="note">Refund: <?= e(rp($sum['out_nom']??0)) ?></div></div>
        <div class="card glass stat"><div class="lbl">Ditolak (Rejected) <span><?= icon('shield','icon sm') ?></span></div><div class="val" style="color:var(--bad)"><?= (int)($sum['rej']??0) ?> <small>kasus</small></div><div class="note">Sesuai keputusan</div></div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Ajukan pembatalan baru</h2><div class="sub">Satu pengajuan per pemesanan (sesuai data pembatalan)</div></div></div>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">
          <div class="row">
            <div class="fg" style="min-width:280px"><label>Pemesanan (belum pernah dibatalkan)</label><select name="id_pemesanan" required>
              <option value="">Pilih pemesanan…</option>
              <?php foreach($pesananOpt as $po): ?><option value="<?= e($po['id_pemesanan']) ?>"><?= e($po['id_pemesanan']) ?> — <?= e($po['tamu']) ?><?= $po['kamar']?' (Kamar #'.e($po['kamar']).')':'' ?> · <?= e($po['status_pesanan']) ?> · Dibayar <?= e(rp($po['total_dibayar'])) ?></option><?php endforeach; ?>
            </select></div>
            <div class="fg" style="max-width:200px"><label>Tanggal pengajuan</label><input type="date" name="tgl_pengajuan" value="<?= e($today) ?>" required></div>
          </div>
          <div class="fg"><label>Alasan</label><textarea name="alasan" placeholder="Alasan pembatalan…"></textarea></div>
          <div class="row">
            <div class="fg"><label>Bank / E-Money (tujuan refund)</label>
              <select name="nama_bank">
                <option value="">- Pilih -</option>
                <optgroup label="Bank">
                  <option value="BCA">BCA</option>
                  <option value="BSI">BSI</option>
                  <option value="BRI">BRI</option>
                </optgroup>
                <optgroup label="E-Money">
                  <option value="DANA">DANA</option>
                  <option value="ShopeePay">ShopeePay</option>
                  <option value="OVO">OVO</option>
                </optgroup>
              </select>
            </div>
            <div class="fg"><label>No. rekening / No. akun</label><input name="no_rekening" maxlength="30" placeholder="Nomor rekening atau akun e-money"></div>
            <div class="fg"><label>Atas nama</label><input name="atas_nama" maxlength="100" placeholder="Nama pemilik rekening/akun"></div>
          </div>
          <button class="btn" type="submit"><?= icon('plus','icon sm') ?> Simpan pengajuan</button>
        </form>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Daftar pembatalan & refund</h2><div class="sub"><?= count($rows) ?> data ditampilkan (maks 300)</div></div></div>
        <form id="filterForm" method="get" class="fbar" style="margin-bottom:12px">
          <div class="fg"><label>Status</label><select name="status">
            <option value="all" <?= $statusF==='all'?'selected':'' ?>>Semua</option>
            <option value="Requested" <?= $statusF==='Requested'?'selected':'' ?>>Requested</option>
            <option value="Approved" <?= $statusF==='Approved'?'selected':'' ?>>Approved</option>
            <option value="Completed" <?= $statusF==='Completed'?'selected':'' ?>>Completed</option>
            <option value="Rejected" <?= $statusF==='Rejected'?'selected':'' ?>>Rejected</option>
          </select></div>
          <div class="fg"><label>&nbsp;</label><button class="btn" type="submit"><?= icon('filter','icon sm') ?> Terapkan</button></div>
        </form>
        <div class="tw"><table><thead><tr><th>ID / Pengajuan</th><th>Pemesanan & Tamu</th><th>Alasan & Rekening</th><th>Tagihan / Refund</th><th>Status</th><th>Kelola</th></tr></thead><tbody>
          <?php if(!$rows): ?><tr><td colspan="6" class="empty">Tidak ada data pembatalan.</td></tr><?php endif; foreach($rows as $r): ?>
          <tr>
            <td><b><?= e($r['id_pembatalan']) ?></b><small><?= e(dmy($r['tgl_pengajuan'])) ?></small><?php if($r['tgl_proses']): ?><small>Proses: <?= e(dtm($r['tgl_proses'])) ?></small><?php endif; ?></td>
            <td><?= e($r['id_pemesanan']) ?><small><?= e($r['tamu']) ?><?= $r['nomor_kamar']?' · Kamar #'.e($r['nomor_kamar']):'' ?></small><small><?= e(dmy($r['tgl_checkin'])) ?> → <?= e(dmy($r['tgl_checkout'])) ?> · <?= e($r['status_pesanan']) ?></small></td>
            <td><?php if(!empty($r['alasan'])): ?><div style="white-space:pre-wrap"><?= e(mb_strimwidth((string)$r['alasan'],0,160,'…')) ?></div><?php else: ?><span class="muted">-</span><?php endif; ?><div class="detail"><?php if($r['nama_bank']||$r['no_rekening']||$r['atas_nama']): ?><?= e($r['nama_bank']?:'-') ?> · <?= e($r['no_rekening']?:'-') ?> · a.n. <?= e($r['atas_nama']?:'-') ?><?php endif; ?></div></td>
            <td>Total: <?= e(rp($r['total_biaya'])) ?><small>Dibayar: <?= e(rp($r['total_dibayar'])) ?></small><small>Refund: <b><?= e(rp($r['nominal_refund'])) ?></b><?= $r['persen_refund']!==null?' ('.(int)$r['persen_refund'].'%)':'' ?></small></td>
            <td><span class="pill <?= stPill($r['status_pembatalan']) ?>"><?= e($r['status_pembatalan']) ?></span><small><?= e($r['admin_nama'] ?: '') ?></small></td>
            <td>
              <details>
                <summary class="btn ghost sm" style="cursor:pointer;list-style:none;display:inline-flex;align-items:center;gap:6px"><?= icon('edit','icon sm') ?> Ubah</summary>
                <div class="editbox">
                  <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id_pembatalan" value="<?= e($r['id_pembatalan']) ?>">
                    <div class="row">
                      <div class="fg"><label>Status</label><select name="status_pembatalan">
                        <option value="Requested" <?= $r['status_pembatalan']==='Requested'?'selected':'' ?>>Requested</option>
                        <option value="Approved" <?= $r['status_pembatalan']==='Approved'?'selected':'' ?> <?= (!$super || in_array($r['status_pesanan'],['Checked-in','Completed'],true))?'disabled':'' ?>>Approved<?= in_array($r['status_pesanan'],['Checked-in','Completed'],true)?' (tidak untuk Checked-in/Completed)':'' ?></option>
                        <option value="Completed" <?= $r['status_pembatalan']==='Completed'?'selected':'' ?> <?= (!$super || in_array($r['status_pesanan'],['Checked-in','Completed'],true))?'disabled':'' ?>>Completed<?= in_array($r['status_pesanan'],['Checked-in','Completed'],true)?' (tidak untuk Checked-in/Completed)':'' ?></option>
                        <option value="Rejected" <?= $r['status_pembatalan']==='Rejected'?'selected':'' ?> <?= !$super?'disabled':'' ?>>Rejected</option>
                      </select></div>
                      <div class="fg"><label>Persen refund (%)</label><input type="number" name="persen_refund" min="0" max="100" value="<?= e($r['persen_refund']) ?>"></div>
                      <div class="fg"><label>Nominal refund (Rp)</label><input type="number" name="nominal_refund" min="0" step="1" value="<?= e($r['nominal_refund']) ?>"></div>
                    </div>
                    <div class="row">
                      <div class="fg"><label>Bank / E-Money</label>
                        <?php $rb = trim((string)($r['nama_bank'] ?? '')); $rstd = ['BCA','BSI','BRI','DANA','ShopeePay','OVO']; ?>
                        <select name="nama_bank">
                          <option value="">-</option>
                          <?php if($rb !== '' && !in_array($rb,$rstd,true)): ?><option value="<?= e($rb) ?>" selected><?= e($rb) ?> (tersimpan)</option><?php endif; ?>
                          <optgroup label="Bank">
                            <option value="BCA" <?= $rb==='BCA'?'selected':'' ?>>BCA</option>
                            <option value="BSI" <?= $rb==='BSI'?'selected':'' ?>>BSI</option>
                            <option value="BRI" <?= $rb==='BRI'?'selected':'' ?>>BRI</option>
                          </optgroup>
                          <optgroup label="E-Money">
                            <option value="DANA" <?= $rb==='DANA'?'selected':'' ?>>DANA</option>
                            <option value="ShopeePay" <?= $rb==='ShopeePay'?'selected':'' ?>>ShopeePay</option>
                            <option value="OVO" <?= $rb==='OVO'?'selected':'' ?>>OVO</option>
                          </optgroup>
                        </select>
                      </div>
                      <div class="fg"><label>No. rekening / akun</label><input name="no_rekening" maxlength="30" value="<?= e($r['no_rekening']) ?>"></div>
                      <div class="fg"><label>Atas nama</label><input name="atas_nama" maxlength="100" value="<?= e($r['atas_nama']) ?>"></div>
                    </div>
                    <div class="actions" style="margin-top:8px">
                      <button class="btn sm" type="submit">Simpan perubahan</button>
                    </div>
                    <?php if(!$super): ?><div class="detail">Catatan: perubahan status ke Approved/Rejected/Completed hanya dapat dilakukan Super Admin.</div><?php endif; ?>
                  </form>
                  <?php if($super): ?><form method="post" onsubmit="return confirm('Hapus data pembatalan ini?')" style="margin-top:8px"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id_pembatalan" value="<?= e($r['id_pembatalan']) ?>"><button class="btn ghost sm" type="submit"><?= icon('trash','icon sm') ?> Hapus</button></form><?php endif; ?>
                </div>
              </details>
            </td>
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
