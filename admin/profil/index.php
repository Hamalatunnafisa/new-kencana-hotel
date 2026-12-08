<?php
require_once __DIR__ . '/../../config/app.php';
admin_login_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');
$now = date('H:i');
$msg=''; $err='';

$st = $pdo->prepare("SELECT id_admin, nama, username, peran, status_aktif, last_login, dibuat_pada, foto_profil FROM tb_admin WHERE id_admin = ? LIMIT 1");
$st->execute([$adm['id']]);
$me = $st->fetch();
if (!$me) { http_response_code(404); exit('Profil tidak ditemukan.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $err = 'Sesi kedaluwarsa, silakan muat ulang.';
  } else {
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $pass1 = (string)($_POST['password_baru'] ?? '');
    $pass2 = (string)($_POST['password_konfirmasi'] ?? '');
    $hapusFoto = isset($_POST['hapus_foto']) && $_POST['hapus_foto'] === '1';
    $fotoBaru = null; $fotoPathRel = $me['foto_profil'];

    if ($nama === '' || $username === '') {
      $err = 'Nama dan username wajib diisi.';
    } elseif (strlen($username) < 3) {
      $err = 'Username minimal 3 karakter.';
    } elseif ($pass1 !== '' && strlen($pass1) < 6) {
      $err = 'Password baru minimal 6 karakter.';
    } elseif ($pass1 !== $pass2) {
      $err = 'Konfirmasi password baru tidak cocok.';
    } else {
      // handle upload (cropped base64 from in-page editor takes priority)
      $cropped = trim((string)($_POST['foto_profil_cropped'] ?? ''));
      if (!$err && $cropped !== '' && preg_match('/^data:image\/(png|jpeg|jpg|webp);base64,/', $cropped, $m)) {
        $raw = substr($cropped, strpos($cropped, ',') + 1);
        $bin = base64_decode(strtr($raw, ' ', '+'), true);
        if ($bin === false || strlen($bin) < 64) {
          $err = 'Data foto hasil crop tidak valid.';
        } elseif (strlen($bin) > 2 * 1024 * 1024) {
          $err = 'Ukuran foto profil maksimal 2 MB.';
        } else {
          $extMap = ['png'=>'png','jpeg'=>'jpg','jpg'=>'jpg','webp'=>'webp'];
          $ext = $extMap[strtolower($m[1])] ?? 'jpg';
          $dirFs = __DIR__ . '/../../uploads/profil';
          if (!is_dir($dirFs)) { @mkdir($dirFs, 0777, true); }
          $fname = 'admin_' . preg_replace('/[^A-Za-z0-9_-]/','', (string)$adm['id']) . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
          $destFs = $dirFs . '/' . $fname;
          if (@file_put_contents($destFs, $bin) !== false) {
            $fotoBaru = 'uploads/profil/' . $fname;
          } else {
            $err = 'Gagal menyimpan file foto profil.';
          }
        }
      } elseif (!$err && isset($_FILES['foto_profil']) && is_array($_FILES['foto_profil']) && ($_FILES['foto_profil']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['foto_profil'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
          $err = 'Gagal mengunggah foto profil.';
        } elseif (($f['size'] ?? 0) > 2 * 1024 * 1024) {
          $err = 'Ukuran foto profil maksimal 2 MB.';
        } else {
          $tmp = $f['tmp_name'];
          $info = @getimagesize($tmp);
          $mime = $info['mime'] ?? '';
          $extMap = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
          if (!isset($extMap[$mime])) {
            $err = 'Format foto harus JPG, PNG, atau WebP.';
          } else {
            $ext = $extMap[$mime];
            $dirFs = __DIR__ . '/../../uploads/profil';
            if (!is_dir($dirFs)) { @mkdir($dirFs, 0777, true); }
            $fname = 'admin_' . preg_replace('/[^A-Za-z0-9_-]/','', (string)$adm['id']) . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            $destFs = $dirFs . '/' . $fname;
            if (@move_uploaded_file($tmp, $destFs)) {
              $fotoBaru = 'uploads/profil/' . $fname;
            } else {
              $err = 'Gagal menyimpan file foto profil.';
            }
          }
        }
      }

      if (!$err) {
        try {
          $cek = $pdo->prepare("SELECT COUNT(*) FROM tb_admin WHERE username = ? AND id_admin <> ?");
          $cek->execute([$username, $adm['id']]);
          if ($cek->fetchColumn()) {
            $err = 'Username sudah digunakan admin lain.';
            if ($fotoBaru) { @unlink(__DIR__ . '/../../' . $fotoBaru); $fotoBaru = null; }
          } else {
            $oldFoto = $me['foto_profil'];
            $newFoto = $oldFoto;
            if ($fotoBaru) { $newFoto = $fotoBaru; }
            elseif ($hapusFoto) { $newFoto = null; }

            $changed = [];
            if ($nama !== (string)$me['nama']) $changed[] = 'nama';
            if ($username !== (string)$me['username']) $changed[] = 'username';
            if ($pass1 !== '') $changed[] = 'password';
            if ($newFoto !== $oldFoto) $changed[] = 'foto_profil';
            $logChanged = array_values(array_diff($changed, ['foto_profil']));

            $pdo->beginTransaction();
            if ($pass1 !== '') {
              $hash = password_hash($pass1, PASSWORD_DEFAULT);
              $up = $pdo->prepare("UPDATE tb_admin SET nama=?, username=?, password=?, foto_profil=? WHERE id_admin=?");
              $up->execute([$nama, $username, $hash, $newFoto, $adm['id']]);
            } else {
              $up = $pdo->prepare("UPDATE tb_admin SET nama=?, username=?, foto_profil=? WHERE id_admin=?");
              $up->execute([$nama, $username, $newFoto, $adm['id']]);
            }

            if ($logChanged) {
              $ket = 'Memperbarui profil: ' . implode(', ', $logChanged);
              $log = $pdo->prepare("INSERT INTO tb_log_aktivitas (id_admin, aksi, nama_tabel, id_data, keterangan, waktu) VALUES (?,?,?,?,?,NOW())");
              $log->execute([$adm['id'], 'UPDATE_PROFIL', 'tb_admin', $adm['id'], $ket]);
            }
            $pdo->commit();

            // cleanup old photo file if replaced/removed
            if ($oldFoto && $oldFoto !== $newFoto) {
              $oldFs = __DIR__ . '/../../' . ltrim($oldFoto,'/');
              $real = realpath($oldFs); $base = realpath(__DIR__ . '/../../uploads/profil');
              if ($real && $base && strpos($real, $base) === 0 && is_file($real)) { @unlink($real); }
            }

            $_SESSION['admin']['nama'] = $nama;
            $_SESSION['admin']['username'] = $username;
            $_SESSION['admin']['foto_profil'] = $newFoto;
            $adm = admin_user();
            $msg = $changed ? 'Profil berhasil diperbarui.' : 'Tidak ada perubahan pada profil.';
            $st->execute([$adm['id']]);
            $me = $st->fetch();
          }
        } catch (Throwable $e) {
          if ($pdo->inTransaction()) $pdo->rollBack();
          if ($fotoBaru) { @unlink(__DIR__ . '/../../' . $fotoBaru); }
          $err = 'Gagal menyimpan perubahan profil. Pastikan data valid dan skema database sudah diperbarui (kolom foto_profil).';
        }
      } elseif ($fotoBaru) {
        @unlink(__DIR__ . '/../../' . $fotoBaru);
      }
    }
  }
}

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; }
function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); }
function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; }
function dtm($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y H:i',$t):'-'; }
$ini = initials($adm['nama']); $nmShort = shortName($adm['nama']);
$roleLabel = $adm['peran']; $roleKey = $super ? 'super' : 'staff';
$fotoUrl = !empty($me['foto_profil']) ? (BASE_URL . '/' . ltrim($me['foto_profil'],'/')) : '';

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
    'user'=>'<path d="M20 21a8 8 0 1 0-16 0"/><circle cx="12" cy="7" r="4"/>',
    'check'=>'<path d="M20 6 9 17l-5-5"/>',
    'edit'=>'<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
    'cam'=>'<path d="M14.5 4h-5L8 6H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-3z"/><circle cx="12" cy="13" r="3.5"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Profil Saya · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<style>
.gridp{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.4fr);gap:14px}
.stack{display:grid;gap:14px}
.fg{display:flex;flex-direction:column;gap:5px;margin-bottom:12px}
.fg label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.fg input{padding:10px 12px;border-radius:10px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit;font-size:14px}
.fg input:focus{outline:none;border-color:var(--accent)}
.fg input[readonly]{opacity:.8;cursor:not-allowed}
.hint{font-size:12px;color:var(--muted);margin-top:2px}
.kv{display:grid;grid-template-columns:140px 1fr;gap:8px 12px;font-size:13px}
.kv .k{color:var(--muted)}.kv .v{font-weight:600;word-break:break-word}
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px;display:flex;gap:8px;align-items:center}
.notice.ok{color:var(--ok);border-color:rgba(74,222,128,.35);background:rgba(74,222,128,.08)}
.notice.err{color:var(--bad);border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
.profhero{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
.bigav{width:72px;height:72px;border-radius:20px;display:grid;place-items:center;font-size:24px;font-weight:700;background:var(--accent);color:var(--accent-ink);flex:0 0 auto;overflow:hidden}
.bigav img{width:100%;height:100%;object-fit:cover;display:block}
.frow{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.pv{width:64px;height:64px;border-radius:16px;object-fit:cover;border:1px solid var(--glass-border);background:var(--glass2)}
.cropwrap{display:none;margin-top:12px;padding:12px;border:1px solid var(--glass-border);border-radius:12px;background:var(--glass)}
.cropbox{max-height:360px;overflow:hidden;border-radius:10px;background:#111}
.cropbox img{max-width:100%;display:block}
.croptools{display:flex;flex-wrap:wrap;gap:8px;margin-top:10px;align-items:center}
.croptools .btn{padding:7px 12px;font-size:12px}
.cropnote{font-size:12px;color:var(--muted);margin-top:8px}
@media(max-width:900px){.gridp{grid-template-columns:1fr}.kv{grid-template-columns:1fr}.kv .k{margin-top:6px}.cropbox{max-height:280px}}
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
      <label class="search"><?= icon('search','icon sm') ?><input placeholder="Cari…" aria-label="Cari"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="./" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
    </header>

    <section class="page">
      <div class="ph hero">
        <div>
          <h1>Profil Admin</h1>
        </div>
        <div class="ph-act"><a class="btn ghost" href="../">Dashboard</a></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>

      <div class="gridp">
        <div class="card glass">
          <div class="card-h"><div><h2>Detail Akun</h2><div class="sub">Informasi profil dari basis data</div></div></div>
          <div class="profhero" style="margin:6px 0 14px">
            <div class="bigav"><?php if($fotoUrl): ?><img src="<?= e($fotoUrl) ?>" alt=""><?php else: ?><?= e(initials($me['nama'])) ?><?php endif; ?></div>
            <div>
              <div style="font-size:18px;font-weight:700"><?= e($me['nama']) ?></div>
              <div class="muted" style="margin-top:4px">@<?= e($me['username']) ?> · <?= e($me['peran']) ?></div>
            </div>
          </div>
          <div class="kv">
            <div class="k">ID Admin</div><div class="v"><?= e($me['id_admin']) ?></div>
            <div class="k">Nama</div><div class="v"><?= e($me['nama']) ?></div>
            <div class="k">Username</div><div class="v"><?= e($me['username']) ?></div>
            <div class="k">Peran</div><div class="v"><?= e($me['peran']) ?></div>
            <div class="k">Status Aktif</div><div class="v"><?= ((int)$me['status_aktif']===1)?'Aktif':'Nonaktif' ?></div>
            <div class="k">Login Terakhir</div><div class="v"><?= dtm($me['last_login']) ?></div>
            <div class="k">Dibuat Pada</div><div class="v"><?= dtm($me['dibuat_pada']) ?></div>
          </div>
        </div>

        <div class="card glass">
          <div class="card-h"><div><h2>Edit Profil</h2><div class="sub">Perbarui nama, username, password, dan foto profil</div></div></div>
          <form method="post" autocomplete="off" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <div class="fg">
              <label>Foto Profil</label>
              <div class="frow">
                <?php if($fotoUrl): ?><img class="pv" id="fotoNow" src="<?= e($fotoUrl) ?>" alt=""><?php else: ?><div class="pv" id="fotoNow" style="display:grid;place-items:center;font-weight:700;color:var(--accent)"><?= e(initials($me['nama'])) ?></div><?php endif; ?>
                <div style="flex:1;min-width:220px">
                  <input type="file" id="fotoInput" name="foto_profil" accept="image/jpeg,image/png,image/webp">
                  <input type="hidden" name="foto_profil_cropped" id="fotoCropped" value="">
                  <div class="hint">JPG/PNG/WebP, maks 2 MB. Pilih foto lalu atur posisi & crop sebelum simpan.</div>
                  <?php if($fotoUrl): ?><label style="display:flex;align-items:center;gap:8px;margin-top:8px;font-size:13px;text-transform:none;letter-spacing:0;color:var(--text)"><input type="checkbox" name="hapus_foto" id="hapusFoto" value="1"> Hapus foto profil saat ini</label><?php endif; ?>
                </div>
              </div>
              <div class="cropwrap" id="cropWrap">
                <div class="cropbox"><img id="cropImage" alt="Atur foto"></div>
                <div class="croptools">
                  <button type="button" class="btn ghost" id="zoomIn">Zoom +</button>
                  <button type="button" class="btn ghost" id="zoomOut">Zoom −</button>
                  <button type="button" class="btn ghost" id="rotL">Putar ↺</button>
                  <button type="button" class="btn ghost" id="rotR">Putar ↻</button>
                  <button type="button" class="btn ghost" id="resetCrop">Reset</button>
                  <button type="button" class="btn" id="applyCrop"><?= icon('check','icon sm') ?> Terapkan Crop</button>
                  <button type="button" class="btn ghost" id="cancelCrop">Batal</button>
                </div>
                <div class="cropnote" id="cropNote">Geser & zoom foto untuk menyesuaikan (rasio 1:1). Klik <b>Terapkan Crop</b> agar foto tersimpan sesuai tampilan ini.</div>
              </div>
            </div>
            <div class="fg"><label>ID Admin</label><input type="text" value="<?= e($me['id_admin']) ?>" readonly><div class="hint">ID tidak dapat diubah.</div></div>
            <div class="fg"><label>Peran</label><input type="text" value="<?= e($me['peran']) ?>" readonly><div class="hint">Peran dikelola oleh sistem/Super Admin.</div></div>
            <div class="fg"><label>Nama</label><input type="text" name="nama" value="<?= e($me['nama']) ?>" maxlength="100" required></div>
            <div class="fg"><label>Username</label><input type="text" name="username" value="<?= e($me['username']) ?>" maxlength="50" required><div class="hint">Minimal 3 karakter, harus unik.</div></div>
            <div class="fg"><label>Password Baru (opsional)</label><input type="password" name="password_baru" minlength="6" placeholder="Kosongkan jika tidak ingin mengubah"><div class="hint">Minimal 6 karakter. Kosongkan jika tidak diubah.</div></div>
            <div class="fg"><label>Konfirmasi Password Baru</label><input type="password" name="password_konfirmasi" minlength="6" placeholder="Ulangi password baru"></div>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:4px">
              <button class="btn" type="submit"><?= icon('check','icon sm') ?> Simpan Perubahan</button>
              <a class="btn ghost" href="./">Batal</a>
            </div>
          </form>
        </div>
      </div>

    </section>
  </div>
</div>
<script src="<?= asset('js/dashboard.js') ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
(function(){
  var input=document.getElementById('fotoInput'), wrap=document.getElementById('cropWrap'), img=document.getElementById('cropImage');
  var hidden=document.getElementById('fotoCropped'), note=document.getElementById('cropNote'), form=document.querySelector('form[enctype="multipart/form-data"]');
  var btnApply=document.getElementById('applyCrop'), btnCancel=document.getElementById('cancelCrop');
  var del=document.getElementById('hapusFoto');
  if(!input||!wrap||!img||!hidden||!window.Cropper) return;
  var cropper=null, objectUrl=null;
  function destroy(){ if(cropper){cropper.destroy();cropper=null;} if(objectUrl){URL.revokeObjectURL(objectUrl);objectUrl=null;} }
  function hide(){ destroy(); wrap.style.display='none'; img.removeAttribute('src'); }
  input.addEventListener('change', function(){
    hidden.value=''; if(note) note.innerHTML='Geser & zoom foto untuk menyesuaikan (rasio 1:1). Klik <b>Terapkan Crop</b> agar foto tersimpan sesuai tampilan ini.';
    var f=this.files && this.files[0]; if(!f){ hide(); return; }
    if(!/^image\/(jpeg|png|webp)$/i.test(f.type||'')){ alert('Format foto harus JPG, PNG, atau WebP.'); this.value=''; hide(); return; }
    if(f.size > 2*1024*1024){ alert('Ukuran foto maksimal 2 MB.'); this.value=''; hide(); return; }
    destroy();
    objectUrl=URL.createObjectURL(f); img.src=objectUrl; wrap.style.display='block';
    img.onload=function(){
      cropper=new Cropper(img,{aspectRatio:1,viewMode:1,dragMode:'move',autoCropArea:1,background:false,responsive:true,checkOrientation:false,guides:true,center:true,highlight:false,cropBoxMovable:true,cropBoxResizable:true,toggleDragModeOnDblclick:false});
    };
    if(del) del.checked=false;
  });
  function act(id,fn){ var b=document.getElementById(id); if(b) b.addEventListener('click',function(e){e.preventDefault(); if(cropper) fn(cropper);}); }
  act('zoomIn',function(c){c.zoom(0.1)}); act('zoomOut',function(c){c.zoom(-0.1)});
  act('rotL',function(c){c.rotate(-90)}); act('rotR',function(c){c.rotate(90)});
  act('resetCrop',function(c){c.reset()});
  if(btnCancel) btnCancel.addEventListener('click',function(e){ e.preventDefault(); input.value=''; hidden.value=''; hide(); });
  if(btnApply) btnApply.addEventListener('click',function(e){
    e.preventDefault(); if(!cropper) return;
    var canvas=cropper.getCroppedCanvas({width:512,height:512,imageSmoothingEnabled:true,imageSmoothingQuality:'high'});
    if(!canvas){ alert('Gagal memproses foto.'); return; }
    var data=canvas.toDataURL('image/jpeg',0.9);
    hidden.value=data;
    if(note) note.innerHTML='<span style="color:var(--ok);font-weight:600">Crop diterapkan.</span> Klik <b>Simpan Perubahan</b> untuk menyimpan foto ini.';
  });
  if(form) form.addEventListener('submit', function(){
    // if user selected image but hasn't applied crop, auto-apply current crop for convenience
    if(cropper && !hidden.value){
      try{ var cv=cropper.getCroppedCanvas({width:512,height:512,imageSmoothingEnabled:true,imageSmoothingQuality:'high'}); if(cv) hidden.value=cv.toDataURL('image/jpeg',0.9); }catch(_){}
    }
  });
  if(del) del.addEventListener('change', function(){ if(this.checked){ input.value=''; hidden.value=''; hide(); }});
})();
</script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../../includes/lenis.php'; ?>
</body>
</html>
