<?php
require_once __DIR__ . '/../../config/app.php';
super_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');
$now = date('H:i');

$msg=''; $err='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { $err = 'Sesi kedaluwarsa, silakan muat ulang.'; }
  else {
    $act = $_POST['action'] ?? '';
    try {
      if ($act === 'save_konten') {
        $kunci = trim($_POST['kunci_konten'] ?? '');
        $isi = (string)($_POST['isi'] ?? '');
        if ($kunci === '' || !preg_match('/^[a-zA-Z0-9_\-\.]{1,50}$/', $kunci)) { $err = 'Kunci konten tidak valid.'; }
        else {
          $st = $pdo->prepare("INSERT INTO tb_konten (kunci_konten,id_admin,isi,tgl_ubah) VALUES (?,?,?,NOW()) ON DUPLICATE KEY UPDATE isi=VALUES(isi), id_admin=VALUES(id_admin), tgl_ubah=NOW()");
          $st->execute([$kunci, $adm['id'], $isi]);
          $msg = 'Konten disimpan.';
        }
      } elseif ($act === 'del_konten') {
        $kunci = $_POST['kunci_konten'] ?? '';
        $pdo->prepare("DELETE FROM tb_konten WHERE kunci_konten=?")->execute([$kunci]);
        $msg = 'Konten dihapus.';
      } elseif ($act === 'add_pengumuman') {
        $id = trim($_POST['id_pengumuman'] ?? '');
        $judul = trim($_POST['judul'] ?? '');
        $isi = trim($_POST['isi'] ?? '');
        $tampil = isset($_POST['tampil']) ? 1 : 0;
        if ($id === '' || $judul === '' || $isi === '') { $err = 'ID, judul, dan isi pengumuman wajib diisi.'; }
        elseif (!preg_match('/^[A-Za-z0-9\-]{1,10}$/',$id)) { $err = 'Format ID pengumuman tidak valid.'; }
        else {
          $st = $pdo->prepare("INSERT INTO tb_pengumuman (id_pengumuman,id_admin,judul,isi,tampil,tgl_buat) VALUES (?,?,?,?,?,NOW())");
          $st->execute([$id, $adm['id'], $judul, $isi, $tampil]);
          $msg = 'Pengumuman ditambahkan.';
        }
      } elseif ($act === 'toggle_pengumuman') {
        $id = $_POST['id_pengumuman'] ?? '';
        $pdo->prepare("UPDATE tb_pengumuman SET tampil = IF(tampil=1,0,1), id_admin=? WHERE id_pengumuman=?")->execute([$adm['id'],$id]);
        $msg = 'Status tampil pengumuman diperbarui.';
      } elseif ($act === 'del_pengumuman') {
        $id = $_POST['id_pengumuman'] ?? '';
        $pdo->prepare("DELETE FROM tb_pengumuman WHERE id_pengumuman=?")->execute([$id]);
        $msg = 'Pengumuman dihapus.';
      } elseif ($act === 'add_galeri') {
        $id = trim($_POST['id_foto'] ?? '');
        $nama = trim($_POST['nama_berkas'] ?? '');
        $caption = trim($_POST['caption'] ?? '');
        $urutan = (int)($_POST['urutan'] ?? 0);
        $jenis = trim($_POST['jenis'] ?? '');
        $id_kat = trim($_POST['id_kategori'] ?? '');
        $uploadedPath = null;
        if (isset($_FILES['berkas_foto']) && is_array($_FILES['berkas_foto']) && ($_FILES['berkas_foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
          $f = $_FILES['berkas_foto'];
          if ($f['error'] !== UPLOAD_ERR_OK) { $err = 'Gagal mengunggah file foto.'; }
          elseif (($f['size'] ?? 0) > 5 * 1024 * 1024) { $err = 'Ukuran foto maksimal 5 MB.'; }
          else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $f['tmp_name']) : mime_content_type($f['tmp_name']);
            if ($finfo) finfo_close($finfo);
            $extMap = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $ext = $extMap[$mime] ?? strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg','jpeg','png','webp'], true)) { $err = 'Format foto harus JPG, PNG, atau WebP.'; }
            else {
              $dirFs = __DIR__ . '/../../uploads/galeri';
              if (!is_dir($dirFs)) @mkdir($dirFs, 0777, true);
              $safeBase = preg_replace('/[^A-Za-z0-9\-]+/','-', $id !== '' ? $id : 'galeri');
              $fname = $safeBase . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . ($ext==='jpeg'?'jpg':$ext);
              if (move_uploaded_file($f['tmp_name'], $dirFs . '/' . $fname)) {
                $uploadedPath = 'uploads/galeri/' . $fname;
              } else { $err = 'Gagal menyimpan file foto ke server.'; }
            }
          }
        }
        if (!$err && $uploadedPath) { $nama = $uploadedPath; }
        if (!$err && ($id === '' || $nama === '')) { $err = 'ID foto wajib diisi dan pilih file foto (atau isi nama berkas).'; }
        elseif (!$err && !preg_match('/^[A-Za-z0-9\-]{1,10}$/',$id)) { $err = 'Format ID foto tidak valid.'; }
        elseif (!$err) {
          $st = $pdo->prepare("INSERT INTO tb_galeri (id_foto,id_admin,nama_berkas,caption,urutan,jenis,id_kategori) VALUES (?,?,?,?,?,?,?)");
          $st->execute([$id,$adm['id'],$nama,$caption!==''?$caption:null,$urutan,$jenis!==''?$jenis:null,$id_kat!==''?$id_kat:null]);
          $msg = $uploadedPath ? 'Foto berhasil diunggah dan data galeri ditambahkan.' : 'Data galeri ditambahkan.';
        } elseif ($uploadedPath) { @unlink(__DIR__ . '/../../' . $uploadedPath); }
      } elseif ($act === 'edit_galeri') {
        $id = trim($_POST['id_foto'] ?? '');
        $caption = trim($_POST['caption'] ?? '');
        $urutan = (int)($_POST['urutan'] ?? 0);
        $jenis = trim($_POST['jenis'] ?? '');
        $id_kat = trim($_POST['id_kategori'] ?? '');
        $nama = trim($_POST['nama_berkas'] ?? '');
        if ($id === '' || strpos($id,'ASET-')===0) { $err = 'Data galeri tidak valid untuk diubah.'; }
        else {
          $st0 = $pdo->prepare("SELECT nama_berkas FROM tb_galeri WHERE id_foto=?");
          $st0->execute([$id]);
          $cur = $st0->fetch();
          if (!$cur) { $err = 'Data galeri tidak ditemukan.'; }
          else {
            $namaFinal = $nama !== '' ? $nama : ($cur['nama_berkas'] ?? '');
            $uploadedPath = null;
            $oldPath = $cur['nama_berkas'] ?? '';
            if (isset($_FILES['berkas_foto']) && is_array($_FILES['berkas_foto']) && ($_FILES['berkas_foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
              $f = $_FILES['berkas_foto'];
              if ($f['error'] !== UPLOAD_ERR_OK) { $err = 'Gagal mengunggah file foto baru.'; }
              elseif (($f['size'] ?? 0) > 5 * 1024 * 1024) { $err = 'Ukuran foto maksimal 5 MB.'; }
              else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = $finfo ? finfo_file($finfo, $f['tmp_name']) : mime_content_type($f['tmp_name']);
                if ($finfo) finfo_close($finfo);
                $extMap = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                $ext = $extMap[$mime] ?? strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg','jpeg','png','webp'], true)) { $err = 'Format foto harus JPG, PNG, atau WebP.'; }
                else {
                  $dirFs = __DIR__ . '/../../uploads/galeri';
                  if (!is_dir($dirFs)) @mkdir($dirFs, 0777, true);
                  $safeBase = preg_replace('/[^A-Za-z0-9\-]+/','-', $id);
                  $fname = $safeBase . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . ($ext==='jpeg'?'jpg':$ext);
                  if (move_uploaded_file($f['tmp_name'], $dirFs . '/' . $fname)) {
                    $uploadedPath = 'uploads/galeri/' . $fname;
                    $namaFinal = $uploadedPath;
                  } else { $err = 'Gagal menyimpan file foto baru ke server.'; }
                }
              }
            }
            if (!$err) {
              if ($namaFinal === '') { $err = 'Nama berkas/path foto tidak boleh kosong.'; }
              else {
                $st = $pdo->prepare("UPDATE tb_galeri SET id_admin=?, nama_berkas=?, caption=?, urutan=?, jenis=?, id_kategori=? WHERE id_foto=?");
                $st->execute([$adm['id'],$namaFinal,$caption!==''?$caption:null,$urutan,$jenis!==''?$jenis:null,$id_kat!==''?$id_kat:null,$id]);
                if ($uploadedPath && $oldPath && $oldPath !== $uploadedPath && strpos($oldPath,'uploads/galeri/')===0) {
                  $oldFs = __DIR__ . '/../../' . $oldPath;
                  if (is_file($oldFs)) @unlink($oldFs);
                }
                $msg = $uploadedPath ? 'Foto/caption galeri diperbarui (foto diganti).' : 'Data/caption galeri diperbarui.';
              }
            } elseif ($uploadedPath) { @unlink(__DIR__ . '/../../' . $uploadedPath); }
          }
        }
      } elseif ($act === 'del_galeri') {
        $id = $_POST['id_foto'] ?? '';
        $st0 = $pdo->prepare("SELECT nama_berkas FROM tb_galeri WHERE id_foto=?");
        $st0->execute([$id]);
        $cur = $st0->fetch();
        $pdo->prepare("DELETE FROM tb_galeri WHERE id_foto=?")->execute([$id]);
        if ($cur && !empty($cur['nama_berkas']) && strpos($cur['nama_berkas'],'uploads/galeri/')===0) {
          $fs = __DIR__ . '/../../' . $cur['nama_berkas'];
          if (is_file($fs)) @unlink($fs);
        }
        $msg = 'Data galeri dihapus.';
      }
    } catch (Throwable $e) {
      $err = 'Gagal memproses data. Pastikan ID unik dan data valid.';
    }
  }
}

$konten = $pdo->query("SELECT k.*, a.nama AS admin_nama FROM tb_konten k LEFT JOIN tb_admin a ON a.id_admin=k.id_admin ORDER BY k.kunci_konten")->fetchAll();
$pengumuman = $pdo->query("SELECT p.*, a.nama AS admin_nama FROM tb_pengumuman p LEFT JOIN tb_admin a ON a.id_admin=p.id_admin ORDER BY p.tgl_buat DESC, p.id_pengumuman DESC")->fetchAll();
$galeri = $pdo->query("SELECT g.*, a.nama AS admin_nama, kk.nama_kategori FROM tb_galeri g LEFT JOIN tb_admin a ON a.id_admin=g.id_admin LEFT JOIN tb_kategori_kamar kk ON kk.id_kategori=g.id_kategori ORDER BY g.urutan ASC, g.id_foto ASC")->fetchAll();
$kategoriList = $pdo->query("SELECT id_kategori, nama_kategori FROM tb_kategori_kamar ORDER BY nama_kategori")->fetchAll();
// foto tipe kamar bawaan (aset lokal) agar tampil di admin juga
$fotoAset = [
  ['id_foto'=>'ASET-DLX','nama_berkas'=>'assets/img/kamar/deluxe.jpeg','jenis'=>'kamar','id_kategori'=>'DLX','nama_kategori'=>'Deluxe Room','urutan'=>-3,'admin_nama'=>'Aset'],
  ['id_foto'=>'ASET-SMT','nama_berkas'=>'assets/img/kamar/smart.jpeg','jenis'=>'kamar','id_kategori'=>'SMT','nama_kategori'=>'Smart Room','urutan'=>-2,'admin_nama'=>'Aset'],
  ['id_foto'=>'ASET-SUP','nama_berkas'=>'assets/img/kamar/superior.jpeg','jenis'=>'kamar','id_kategori'=>'SUP','nama_kategori'=>'Superior Room','urutan'=>-1,'admin_nama'=>'Aset'],
];
$galeriTampil = array_merge($fotoAset, $galeri);

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; }
function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); }
function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; }
function dtm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y H:i',$t):'-'; }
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
    'edit'=>'<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    'eye'=>'<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'img'=>'<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="M21 16l-5-5-4 4-2-2-5 5"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Konten Website · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.grid2c{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.stack{display:grid;gap:14px}
.fg{display:flex;flex-direction:column;gap:4px;margin-bottom:10px}
.fg label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.fg input,.fg textarea,.fg select{padding:9px 10px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit;font-size:13px}
.fg textarea{min-height:90px;resize:vertical}
.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
.row .fg{flex:1;min-width:160px;margin-bottom:0}
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px;display:flex;gap:8px;align-items:center}
.notice.ok{color:var(--ok);border-color:rgba(74,222,128,.35);background:rgba(74,222,128,.08)}
.notice.err{color:var(--bad);border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
.mono{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;font-size:12px}
.chk{display:inline-flex;align-items:center;gap:6px;font-size:13px;color:var(--muted)}
.actions{display:flex;gap:6px;flex-wrap:wrap}
@media(max-width:1000px){.grid2c{grid-template-columns:1fr}}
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
      <a href="../pembatalan/"><span class="ic"><?= icon('refund') ?></span><span class="label">Pembatalan &amp; Refund</span><?php if($refundReq>0): ?><span class="tag"><?= $refundReq ?></span><?php endif; ?></a>
      <a href="../laporan/"><span class="ic"><?= icon('chart') ?></span><span class="label">Laporan Keuangan</span></a>
      <div class="nav-group">Pengelolaan</div>
      <a href="../kamar/tipe.php"><span class="ic"><?= icon('money') ?></span><span class="label">Tarif &amp; Tipe Kamar</span></a>
      <a class="on" href="konten.php"><span class="ic"><?= icon('globe') ?></span><span class="label">Konten Website</span></a>
      <a href="./"><span class="ic"><?= icon('settings') ?></span><span class="label">Pengaturan Sistem</span></a>
    </nav>
    <div class="side-foot"><span class="dot"></span><span class="label"><?= e(dmy($today)) ?> · <?= e($now) ?> WIB</span></div>
  </aside>

  <div class="main">
    <header class="top glass">
      <button class="ibtn menu-btn" id="menuBtn" type="button" aria-label="Menu" aria-expanded="false"><?= icon('menu') ?></button>
      <label class="search"><?= icon('search','icon sm') ?><input placeholder="Cari…" aria-label="Cari"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon('crown','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
</header>

    <section class="page">
      <div class="ph hero">
        <div><h1>Konten Website</h1><p>Kelola konten publik yang tersimpan di database: konten teks (key-value), pengumuman/berita, dan galeri foto. Akses Super Admin.</p></div>
        <div class="ph-act"><a class="btn ghost" href="../">Dashboard</a></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Konten teks <span><?= icon('globe','icon sm') ?></span></div><div class="val"><?= count($konten) ?> <small>item</small></div><div class="note">Data tersimpan per kunci</div></div>
        <div class="card glass stat"><div class="lbl">Pengumuman <span><?= icon('msg','icon sm') ?></span></div><div class="val"><?= count($pengumuman) ?> <small>item</small></div><div class="note"><?= count(array_filter($pengumuman,fn($p)=>$p['tampil'])) ?> ditampilkan</div></div>
        <div class="card glass stat"><div class="lbl">Galeri foto <span><?= icon('img','icon sm') ?></span></div><div class="val"><?= count($galeriTampil) ?> <small>item</small></div><div class="note">Termasuk aset foto tipe kamar</div></div>
        <div class="card glass stat"><div class="lbl">Kategori kamar <span><?= icon('bed','icon sm') ?></span></div><div class="val"><?= count($kategoriList) ?> <small>kategori</small></div><div class="note">Referensi galeri</div></div>
      </div>

      <div class="grid2c">
        <div class="stack">
          <div class="card glass">
            <div class="card-h"><div><h2>Konten teks (Key–Value)</h2><div class="sub">Tambah atau perbarui konten berdasarkan kunci</div></div></div>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="save_konten">
              <div class="row">
                <div class="fg"><label>Kunci konten (unik)</label><input name="kunci_konten" maxlength="50" placeholder="mis. hero_title, banner_promo, kontak_alamat" required></div>
              </div>
              <div class="fg"><label>Isi konten</label><textarea name="isi" placeholder="Teks/HTML/keterangan konten…"></textarea></div>
              <button class="btn" type="submit"><?= icon('plus','icon sm') ?> Simpan konten</button>
            </form>
          </div>

          <div class="card glass">
            <div class="card-h"><div><h2>Daftar konten</h2><div class="sub"><?= count($konten) ?> item tersimpan</div></div></div>
            <div class="tw"><table><thead><tr><th>Kunci</th><th>Isi</th><th>Diubah</th><th>Aksi</th></tr></thead><tbody>
              <?php if(!$konten): ?><tr><td colspan="4" class="empty">Belum ada konten.</td></tr><?php endif; foreach($konten as $k): ?>
              <tr>
                <td><b class="mono"><?= e($k['kunci_konten']) ?></b><small><?= e($k['admin_nama'] ?? '-') ?></small></td>
                <td><div style="max-width:360px;white-space:pre-wrap"><?= e(mb_strimwidth((string)($k['isi']??''),0,180,'…')) ?></div></td>
                <td><?= e(dtm($k['tgl_ubah'])) ?></td>
                <td><div class="actions">
                  <form method="post" onsubmit="return confirm('Hapus konten ini?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="del_konten"><input type="hidden" name="kunci_konten" value="<?= e($k['kunci_konten']) ?>"><button class="btn ghost sm" type="submit" title="Hapus"><?= icon('trash','icon sm') ?></button></form>
                </div></td>
              </tr>
              <?php endforeach; ?>
            </tbody></table></div>
          </div>
        </div>

        <div class="stack">
          <div class="card glass">
            <div class="card-h"><div><h2>Tambah pengumuman</h2><div class="sub">Berita/pengumuman untuk website</div></div></div>
            <form method="post">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="add_pengumuman">
              <div class="row">
                <div class="fg" style="max-width:180px"><label>ID (unik)</label><input name="id_pengumuman" maxlength="10" placeholder="mis. PG-001" required></div>
                <div class="fg"><label>Judul</label><input name="judul" maxlength="150" placeholder="Judul pengumuman" required></div>
              </div>
              <div class="fg"><label>Isi</label><textarea name="isi" placeholder="Isi pengumuman…" required></textarea></div>
              <div class="row"><label class="chk"><input type="checkbox" name="tampil" checked> Tampilkan di website</label><button class="btn" type="submit"><?= icon('plus','icon sm') ?> Tambah</button></div>
            </form>
          </div>

          <div class="card glass">
            <div class="card-h"><div><h2>Tambah galeri</h2><div class="sub">Data berkas foto (nama berkas/urutan/jenis/kategori)</div></div></div>
            <form method="post" enctype="multipart/form-data">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="add_galeri">
              <div class="row">
                <div class="fg" style="max-width:160px"><label>ID foto</label><input name="id_foto" maxlength="10" placeholder="GF-001" required></div>
                <div class="fg"><label>Unggah foto</label><input type="file" name="berkas_foto" accept="image/jpeg,image/png,image/webp"></div>
              </div>
              <div class="row">
                <div class="fg"><label>Nama berkas / path (opsional jika unggah)</label><input name="nama_berkas" maxlength="255" placeholder="otomatis dari unggahan, atau isi path/nama berkas"></div>
              </div>
              <div class="fg"><label>Caption / Keterangan foto</label><input name="caption" maxlength="255" placeholder="mis. Suasana kamar, Lobi hotel, Area parkir—"></div>
              <div class="row">
                <div class="fg"><label>Urutan</label><input type="number" name="urutan" value="0"></div>
                <div class="fg"><label>Jenis</label><input name="jenis" maxlength="30" placeholder="banner / kamar / fasilitas"></div>
                <div class="fg"><label>Kategori kamar</label><select name="id_kategori"><option value="">- (opsional) -</option><?php foreach($kategoriList as $kk): ?><option value="<?= e($kk['id_kategori']) ?>"><?= e($kk['nama_kategori']) ?> (<?= e($kk['id_kategori']) ?>)</option><?php endforeach; ?></select></div>
              </div>
              <button class="btn" type="submit"><?= icon('plus','icon sm') ?> Unggah & tambah galeri</button>
              <div class="mini" style="margin-top:8px;color:var(--muted);font-size:12px">Pilih file foto (JPG/PNG/WebP, maks 5 MB) untuk diunggah ke server; nama berkas/path akan tersimpan otomatis. Isi caption/keterangan agar foto mudah dikenali di website. Anda juga bisa mengisi path/nama berkas manual tanpa unggah.</div>
            </form>
          </div>
        </div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Pengumuman / Berita</h2><div class="sub"><?= count($pengumuman) ?> item</div></div></div>
        <div class="tw"><table><thead><tr><th>ID</th><th>Judul & Isi</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead><tbody>
          <?php if(!$pengumuman): ?><tr><td colspan="5" class="empty">Belum ada pengumuman.</td></tr><?php endif; foreach($pengumuman as $p): ?>
          <tr>
            <td><b><?= e($p['id_pengumuman']) ?></b><small><?= e($p['admin_nama'] ?? '-') ?></small></td>
            <td><b><?= e($p['judul']) ?></b><small style="white-space:pre-wrap"><?= e(mb_strimwidth((string)$p['isi'],0,220,'…')) ?></small></td>
            <td><span class="pill <?= $p['tampil']?'p-ok':'p-mute' ?>"><?= $p['tampil']?'Tampil':'Disembunyikan' ?></span></td>
            <td><?= e(dtm($p['tgl_buat'])) ?></td>
            <td><div class="actions">
              <form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle_pengumuman"><input type="hidden" name="id_pengumuman" value="<?= e($p['id_pengumuman']) ?>"><button class="btn ghost sm" type="submit" title="Ubah tampil/sembunyi"><?= icon('eye','icon sm') ?></button></form>
              <form method="post" onsubmit="return confirm('Hapus pengumuman ini?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="del_pengumuman"><input type="hidden" name="id_pengumuman" value="<?= e($p['id_pengumuman']) ?>"><button class="btn ghost sm" type="submit" title="Hapus"><?= icon('trash','icon sm') ?></button></form>
            </div></td>
          </tr>
          <?php endforeach; ?>
        </tbody></table></div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Galeri Foto</h2><div class="sub"><?= count($galeriTampil) ?> item (termasuk aset foto tipe kamar). Foto dapat diganti dan caption dapat diubah (item non-aset).</div></div></div>
        <div class="tw"><table><thead><tr><th>ID & Foto</th><th>Caption / Keterangan</th><th>Jenis</th><th>Kategori</th><th>Urutan</th><th>Kelola</th></tr></thead><tbody>
          <?php if(!$galeriTampil): ?><tr><td colspan="6" class="empty">Belum ada data galeri.</td></tr><?php endif; foreach($galeriTampil as $g): $isAset = strpos((string)$g['id_foto'],'ASET-')===0; ?>
          <tr>
            <td><?php $nb=(string)$g['nama_berkas']; $isImg=preg_match('/\.(jpe?g|png|webp)$/i',$nb) || strpos($nb,'uploads/galeri/')===0 || strpos($nb,'assets/img/')===0; ?>
              <b><?= e($g['id_foto']) ?></b><small><?= e($g['admin_nama'] ?? '-') ?></small>
              <?php if($nb!==''): $href = preg_match('~^https?://~',$nb)?$nb:BASE_URL.'/'.ltrim($nb,'/'); ?>
                <?php if($isImg): ?><div style="margin-top:6px"><img src="<?= e($href) ?>" alt="<?= e($g['caption'] ?? '') ?>" style="width:96px;height:64px;object-fit:cover;object-position:center;border-radius:6px;border:1px solid var(--line)"></div><?php endif; ?>
                <div style="margin-top:4px"><a href="<?= e($href) ?>" target="_blank" rel="noopener" style="font-size:12px;color:var(--accent)">Lihat foto</a></div>
                <div class="mono" style="font-size:11px;opacity:.75;word-break:break-all;max-width:220px"><?= e($nb) ?></div>
              <?php endif; ?>
            </td>
            <td style="min-width:180px"><?= e(($g['caption'] ?? '') !== '' ? $g['caption'] : '-') ?></td>
            <td><?= e($g['jenis'] ?: '-') ?></td>
            <td><?= e($g['nama_kategori'] ?: ($g['id_kategori'] ?: '-')) ?></td>
            <td><?= (int)$g['urutan'] ?></td>
            <td>
              <?php if($isAset): ?>
                <span class="pill p-mute">Aset bawaan</span>
              <?php else: ?>
                <details>
                  <summary class="btn ghost sm" style="cursor:pointer;list-style:none;display:inline-flex;align-items:center;gap:4px"><?= icon('edit','icon sm') ?> Ubah</summary>
                  <form method="post" enctype="multipart/form-data" style="margin-top:8px;display:grid;gap:6px;min-width:260px;padding:10px;border:1px solid var(--glass-border);border-radius:8px;background:var(--glass2)">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="edit_galeri">
                    <input type="hidden" name="id_foto" value="<?= e($g['id_foto']) ?>">
                    <div class="fg" style="margin:0"><label>Ganti foto (opsional)</label><input type="file" name="berkas_foto" accept="image/jpeg,image/png,image/webp"></div>
                    <div class="fg" style="margin:0"><label>Nama berkas / path</label><input name="nama_berkas" maxlength="255" value="<?= e($nb) ?>"></div>
                    <div class="fg" style="margin:0"><label>Caption / keterangan</label><input name="caption" maxlength="255" value="<?= e($g['caption'] ?? '') ?>" placeholder="Keterangan foto"></div>
                    <div class="row" style="gap:6px">
                      <div class="fg" style="margin:0;min-width:70px;max-width:90px"><label>Urutan</label><input type="number" name="urutan" value="<?= (int)$g['urutan'] ?>"></div>
                      <div class="fg" style="margin:0;min-width:100px"><label>Jenis</label><input name="jenis" maxlength="30" value="<?= e($g['jenis'] ?? '') ?>"></div>
                    </div>
                    <div class="fg" style="margin:0"><label>Kategori kamar</label><select name="id_kategori"><option value="">- (opsional) -</option><?php foreach($kategoriList as $kk): ?><option value="<?= e($kk['id_kategori']) ?>" <?= ($g['id_kategori']??'')===$kk['id_kategori']?'selected':'' ?>><?= e($kk['nama_kategori']) ?> (<?= e($kk['id_kategori']) ?>)</option><?php endforeach; ?></select></div>
                    <button class="btn sm" type="submit"><?= icon('check','icon sm') ?> Simpan perubahan</button>
                  </form>
                </details>
                <form method="post" onsubmit="return confirm('Hapus data galeri ini?')" style="margin-top:6px"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="del_galeri"><input type="hidden" name="id_foto" value="<?= e($g['id_foto']) ?>"><button class="btn ghost sm" type="submit" title="Hapus"><?= icon('trash','icon sm') ?> Hapus</button></form>
              <?php endif; ?>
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
