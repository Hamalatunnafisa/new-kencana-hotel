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
if (!function_exists('dm')) { function dm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M',$t):'-'; } }
if (!function_exists('dtm')) { function dtm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y H:i',$t):'-'; } }
if (!function_exists('nights')) { function nights($ci,$co){ $a=strtotime($ci); $b=strtotime($co); if(!$a||!$b) return 0; $n=(int)round(($b-$a)/86400); return max($n,0); } }
if (!function_exists('stClass')) { function stClass($st){ return ['Pending'=>'p-warn','Confirmed'=>'p-info','Checked-in'=>'p-ok','Completed'=>'p-mute','Cancelled'=>'p-bad'][$st] ?? 'p-mute'; } }
if (!function_exists('payClass')) { function payClass($st){ return ['Pending'=>'p-warn','Success'=>'p-ok','Failed'=>'p-bad','Expired'=>'p-mute','Belum Bayar'=>'p-warn'][$st] ?? 'p-mute'; } }
if (!function_exists('gen_id')) { function gen_id($pdo,$table,$col,$prefix,$pad=3){ $st=$pdo->query("SELECT $col FROM $table WHERE $col LIKE '{$prefix}%' ORDER BY $col DESC LIMIT 1"); $last=$st->fetchColumn(); $n=$last ? (int)preg_replace('/\D/','',substr($last,strlen($prefix)))+1 : 1; return $prefix.str_pad((string)$n,$pad,'0',STR_PAD_LEFT); } }

$msg=''; $err='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { $err = 'Sesi kedaluwarsa, silakan muat ulang.'; }
  else {
    $act = $_POST['action'] ?? '';
    try {
      if ($act === 'add_ots') {
        $tamu_mode = $_POST['tamu_mode'] ?? 'existing';
        $id_tamu = trim($_POST['id_tamu'] ?? '');
        $tgl_ci = $_POST['tgl_checkin'] ?? $today;
        $tgl_co = $_POST['tgl_checkout'] ?? '';
        $jml_d = max(1,(int)($_POST['jumlah_dewasa'] ?? 1));
        $jml_a = max(0,(int)($_POST['jumlah_anak'] ?? 0));
        $ket = trim($_POST['permintaan_khusus'] ?? '');
        $id_kamar = trim($_POST['id_kamar'] ?? '');
        $status_awal = $_POST['status_pesanan'] ?? 'Confirmed';
        if (!in_array($status_awal,['Pending','Confirmed','Checked-in'],true)) $status_awal='Confirmed';

        // Walk-in baru: data tamu baru
        $new_nama = trim($_POST['new_nama'] ?? '');
        $new_no_identitas = trim($_POST['new_no_identitas'] ?? '');
        $new_jenis_identitas = $_POST['new_jenis_identitas'] ?? 'KTP';
        if (!in_array($new_jenis_identitas,['KTP','SIM','Paspor'],true)) $new_jenis_identitas='KTP';
        $new_no_hp = trim($_POST['new_no_hp'] ?? '');
        $new_email = trim($_POST['new_email'] ?? '');

        $need_new = ($tamu_mode === 'new');
        if ($need_new) {
          if ($new_nama === '' || $new_no_identitas === '') { $err='Nama dan nomor identitas tamu walk-in wajib diisi.'; }
        } else {
          if ($id_tamu==='') { $err='Pilih tamu terdaftar, atau gunakan mode "Tamu walk-in baru".'; }
        }
        if ($err === '' && ($tgl_co==='' || $tgl_co <= $tgl_ci)) { $err='Tanggal check-in dan check-out (setelah check-in) wajib diisi.'; }
        if ($err === '' && $id_kamar === '') { $err='Pilih kamar untuk reservasi.'; }

        if ($err === '') {
          $pdo->beginTransaction();
          try {
            if ($need_new) {
              $id_tamu = gen_id($pdo,'tb_tamu','id_tamu','TM',3);
              if ($new_email === '') $new_email = strtolower('walkin.'.preg_replace('/[^a-z0-9]+/','',strtolower($id_tamu)).'@local.test');
              if ($new_no_hp === '') $new_no_hp = '-';
              $pdo->prepare("INSERT INTO tb_tamu (id_tamu,nama,email,no_hp,jenis_identitas,no_identitas,tgl_daftar) VALUES (?,?,?,?,?,?,NOW())")
                  ->execute([$id_tamu,$new_nama,$new_email,$new_no_hp,$new_jenis_identitas,$new_no_identitas]);
            }
            // resolve tipe from kamar
            $sk = $pdo->prepare("SELECT k.id_kamar, k.id_tipe, k.status_kamar, tk.harga FROM tb_kamar k JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe WHERE k.id_kamar=? FOR UPDATE");
            $sk->execute([$id_kamar]);
            $kr = $sk->fetch();
            if (!$kr) { throw new RuntimeException('Kamar tidak ditemukan.'); }
            $id_tipe = $kr['id_tipe']; $harga = (int)$kr['harga'];
            if ($kr['status_kamar'] === 'Maintenance') { throw new RuntimeException('Kamar sedang maintenance.'); }
            $ov = $pdo->prepare("SELECT COUNT(*) FROM tb_detail_pemesanan d JOIN tb_pemesanan p ON p.id_pemesanan=d.id_pemesanan WHERE d.id_kamar=? AND p.status_pesanan IN ('Pending','Confirmed','Checked-in') AND NOT (p.tgl_checkout <= ? OR p.tgl_checkin >= ?)");
            $ov->execute([$id_kamar,$tgl_ci,$tgl_co]);
            if ($ov->fetchColumn() > 0) { throw new RuntimeException('Kamar sudah terpakai pada rentang tanggal tersebut.'); }

            $idp = gen_id($pdo,'tb_pemesanan','id_pemesanan','PSN-',3);
            $idd = gen_id($pdo,'tb_detail_pemesanan','id_detail','DTL-',3);
            $pdo->prepare("INSERT INTO tb_pemesanan (id_pemesanan,id_tamu,id_admin,sumber,tgl_pesan,tgl_checkin,tgl_checkout,jumlah_dewasa,jumlah_anak,permintaan_khusus,status_pesanan) VALUES (?,?,?,'On The Spot',NOW(),?,?,?,?,?,?)")
                ->execute([$idp,$id_tamu,$adm['id'],$tgl_ci,$tgl_co,$jml_d,$jml_a,$ket!==''?$ket:null,$status_awal]);
            $pdo->prepare("INSERT INTO tb_detail_pemesanan (id_detail,id_pemesanan,id_tipe,id_kamar,harga_per_malam) VALUES (?,?,?,?,?)")
                ->execute([$idd,$idp,$id_tipe,$id_kamar,$harga]);
            if ($status_awal === 'Checked-in') {
              $pdo->prepare("UPDATE tb_kamar SET status_kamar='Occupied' WHERE id_kamar=? AND status_kamar!='Maintenance'")->execute([$id_kamar]);
            }
            $pdo->commit();
            $msg = $need_new ? "Reservasi OTS $idp berhasil dibuat (tamu baru: $new_nama)." : "Reservasi OTS $idp berhasil dibuat.";
          } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
          }
        }
      } elseif ($act === 'checkout') {
        $id = trim($_POST['id_pemesanan'] ?? '');
        if ($id === '') { $err = 'ID pemesanan tidak valid.'; }
        else {
          $pdo->beginTransaction();
          $st = $pdo->prepare("UPDATE tb_pemesanan SET status_pesanan='Completed' WHERE id_pemesanan=? AND status_pesanan='Checked-in'");
          $st->execute([$id]);
          if ($st->rowCount()) {
            $km = $pdo->prepare("SELECT k.id_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=?");
            $km->execute([$id]);
            foreach ($km->fetchAll() as $k) { $pdo->prepare("UPDATE tb_kamar SET status_kamar='Available' WHERE id_kamar=?")->execute([$k['id_kamar']]); }
            $pdo->commit();
            $msg = "Check-out berhasil untuk $id.";
            try{ $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin,aksi,nama_tabel,id_data,keterangan,waktu) VALUES (?,?,?,?,?,NOW())")->execute([$adm['id'],'CHECKOUT','tb_pemesanan',$id,'Check-out pemesanan '.$id]); }catch(Throwable $e){}
          } else { $pdo->rollBack(); $err = 'Pemesanan tidak dapat di-check-out (harus status Checked-in).'; }
        }
      }
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $err = $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memproses data. Pastikan data valid dan ID unik.';
    }
  }
}

$q = trim($_GET['q'] ?? '');
$statusF = $_GET['status'] ?? 'all';
$sumberF = $_GET['sumber'] ?? 'all';
if (!in_array($statusF,['all','Pending','Confirmed','Checked-in','Completed','Cancelled'],true)) $statusF='all';
if (!in_array($sumberF,['all','Online','On The Spot'],true)) $sumberF='all';

$where = "WHERE 1=1"; $params=[];
if ($statusF!=='all'){ $where .= " AND p.status_pesanan=?"; $params[]=$statusF; }
if ($sumberF!=='all'){ $where .= " AND p.sumber=?"; $params[]=$sumberF; }
if ($q!==''){
  $where .= " AND (p.id_pemesanan LIKE ? OR t.nama LIKE ? OR t.no_identitas LIKE ? OR t.no_hp LIKE ? OR t.email LIKE ? OR EXISTS (SELECT 1 FROM tb_detail_pemesanan dx JOIN tb_kamar kx ON kx.id_kamar=dx.id_kamar WHERE dx.id_pemesanan=p.id_pemesanan AND kx.nomor_kamar LIKE ?))";
  $like="%$q%"; array_push($params,$like,$like,$like,$like,$like,$like);
}

$sql = "SELECT p.id_pemesanan, p.sumber, p.tgl_pesan, p.tgl_checkin, p.tgl_checkout, p.jumlah_dewasa, p.jumlah_anak, p.status_pesanan, p.permintaan_khusus,
  t.nama AS tamu, t.no_identitas, t.jenis_identitas, t.no_hp, t.email,
  (SELECT k.nomor_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nomor_kamar,
  (SELECT k.lantai FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS lantai,
  (SELECT kk.nama_kategori FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nama_kategori,
  (SELECT SUM(d.harga_per_malam) FROM tb_detail_pemesanan d WHERE d.id_pemesanan=p.id_pemesanan) AS tarif_malam,
  (SELECT pb.status_bayar FROM tb_pembayaran pb WHERE pb.id_pemesanan=p.id_pemesanan ORDER BY (pb.status_bayar='Success') DESC, pb.tgl_bayar DESC, pb.id_pembayaran DESC LIMIT 1) AS pay_status,
  (SELECT pb.metode_bayar FROM tb_pembayaran pb WHERE pb.id_pemesanan=p.id_pemesanan ORDER BY (pb.status_bayar='Success') DESC, pb.tgl_bayar DESC, pb.id_pembayaran DESC LIMIT 1) AS pay_metode,
  (SELECT COALESCE(SUM(CASE WHEN pb2.status_bayar='Success' THEN pb2.jumlah ELSE 0 END),0) FROM tb_pembayaran pb2 WHERE pb2.id_pemesanan=p.id_pemesanan) AS paid_total
  FROM tb_pemesanan p
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  $where
  ORDER BY p.tgl_pesan DESC, p.id_pemesanan DESC
  LIMIT 300";
$st=$pdo->prepare($sql); $st->execute($params); $rows=$st->fetchAll();

$stat = $pdo->query("SELECT
  COUNT(*) AS total,
  SUM(CASE WHEN DATE(tgl_pesan)=CURDATE() THEN 1 ELSE 0 END) AS today_book,
  SUM(CASE WHEN tgl_checkin=CURDATE() THEN 1 ELSE 0 END) AS today_arrive,
  SUM(CASE WHEN DATE(tgl_pesan)=CURDATE() AND sumber='On The Spot' THEN 1 ELSE 0 END) AS today_ots,
  SUM(CASE WHEN status_pesanan='Pending' THEN 1 ELSE 0 END) AS st_pending,
  SUM(CASE WHEN status_pesanan='Confirmed' THEN 1 ELSE 0 END) AS st_confirmed,
  SUM(CASE WHEN status_pesanan='Checked-in' THEN 1 ELSE 0 END) AS st_in,
  SUM(CASE WHEN status_pesanan='Completed' THEN 1 ELSE 0 END) AS st_done,
  SUM(CASE WHEN status_pesanan='Cancelled' THEN 1 ELSE 0 END) AS st_cancel
  FROM tb_pemesanan")->fetch();
$occ = $pdo->query("SELECT COUNT(*) total, SUM(status_kamar='Occupied') occ, SUM(status_kamar='Available') av FROM tb_kamar")->fetch();
$occTotal=(int)($occ['total']??0); $occNow=(int)($occ['occ']??0); $occAv=(int)($occ['av']??0); $occPct=$occTotal?round($occNow/$occTotal*100,1):0;

$tamuOpt = $pdo->query("SELECT id_tamu, nama, no_identitas, no_hp FROM tb_tamu ORDER BY nama ASC, id_tamu DESC LIMIT 300")->fetchAll();
$roomOpt = $pdo->query("SELECT k.id_kamar, k.nomor_kamar, k.lantai, k.status_kamar, tk.id_tipe, kk.nama_kategori, tk.harga
  FROM tb_kamar k JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori
  WHERE k.status_kamar!='Maintenance' ORDER BY k.lantai, CAST(k.nomor_kamar AS UNSIGNED), k.nomor_kamar")->fetchAll();

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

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
    'filter'=>'<path d="M3 5h18l-7 8v5l-4 2v-7z"/>',
    'x'=>'<path d="M18 6 6 18M6 6l12 12"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Pemesanan & Front Desk · <?= e(APP_NAME) ?></title>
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
.badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:600;background:rgba(74,222,128,.12);color:var(--ok);border:1px solid rgba(74,222,128,.25)}
.actions{display:flex;gap:6px;flex-wrap:wrap}
.modal-back{position:fixed;inset:0;background:rgba(2,6,20,.72);backdrop-filter:blur(6px);display:none;align-items:flex-start;justify-content:center;z-index:80;padding:20px;overflow:auto}
.modal-back.open{display:flex}
.modal{width:100%;max-width:760px;background:var(--bg2);border:1px solid var(--glass-border);border-radius:14px;box-shadow:0 18px 40px rgba(0,0,0,.45);padding:20px}
.modal-h{display:flex;justify-content:space-between;gap:10px;align-items:flex-start;margin-bottom:14px}
.modal .sub{color:var(--muted);font-size:13px;line-height:1.5;margin-top:4px}
.modal .fg label{color:var(--text);opacity:.9}
.modal .fg input,.modal .fg select,.modal .fg textarea{background:rgba(8,18,42,.35)}
:root[data-theme="light"] .modal .fg input,:root[data-theme="light"] .modal .fg select,:root[data-theme="light"] .modal .fg textarea{background:rgba(255,255,255,.9)}
@media(max-width:800px){.fbar,.row{flex-direction:column;align-items:stretch}}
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
      <a class="on" href="./"><span class="ic"><?= icon('booking') ?></span><span class="label">Pemesanan</span></a>
      <a href="checkin.php"><span class="ic"><?= icon('key') ?></span><span class="label">Check-in / Check-out</span></a>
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
      <label class="search"><?= icon('search','icon sm') ?><input form="filterForm" name="q" value="<?= e($q) ?>" placeholder="Cari kode, tamu, identitas, kontak, kamar…" aria-label="Cari"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
</header>

    <section class="page">
      <div class="ph hero">
        <div><h1>Pemesanan &amp; Front Desk</h1><p>Data pemesanan dari basis data (pemesanan, tamu, detail kamar, pembayaran). Kelola dan buat reservasi On The Spot (OTS).</p></div>
        <div class="ph-act"><a class="btn ghost" href="checkin.php">Check-in / Check-out</a><button class="btn" type="button" id="openOts"><?= icon('plus','icon sm') ?> Reservasi OTS</button></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Pemesanan hari ini <span><?= icon('booking','icon sm') ?></span></div><div class="val"><?= (int)($stat['today_book']??0) ?> <small>reservasi</small></div><div class="note">Berdasarkan tanggal pesan</div></div>
        <div class="card glass stat"><div class="lbl">Tamu tiba hari ini <span><?= icon('key','icon sm') ?></span></div><div class="val"><?= (int)($stat['today_arrive']??0) ?> <small>check-in</small></div><div class="note">Berdasarkan tgl_checkin</div></div>
        <div class="card glass stat"><div class="lbl">Booking OTS hari ini <span><?= icon('plus','icon sm') ?></span></div><div class="val"><?= (int)($stat['today_ots']??0) ?> <small>reservasi</small></div><div class="note">Sumber: On The Spot</div></div>
        <div class="card glass stat"><div class="lbl">Okupansi kamar <span><?= icon('bed','icon sm') ?></span></div><div class="val"><?= $occPct ?>% <small><?= $occNow ?>/<?= $occTotal ?></small></div><div class="note"><?= $occAv ?> tersedia · <?= e(dmy($today)) ?></div><div class="bar"><i style="width:<?= min(100,$occPct) ?>%"></i></div></div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Daftar Pemesanan</h2><div class="sub"><?= count($rows) ?> data ditampilkan (maks 300) · Total: <?= (int)($stat['total']??0) ?></div></div>
          <div class="actions"><span class="pill p-warn">Pending <?= (int)($stat['st_pending']??0) ?></span><span class="pill p-info">Confirmed <?= (int)($stat['st_confirmed']??0) ?></span><span class="pill p-ok">In-house <?= (int)($stat['st_in']??0) ?></span><span class="pill p-mute">Completed <?= (int)($stat['st_done']??0) ?></span></div>
        </div>
        <form id="filterForm" method="get" class="fbar" style="margin-bottom:12px">
          <div class="fg"><label>Status</label><select name="status">
            <option value="all" <?= $statusF==='all'?'selected':'' ?>>Semua</option>
            <option value="Pending" <?= $statusF==='Pending'?'selected':'' ?>>Pending</option>
            <option value="Confirmed" <?= $statusF==='Confirmed'?'selected':'' ?>>Confirmed</option>
            <option value="Checked-in" <?= $statusF==='Checked-in'?'selected':'' ?>>Checked-in</option>
            <option value="Completed" <?= $statusF==='Completed'?'selected':'' ?>>Completed</option>
            <option value="Cancelled" <?= $statusF==='Cancelled'?'selected':'' ?>>Cancelled</option>
          </select></div>
          <div class="fg"><label>Sumber</label><select name="sumber">
            <option value="all" <?= $sumberF==='all'?'selected':'' ?>>Semua</option>
            <option value="Online" <?= $sumberF==='Online'?'selected':'' ?>>Online</option>
            <option value="On The Spot" <?= $sumberF==='On The Spot'?'selected':'' ?>>On The Spot</option>
          </select></div>
          <div class="fg"><label>&nbsp;</label><button class="btn" type="submit"><?= icon('filter','icon sm') ?> Terapkan</button></div>
          <?php if($q!==''||$statusF!=='all'||$sumberF!=='all'): ?><div class="fg"><label>&nbsp;</label><a class="btn ghost" href="./">Reset</a></div><?php endif; ?>
        </form>
        <div class="tw"><table><thead><tr><th>Kode / Waktu Pesan</th><th>Tamu & Kontak</th><th>Kamar</th><th>Menginap</th><th>Sumber</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
          <?php if(!$rows): ?><tr><td colspan="8" class="empty">Tidak ada data pemesanan.</td></tr><?php endif; foreach($rows as $r): $n=nights($r['tgl_checkin'],$r['tgl_checkout']); $paySt=$r['pay_status'] ?: 'Belum Bayar'; ?>
          <tr>
            <td><b><?= e($r['id_pemesanan']) ?></b><small><?= e(dtm($r['tgl_pesan'])) ?></small></td>
            <td><b><?= e($r['tamu']) ?></b><small><?= e($r['jenis_identitas']) ?>: <?= e($r['no_identitas']) ?></small><small><?= e($r['no_hp']) ?><?= $r['email']?' · '.e($r['email']):'' ?></small></td>
            <td><?= $r['nomor_kamar']?'<b>#'.e($r['nomor_kamar']).'</b><small>'.e($r['nama_kategori']??'').($r['lantai']?' · Lt '.e($r['lantai']):'').'</small>':'<span class="muted">-</span>' ?><?php if($r['tarif_malam']!==null): ?><small><?= e(rp($r['tarif_malam'])) ?>/malam</small><?php endif; ?></td>
            <td><?= e(dm($r['tgl_checkin'])) ?> → <?= e(dm($r['tgl_checkout'])) ?><small><?= $n ?> malam · <?= (int)$r['jumlah_dewasa'] ?> dewasa<?= (int)$r['jumlah_anak']?(', '.(int)$r['jumlah_anak'].' anak'):'' ?></small></td>
            <td><?= $r['sumber']==='On The Spot'?'<span class="badge">On The Spot</span>':'<span class="pill p-info">Online</span>' ?></td>
            <td><span class="pill <?= payClass($paySt) ?>"><?= e($paySt) ?></span><small><?= e($r['pay_metode'] ?: '-') ?> · <?= e(rp($r['paid_total'])) ?></small></td>
            <td><span class="pill <?= stClass($r['status_pesanan']) ?>"><?= e($r['status_pesanan']) ?></span></td>
            <td><div class="actions">
              <a class="btn ghost sm" href="checkin.php?id=<?= urlencode($r['id_pemesanan']) ?>">Proses</a>
              <?php if($r['status_pesanan']==='Checked-in'): ?>
              <form method="post" style="display:inline" onsubmit="return confirm('Proses check-out untuk <?= e($r['id_pemesanan']) ?>?');">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="checkout">
                <input type="hidden" name="id_pemesanan" value="<?= e($r['id_pemesanan']) ?>">
                <button class="btn sm" type="submit">Check-out</button>
              </form>
              <?php endif; ?>
            </div></td>
          </tr>
          <?php endforeach; ?>
        </tbody></table></div>
      </div>
    </section>
  </div>
</div>

<div class="modal-back" id="otsModal" aria-hidden="true">
  <div class="modal">
    <div class="modal-h">
      <div><h2 style="margin:0;font-size:18px">Reservasi On The Spot (OTS)</h2><div class="sub">Buat pemesanan baru (sumber: On The Spot) sesuai data tamu, kamar, dan periode menginap.</div></div>
      <button class="ibtn" type="button" id="closeOts" aria-label="Tutup"><?= icon('x') ?></button>
    </div>
    <form method="post" id="otsForm">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_ots">
      <div class="row">
        <div class="fg" style="min-width:220px"><label>Mode tamu</label>
          <select name="tamu_mode" id="tamuMode">
            <option value="existing">Tamu terdaftar</option>
            <option value="new">Tamu walk-in baru</option>
          </select>
        </div>
        <div class="fg" style="min-width:260px" id="wrapTamuExisting"><label>Tamu terdaftar</label><select name="id_tamu" id="tamuExisting">
          <option value="">Pilih tamu...</option>
          <?php foreach($tamuOpt as $t): ?><option value="<?= e($t['id_tamu']) ?>"><?= e($t['nama']) ?> - <?= e($t['no_identitas']) ?> (<?= e($t['no_hp']) ?>)</option><?php endforeach; ?>
        </select></div>
        <div class="fg"><label>Status awal</label><select name="status_pesanan">
          <option value="Confirmed">Confirmed</option>
          <option value="Pending">Pending</option>
          <option value="Checked-in">Checked-in (langsung in-house)</option>
        </select></div>
      </div>
      <div id="newTamuFields" style="display:none">
        <div class="row">
          <div class="fg" style="min-width:220px"><label>Nama tamu (walk-in)</label><input name="new_nama" placeholder="Nama lengkap tamu"></div>
          <div class="fg"><label>Jenis identitas</label><select name="new_jenis_identitas"><option value="KTP">KTP</option><option value="SIM">SIM</option><option value="Paspor">Paspor</option></select></div>
          <div class="fg"><label>No. identitas</label><input name="new_no_identitas" placeholder="Nomor KTP/SIM/Paspor"></div>
        </div>
        <div class="row">
          <div class="fg"><label>No. HP</label><input name="new_no_hp" placeholder="08xxxxxxxxxx"></div>
          <div class="fg" style="min-width:220px"><label>Email (opsional)</label><input name="new_email" type="email" placeholder="email@contoh.com (opsional)"></div>
        </div>
      </div>
      <div class="row">
        <div class="fg"><label>Check-in</label><input type="date" name="tgl_checkin" value="<?= e($today) ?>" required></div>
        <div class="fg"><label>Check-out</label><input type="date" name="tgl_checkout" value="<?= e(date('Y-m-d', strtotime('+1 day'))) ?>" required></div>
        <div class="fg"><label>Jumlah dewasa</label><input type="number" name="jumlah_dewasa" min="1" value="1"></div>
        <div class="fg"><label>Jumlah anak</label><input type="number" name="jumlah_anak" min="0" value="0"></div>
      </div>
      <div class="fg"><label>Kamar (tipe & harga mengikuti kamar)</label><select name="id_kamar" required>
        <option value="">Pilih kamar…</option>
        <?php foreach($roomOpt as $k): ?><option value="<?= e($k['id_kamar']) ?>">#<?= e($k['nomor_kamar']) ?> · Lt <?= e($k['lantai']) ?> · <?= e($k['nama_kategori']) ?> · <?= e(rp($k['harga'])) ?>/malam (<?= e($k['status_kamar']) ?>)</option><?php endforeach; ?>
      </select></div>
      <div class="fg"><label>Permintaan khusus (opsional)</label><textarea name="permintaan_khusus" placeholder="Catatan tamu…"></textarea></div>
      <div class="actions" style="justify-content:flex-end;margin-top:10px">
        <button class="btn ghost" type="button" id="cancelOts">Batal</button>
        <button class="btn" type="submit"><?= icon('check','icon sm') ?> Simpan Reservasi</button>
      </div>
      <div class="sub" style="margin-top:8px">Catatan: sistem mencegah bentrok kamar pada rentang tanggal (Pending/Confirmed/Checked-in). Jika memilih Checked-in, kamar ditandai Occupied.</div>
    </form>
  </div>
</div>

<script src="<?= asset('js/dashboard.js') ?>"></script>
<script>
(function(){
  var m=document.getElementById('otsModal'), o=document.getElementById('openOts'), c=document.getElementById('closeOts'), x=document.getElementById('cancelOts');
  function open(){ if(m){ m.classList.add('open'); m.setAttribute('aria-hidden','false'); } }
  function close(){ if(m){ m.classList.remove('open'); m.setAttribute('aria-hidden','true'); } }
  if(o) o.addEventListener('click', open);
  if(c) c.addEventListener('click', close);
  if(x) x.addEventListener('click', close);
  if(m) m.addEventListener('click', function(e){ if(e.target===m) close(); });
  if(new URLSearchParams(window.location.search).get('ots')==='1'){ open(); }

  // Toggle tamu walk-in baru
  var mode=document.getElementById('tamuMode');
  var wrapExisting=document.getElementById('wrapTamuExisting');
  var newFields=document.getElementById('newTamuFields');
  var tamuExisting=document.getElementById('tamuExisting');
  function syncTamuMode(){
    var isNew = mode && mode.value === 'new';
    if(wrapExisting) wrapExisting.style.display = isNew ? 'none' : '';
    if(newFields) newFields.style.display = isNew ? '' : 'none';
    if(tamuExisting) tamuExisting.required = !isNew;
  }
  if(mode){ mode.addEventListener('change', syncTamuMode); syncTamuMode(); }
})();
</script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../../includes/lenis.php'; ?>
</body>
</html>
