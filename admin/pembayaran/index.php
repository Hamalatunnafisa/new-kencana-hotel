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
        $id_p = trim($_POST['id_pemesanan'] ?? '');
        $metode = $_POST['metode_bayar'] ?? '';
        $jenis = $_POST['jenis_bayar'] ?? 'Penuh';
        $jumlah = (int)($_POST['jumlah'] ?? 0);
        $status = $_POST['status_bayar'] ?? 'Pending';
        $batas = trim($_POST['batas_bayar'] ?? '');
        $tgl = trim($_POST['tgl_bayar'] ?? '');
        $cat = trim($_POST['catatan'] ?? '');
        if ($id_p==='' || !in_array($metode,['Cash','Transfer','QRIS','E-Wallet'],true)) { $err='Pemesanan dan metode bayar wajib valid.'; }
        elseif (!in_array($jenis,['DP','Pelunasan','Penuh'],true)) { $err='Jenis bayar tidak valid.'; }
        elseif (!in_array($status,['Pending','Success','Failed','Expired'],true)) { $err='Status bayar tidak valid.'; }
        elseif ($jumlah <= 0) { $err='Jumlah harus lebih dari 0.'; }
        else {
          $batasVal = $batas !== '' ? str_replace('T',' ',$batas).(strlen($batas)==16?':00':'') : null;
          $tglVal = null;
          if ($status === 'Success') { $tglVal = $tgl !== '' ? str_replace('T',' ',$tgl).(strlen($tgl)==16?':00':'') : date('Y-m-d H:i:s'); }
          elseif ($tgl !== '') { $tglVal = str_replace('T',' ',$tgl).(strlen($tgl)==16?':00':''); }
          $pdo->beginTransaction();
          // jika sudah ada pembayaran Pending untuk pesanan ini (mis. tercatat otomatis uji coba), perbarui agar tidak dobel
          $ex = $pdo->prepare("SELECT id_pembayaran FROM tb_pembayaran WHERE id_pemesanan=? AND status_bayar='Pending' ORDER BY id_pembayaran DESC LIMIT 1");
          $ex->execute([$id_p]); $existing = $ex->fetchColumn();
          if ($existing) {
            $id = $existing;
            $pdo->prepare("UPDATE tb_pembayaran SET id_admin=?, metode_bayar=?, jenis_bayar=?, jumlah=?, status_bayar=?, batas_bayar=?, tgl_bayar=?, catatan=? WHERE id_pembayaran=?")
                ->execute([$adm['id'],$metode,$jenis,$jumlah,$status,$batasVal,$tglVal,$cat!==''?$cat:null,$id]);
            $msgBase = "Pembayaran $id diperbarui (menggantikan data pending agar tidak dobel).";
          } else {
            $id = gen_id($pdo,'tb_pembayaran','id_pembayaran','BYR-',3);
            $pdo->prepare("INSERT INTO tb_pembayaran (id_pembayaran,id_pemesanan,id_admin,metode_bayar,jenis_bayar,jumlah,bukti_bayar,status_bayar,batas_bayar,tgl_bayar,catatan) VALUES (?,?,?,?,?,?,NULL,?,?,?,?)")
                ->execute([$id,$id_p,$adm['id'],$metode,$jenis,$jumlah,$status,$batasVal,$tglVal,$cat!==''?$cat:null]);
            $msgBase = "Pembayaran $id berhasil dicatat.";
          }
          if ($status === 'Success') {
            $pdo->prepare("UPDATE tb_pembayaran SET status_bayar='Success', id_admin=?, tgl_bayar=COALESCE(tgl_bayar, ?) WHERE id_pemesanan=? AND status_bayar='Pending'")
                ->execute([$adm['id'],$tglVal,$id_p]);
            $pdo->prepare("UPDATE tb_pemesanan SET status_pesanan='Confirmed' WHERE id_pemesanan=? AND status_pesanan='Pending'")
                ->execute([$id_p]);
            $msg = "Pembayaran $id dicatat & disetujui sukses. Status pembayaran/pemesanan terkait diperbarui.";
          } else {
            $msg = $msgBase;
          }
          $pdo->commit();
          try{ $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin,aksi,nama_tabel,id_data,keterangan,waktu) VALUES (?,?,?,?,?,NOW())")->execute([$adm['id'],'SIMPAN_PEMBAYARAN','tb_pembayaran',$id,'Catat/perbarui pembayaran '.$id_p.' ('.$status.', '.$metode.', Rp'.$jumlah.')']); }catch(Throwable $e){}
        }
      } elseif ($act === 'approve') {
        $id = trim($_POST['id_pembayaran'] ?? '');
        $st = $pdo->prepare("SELECT id_pembayaran,id_pemesanan,status_bayar FROM tb_pembayaran WHERE id_pembayaran=? LIMIT 1");
        $st->execute([$id]); $row = $st->fetch();
        if (!$row) { $err='Data pembayaran tidak ditemukan.'; }
        else {
          $tglVal = date('Y-m-d H:i:s');
          $pdo->beginTransaction();
          $pdo->prepare("UPDATE tb_pembayaran SET status_bayar='Success', id_admin=?, tgl_bayar=COALESCE(tgl_bayar, ?) WHERE id_pemesanan=? AND status_bayar IN ('Pending','Expired')")
              ->execute([$adm['id'],$tglVal,$row['id_pemesanan']]);
          $pdo->prepare("UPDATE tb_pembayaran SET status_bayar='Success', id_admin=?, tgl_bayar=COALESCE(tgl_bayar, ?) WHERE id_pembayaran=?")
              ->execute([$adm['id'],$tglVal,$id]);
          $pdo->prepare("UPDATE tb_pemesanan SET status_pesanan='Confirmed' WHERE id_pemesanan=? AND status_pesanan='Pending'")
              ->execute([$row['id_pemesanan']]);
          // auto-assign kamar jika belum ditetapkan (berdasarkan tipe & ketersediaan/tanggal)
          $assigned = 0;
          $ps = $pdo->prepare("SELECT tgl_checkin,tgl_checkout FROM tb_pemesanan WHERE id_pemesanan=? LIMIT 1");
          $ps->execute([$row['id_pemesanan']]); $pinfo = $ps->fetch();
          if ($pinfo) {
            $ds = $pdo->prepare("SELECT id_detail,id_tipe FROM tb_detail_pemesanan WHERE id_pemesanan=? AND (id_kamar IS NULL OR id_kamar='') ORDER BY id_detail");
            $ds->execute([$row['id_pemesanan']]);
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
              $km = $ks->fetch();
              if ($km) { $pdo->prepare("UPDATE tb_detail_pemesanan SET id_kamar=? WHERE id_detail=?")->execute([$km['id_kamar'],$d['id_detail']]); $assigned++; }
            }
          }
          $pdo->commit();
          $msg = "Pembayaran pesanan {$row['id_pemesanan']} disetujui sukses (semua pembayaran terkait ditandai Success, pemesanan dikonfirmasi".($assigned?(", kamar otomatis ditetapkan $assigned"):"").").";
          try{ $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin,aksi,nama_tabel,id_data,keterangan,waktu) VALUES (?,?,?,?,?,NOW())")->execute([$adm['id'],'APPROVE_PEMBAYARAN','tb_pembayaran',$id,'Setujui sukses pembayaran pesanan '.$row['id_pemesanan']]); }catch(Throwable $e){}
        }
      } elseif ($act === 'update') {
        $id = trim($_POST['id_pembayaran'] ?? '');
        $status = $_POST['status_bayar'] ?? '';
        $cat = trim($_POST['catatan'] ?? '');
        $tgl = trim($_POST['tgl_bayar'] ?? '');
        if (!in_array($status,['Pending','Success','Failed','Expired'],true)) { $err='Status tidak valid.'; }
        else {
          $st = $pdo->prepare("SELECT id_pemesanan FROM tb_pembayaran WHERE id_pembayaran=? LIMIT 1");
          $st->execute([$id]); $row = $st->fetch();
          $tglVal = null;
          if ($status === 'Success') { $tglVal = $tgl !== '' ? str_replace('T',' ',$tgl).(strlen($tgl)==16?':00':'') : date('Y-m-d H:i:s'); }
          elseif ($tgl !== '') { $tglVal = str_replace('T',' ',$tgl).(strlen($tgl)==16?':00':''); }
          $pdo->beginTransaction();
          $pdo->prepare("UPDATE tb_pembayaran SET status_bayar=?, id_admin=?, tgl_bayar=?, catatan=? WHERE id_pembayaran=?")
              ->execute([$status,$adm['id'],$tglVal,$cat!==''?$cat:null,$id]);
          $assigned = 0;
          if ($status === 'Success' && $row) {
            $pdo->prepare("UPDATE tb_pembayaran SET status_bayar='Success', id_admin=?, tgl_bayar=COALESCE(tgl_bayar, ?) WHERE id_pemesanan=? AND status_bayar IN ('Pending','Expired')")
                ->execute([$adm['id'],$tglVal,$row['id_pemesanan']]);
            $pdo->prepare("UPDATE tb_pemesanan SET status_pesanan='Confirmed' WHERE id_pemesanan=? AND status_pesanan='Pending'")
                ->execute([$row['id_pemesanan']]);
            $ps = $pdo->prepare("SELECT tgl_checkin,tgl_checkout FROM tb_pemesanan WHERE id_pemesanan=? LIMIT 1");
            $ps->execute([$row['id_pemesanan']]); $pinfo = $ps->fetch();
            if ($pinfo) {
              $ds = $pdo->prepare("SELECT id_detail,id_tipe FROM tb_detail_pemesanan WHERE id_pemesanan=? AND (id_kamar IS NULL OR id_kamar='') ORDER BY id_detail");
              $ds->execute([$row['id_pemesanan']]);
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
                $km = $ks->fetch();
                if ($km) { $pdo->prepare("UPDATE tb_detail_pemesanan SET id_kamar=? WHERE id_detail=?")->execute([$km['id_kamar'],$d['id_detail']]); $assigned++; }
              }
            }
            $msg = "Pembayaran $id disetujui sukses. Semua pembayaran terkait & status pemesanan diperbarui".($assigned?(", kamar otomatis ditetapkan $assigned"):"").".";
          } else {
            $msg = "Pembayaran $id diperbarui.";
          }
          $pdo->commit();
          try{ $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin,aksi,nama_tabel,id_data,keterangan,waktu) VALUES (?,?,?,?,?,NOW())")->execute([$adm['id'],'UPDATE_PEMBAYARAN','tb_pembayaran',$id,'Ubah status pembayaran menjadi '.$status]); }catch(Throwable $e){}
        }
      } elseif ($act === 'delete') {
        if (!$super) { $err='Hanya Super Admin yang dapat menghapus data pembayaran.'; }
        else {
          $id = trim($_POST['id_pembayaran'] ?? '');
          $pdo->prepare("DELETE FROM tb_pembayaran WHERE id_pembayaran=?")->execute([$id]);
          $msg = "Pembayaran $id dihapus.";
          try{ $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin,aksi,nama_tabel,id_data,keterangan,waktu) VALUES (?,?,?,?,?,NOW())")->execute([$adm['id'],'DELETE_PEMBAYARAN','tb_pembayaran',$id,'Hapus pembayaran '.$id]); }catch(Throwable $e){}
        }
      }
    } catch (Throwable $e) {
      $err = 'Gagal memproses data. Pastikan pemesanan valid dan ID unik.';
    }
  }
}

$q = trim($_GET['q'] ?? '');
$statusF = $_GET['status'] ?? 'all';
$metodeF = $_GET['metode'] ?? 'all';
if (!in_array($statusF,['all','Pending','Success','Failed','Expired'],true)) $statusF='all';
if (!in_array($metodeF,['all','Cash','Transfer','QRIS','E-Wallet'],true)) $metodeF='all';
$where = "WHERE 1=1"; $params=[];
if ($statusF!=='all'){ $where .= " AND pb.status_bayar=?"; $params[]=$statusF; }
if ($metodeF!=='all'){ $where .= " AND pb.metode_bayar=?"; $params[]=$metodeF; }
if ($q!==''){
  $where .= " AND (pb.id_pembayaran LIKE ? OR pb.id_pemesanan LIKE ? OR t.nama LIKE ? OR EXISTS (SELECT 1 FROM tb_detail_pemesanan dx JOIN tb_kamar kx ON kx.id_kamar=dx.id_kamar WHERE dx.id_pemesanan=pb.id_pemesanan AND kx.nomor_kamar LIKE ?))";
  $like="%$q%"; array_push($params,$like,$like,$like,$like);
}

$sql = "SELECT pb.*, t.nama AS tamu, p.status_pesanan, p.tgl_checkin, p.tgl_checkout,
  (SELECT k.nomor_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=pb.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nomor_kamar,
  (SELECT kk.nama_kategori FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori WHERE d.id_pemesanan=pb.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nama_kategori,
  v.total_biaya, v.total_dibayar,
  a.nama AS admin_nama
  FROM tb_pembayaran pb
  JOIN tb_pemesanan p ON p.id_pemesanan=pb.id_pemesanan
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  LEFT JOIN v_total_pemesanan v ON v.id_pemesanan=pb.id_pemesanan
  LEFT JOIN tb_admin a ON a.id_admin=pb.id_admin
  $where
  ORDER BY (pb.status_bayar='Pending') DESC, COALESCE(pb.tgl_bayar, pb.batas_bayar) DESC, pb.id_pembayaran DESC
  LIMIT 300";
$st=$pdo->prepare($sql); $st->execute($params); $rows=$st->fetchAll();

$sum = $pdo->query("SELECT
  COUNT(*) cnt,
  SUM(CASE WHEN status_bayar='Pending' THEN 1 ELSE 0 END) c_pending,
  SUM(CASE WHEN status_bayar='Success' THEN 1 ELSE 0 END) c_success,
  SUM(CASE WHEN status_bayar='Failed' THEN 1 ELSE 0 END) c_failed,
  SUM(CASE WHEN status_bayar='Expired' THEN 1 ELSE 0 END) c_expired,
  COALESCE(SUM(CASE WHEN status_bayar='Success' THEN jumlah ELSE 0 END),0) t_success,
  COALESCE(SUM(CASE WHEN status_bayar='Pending' THEN jumlah ELSE 0 END),0) t_pending,
  COALESCE(SUM(CASE WHEN status_bayar='Success' AND DATE(tgl_bayar)=CURDATE() THEN jumlah ELSE 0 END),0) today_success,
  COALESCE(SUM(CASE WHEN status_bayar='Success' AND DATE(tgl_bayar)=CURDATE() AND metode_bayar='Cash' THEN jumlah ELSE 0 END),0) today_cash,
  COALESCE(SUM(CASE WHEN status_bayar='Success' AND DATE(tgl_bayar)=CURDATE() AND metode_bayar='QRIS' THEN jumlah ELSE 0 END),0) today_qris,
  COALESCE(SUM(CASE WHEN status_bayar='Success' AND DATE(tgl_bayar)=CURDATE() AND metode_bayar='Transfer' THEN jumlah ELSE 0 END),0) today_tf,
  COALESCE(SUM(CASE WHEN status_bayar='Success' AND DATE(tgl_bayar)=CURDATE() AND metode_bayar='E-Wallet' THEN jumlah ELSE 0 END),0) today_ew
  FROM tb_pembayaran")->fetch();

$pesananOpt = $pdo->query("SELECT p.id_pemesanan, t.nama AS tamu, p.status_pesanan,
  v.total_biaya, v.total_dibayar,
  (SELECT km.nomor_kamar FROM tb_detail_pemesanan dp JOIN tb_kamar km ON km.id_kamar=dp.id_kamar WHERE dp.id_pemesanan=p.id_pemesanan ORDER BY dp.id_detail LIMIT 1) AS kamar
  FROM tb_pemesanan p
  JOIN tb_tamu t ON t.id_tamu=p.id_tamu
  LEFT JOIN v_total_pemesanan v ON v.id_pemesanan=p.id_pemesanan
  ORDER BY p.tgl_pesan DESC, p.id_pemesanan DESC LIMIT 300")->fetchAll();

$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];
$payPendingCount = (int)($sum['c_pending'] ?? 0);

if (!function_exists('rp')) { function rp($n){ if($n===null||$n==='') return '-'; return 'Rp'.number_format((float)$n,0,',','.'); } }
if (!function_exists('initials')) { function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; } }
if (!function_exists('shortName')) { function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); } }
if (!function_exists('dmy')) { function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; } }
if (!function_exists('dtm')) { function dtm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y H:i',$t):'-'; } }
if (!function_exists('dtmin')) { function dtmin($d){ if(!$d) return ''; $t=strtotime($d); return $t?date('Y-m-d\\TH:i',$t):''; } }
if (!function_exists('payClass')) { function payClass($st){ return ['Pending'=>'p-warn','Success'=>'p-ok','Failed'=>'p-bad','Expired'=>'p-mute'][$st] ?? 'p-mute'; } }
if (!function_exists('stClass')) { function stClass($st){ return ['Pending'=>'p-warn','Confirmed'=>'p-info','Checked-in'=>'p-ok','Completed'=>'p-mute','Cancelled'=>'p-bad'][$st] ?? 'p-mute'; } }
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
    'trash'=>'<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/>',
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
<title>Pembayaran · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.fbar{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.fg{display:flex;flex-direction:column;gap:4px}
.fg label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.fg input,.fg select,.fg textarea{padding:9px 10px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit;font-size:13px}
.fg textarea{min-height:60px;resize:vertical}
.row{display:flex;gap:10px;flex-wrap:wrap}.row .fg{flex:1;min-width:150px}
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px;display:flex;gap:8px;align-items:center}
.notice.ok{color:var(--ok);border-color:rgba(74,222,128,.35);background:rgba(74,222,128,.08)}
.notice.err{color:var(--bad);border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
.actions{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.actions form{display:inline-flex;gap:6px;align-items:center;margin:0}
.actions select,.actions input{padding:6px 8px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font-size:12px}
.detail{font-size:12px;color:var(--muted);margin-top:4px}
.editbox{margin-top:8px;padding:10px;border:1px solid var(--line);border-radius:8px;background:var(--glass)}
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
      <a href="../pemesanan/"><span class="ic"><?= icon('booking') ?></span><span class="label">Pemesanan</span></a>
      <a href="../pemesanan/checkin.php"><span class="ic"><?= icon('key') ?></span><span class="label">Check-in / Check-out</span></a>
      <a href="../kamar/"><span class="ic"><?= icon('bed') ?></span><span class="label">Status Kamar</span></a>
      <a href="../kritik/"><span class="ic"><?= icon('msg') ?></span><span class="label">Kritik &amp; Saran</span></a>
      <a href="../log/"><span class="ic"><?= icon('log') ?></span><span class="label">Log Aktivitas</span></a>
      <div class="nav-group">Keuangan</div>
      <a class="on" href="./"><span class="ic"><?= icon('card') ?></span><span class="label">Pembayaran</span><?php if($payPendingCount>0): ?><span class="tag"><?= $payPendingCount ?></span><?php endif; ?></a>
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
      <label class="search"><?= icon('search','icon sm') ?><input form="filterForm" name="q" value="<?= e($q) ?>" placeholder="Cari ID bayar, pesanan, tamu, kamar…" aria-label="Cari"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
</header>

    <section class="page">
      <div class="ph hero">
        <div><h1>Kasir &amp; Pembayaran</h1><p>Pencatatan dan verifikasi pembayaran berdasarkan <b>tb_pembayaran</b> (metode, jenis, status, jumlah, waktu/batas bayar). Data terkait pemesanan, tamu, dan tagihan.</p></div>
        <div class="ph-act"><a class="btn ghost" href="../">Dashboard</a></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Penerimaan sukses hari ini <span><?= icon('money','icon sm') ?></span></div><div class="val" style="font-size:22px;color:var(--ok)"><?= e(rp($sum['today_success']??0)) ?></div><div class="note"><?= e(dmy($today)) ?> (status Success)</div></div>
        <div class="card glass stat"><div class="lbl">Menunggu verifikasi <span><?= icon('card','icon sm') ?></span></div><div class="val" style="color:var(--warn)"><?= (int)($sum['c_pending']??0) ?> <small>transaksi</small></div><div class="note">Nominal: <?= e(rp($sum['t_pending']??0)) ?></div></div>
        <div class="card glass stat"><div class="lbl">Total sukses (semua) <span><?= icon('check','icon sm') ?></span></div><div class="val" style="font-size:22px"><?= e(rp($sum['t_success']??0)) ?></div><div class="note"><?= (int)($sum['c_success']??0) ?> transaksi berhasil</div></div>
        <div class="card glass stat"><div class="lbl">Rincian hari ini <span><?= icon('chart','icon sm') ?></span></div><div class="val" style="font-size:16px">Cash <?= e(rp($sum['today_cash']??0)) ?></div><div class="note">QRIS <?= e(rp($sum['today_qris']??0)) ?> · TF <?= e(rp($sum['today_tf']??0)) ?> · E-Wallet <?= e(rp($sum['today_ew']??0)) ?></div></div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Catat Pembayaran Baru</h2><div class="sub">Simpan transaksi ke tb_pembayaran (metode: Cash/Transfer/QRIS/E-Wallet, jenis: DP/Pelunasan/Penuh)</div></div></div>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="add">
          <div class="row">
            <div class="fg" style="min-width:280px"><label>Pemesanan</label><select name="id_pemesanan" required>
              <option value="">Pilih pemesanan…</option>
              <?php foreach($pesananOpt as $po): ?><option value="<?= e($po['id_pemesanan']) ?>"><?= e($po['id_pemesanan']) ?> — <?= e($po['tamu']) ?><?= $po['kamar']?' (#'.e($po['kamar']).')':'' ?> · Tagihan <?= e(rp($po['total_biaya'])) ?> · Dibayar <?= e(rp($po['total_dibayar'])) ?></option><?php endforeach; ?>
            </select></div>
            <div class="fg"><label>Metode bayar</label><select name="metode_bayar" required>
              <option value="Cash">Cash</option><option value="Transfer">Transfer</option><option value="QRIS">QRIS</option><option value="E-Wallet">E-Wallet</option>
            </select></div>
            <div class="fg"><label>Jenis bayar</label><select name="jenis_bayar">
              <option value="Penuh">Penuh</option><option value="DP">DP</option><option value="Pelunasan">Pelunasan</option>
            </select></div>
          </div>
          <div class="row">
            <div class="fg"><label>Jumlah (Rp)</label><input type="number" name="jumlah" min="1" step="1" required></div>
            <div class="fg"><label>Status</label><select name="status_bayar">
              <option value="Pending">Pending</option><option value="Success">Success</option><option value="Failed">Failed</option><option value="Expired">Expired</option>
            </select></div>
            <div class="fg"><label>Batas bayar (opsional)</label><input type="datetime-local" name="batas_bayar"></div>
            <div class="fg"><label>Tgl bayar (opsional, otomatis jika Success)</label><input type="datetime-local" name="tgl_bayar"></div>
          </div>
          <div class="fg"><label>Catatan (opsional)</label><textarea name="catatan" placeholder="Catatan transaksi…"></textarea></div>
          <button class="btn" type="submit"><?= icon('plus','icon sm') ?> Simpan pembayaran</button>
        </form>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Daftar Pembayaran</h2><div class="sub"><?= count($rows) ?> data ditampilkan (maks 300) · Pending <?= (int)($sum['c_pending']??0) ?> · Success <?= (int)($sum['c_success']??0) ?> · Failed <?= (int)($sum['c_failed']??0) ?> · Expired <?= (int)($sum['c_expired']??0) ?></div></div></div>
        <form id="filterForm" method="get" class="fbar" style="margin-bottom:12px">
          <div class="fg"><label>Status</label><select name="status">
            <option value="all" <?= $statusF==='all'?'selected':'' ?>>Semua</option>
            <option value="Pending" <?= $statusF==='Pending'?'selected':'' ?>>Pending</option>
            <option value="Success" <?= $statusF==='Success'?'selected':'' ?>>Success</option>
            <option value="Failed" <?= $statusF==='Failed'?'selected':'' ?>>Failed</option>
            <option value="Expired" <?= $statusF==='Expired'?'selected':'' ?>>Expired</option>
          </select></div>
          <div class="fg"><label>Metode</label><select name="metode">
            <option value="all" <?= $metodeF==='all'?'selected':'' ?>>Semua</option>
            <option value="Cash" <?= $metodeF==='Cash'?'selected':'' ?>>Cash</option>
            <option value="Transfer" <?= $metodeF==='Transfer'?'selected':'' ?>>Transfer</option>
            <option value="QRIS" <?= $metodeF==='QRIS'?'selected':'' ?>>QRIS</option>
            <option value="E-Wallet" <?= $metodeF==='E-Wallet'?'selected':'' ?>>E-Wallet</option>
          </select></div>
          <div class="fg"><label>&nbsp;</label><button class="btn" type="submit"><?= icon('filter','icon sm') ?> Terapkan</button></div>
          <?php if($q!==''||$statusF!=='all'||$metodeF!=='all'): ?><div class="fg"><label>&nbsp;</label><a class="btn ghost" href="./">Reset</a></div><?php endif; ?>
        </form>
        <div class="tw"><table><thead><tr><th>ID / Waktu</th><th>Pemesanan & Tamu</th><th>Metode / Jenis</th><th>Jumlah</th><th>Status</th><th>Kelola</th></tr></thead><tbody>
          <?php if(!$rows): ?><tr><td colspan="6" class="empty">Tidak ada data pembayaran.</td></tr><?php endif; foreach($rows as $r): ?>
          <tr>
            <td><b><?= e($r['id_pembayaran']) ?></b><small>Bayar: <?= e(dtm($r['tgl_bayar'])) ?></small><?php if($r['batas_bayar']): ?><small>Batas: <?= e(dtm($r['batas_bayar'])) ?></small><?php endif; ?></td>
            <td><?= e($r['id_pemesanan']) ?><small><?= e($r['tamu']) ?><?= $r['nomor_kamar']?' · #'.e($r['nomor_kamar']):'' ?><?= $r['nama_kategori']?' '.e($r['nama_kategori']):'' ?></small><small><span class="pill <?= stClass($r['status_pesanan']) ?>"><?= e($r['status_pesanan']) ?></span> · Tagihan <?= e(rp($r['total_biaya'])) ?> · Dibayar <?= e(rp($r['total_dibayar'])) ?></small></td>
            <td><b><?= e($r['metode_bayar']) ?></b><small><?= e($r['jenis_bayar']) ?></small><?php if(!empty($r['catatan'])): ?><small><?= e(mb_strimwidth((string)$r['catatan'],0,80,'…')) ?></small><?php endif; ?></td>
            <td><b><?= e(rp($r['jumlah'])) ?></b></td>
            <td><span class="pill <?= payClass($r['status_bayar']) ?>"><?= e($r['status_bayar']) ?></span><small><?= e($r['admin_nama'] ?: '-') ?></small></td>
            <td>
              <div class="actions" style="margin-bottom:6px">
                <?php if($r['status_bayar']!=='Success'): ?>
                <form method="post" onsubmit="return confirm('Setujui pembayaran ini sebagai sukses? Semua pembayaran terkait pesanan akan disetujui.')">
                  <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="action" value="approve">
                  <input type="hidden" name="id_pembayaran" value="<?= e($r['id_pembayaran']) ?>">
                  <button class="btn sm" type="submit"><?= icon('check','icon sm') ?> Setujui Sukses</button>
                </form>
                <?php else: ?><span class="pill p-ok">Sukses</span><?php endif; ?>
              </div>
              <details>
                <summary class="btn ghost sm" style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;list-style:none"><?= icon('edit','icon sm') ?> Ubah Detail</summary>
                <div class="editbox">
                  <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id_pembayaran" value="<?= e($r['id_pembayaran']) ?>">
                    <div class="row">
                      <div class="fg"><label>Status</label><select name="status_bayar">
                        <option value="Pending" <?= $r['status_bayar']==='Pending'?'selected':'' ?>>Pending</option>
                        <option value="Success" <?= $r['status_bayar']==='Success'?'selected':'' ?>>Success (setujui semua)</option>
                        <option value="Failed" <?= $r['status_bayar']==='Failed'?'selected':'' ?>>Failed</option>
                        <option value="Expired" <?= $r['status_bayar']==='Expired'?'selected':'' ?>>Expired</option>
                      </select></div>
                      <div class="fg"><label>Tgl bayar (opsional)</label><input type="datetime-local" name="tgl_bayar" value="<?= e(dtmin($r['tgl_bayar'])) ?>"></div>
                    </div>
                    <div class="fg"><label>Catatan</label><textarea name="catatan"><?= e($r['catatan']) ?></textarea></div>
                    <div class="actions" style="margin-top:8px"><button class="btn sm" type="submit">Simpan</button></div>
                  </form>
                  <?php if($super): ?><form method="post" onsubmit="return confirm('Hapus data pembayaran ini?')" style="margin-top:8px"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id_pembayaran" value="<?= e($r['id_pembayaran']) ?>"><button class="btn ghost sm" type="submit"><?= icon('trash','icon sm') ?> Hapus</button></form><?php endif; ?>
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
