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
      if ($act === 'update_tipe') {
        $id_tipe = trim($_POST['id_tipe'] ?? '');
        $jenis = trim($_POST['jenis_tempat_tidur'] ?? '');
        $kapasitas = (int)($_POST['kapasitas'] ?? 0);
        $lebar = (float)($_POST['lebar'] ?? 0);
        $panjang = (float)($_POST['panjang'] ?? 0);
        $ukuran = (float)($_POST['ukuran'] ?? 0);
        $harga = (int)($_POST['harga'] ?? 0);
        if ($id_tipe==='' || $harga < 0) { $err = 'Data tipe tidak valid.'; }
        else {
          $st = $pdo->prepare("UPDATE tb_tipe_kamar SET id_admin=?, jenis_tempat_tidur=?, lebar=?, panjang=?, ukuran=?, kapasitas=?, harga=? WHERE id_tipe=?");
          $st->execute([$adm['id'], $jenis, $lebar, $panjang, $ukuran, $kapasitas, $harga, $id_tipe]);
          $msg = $st->rowCount() ? "Tipe $id_tipe berhasil diperbarui." : "Tidak ada perubahan pada $id_tipe.";
        }
      }
    } catch (Throwable $e) {
      $err = 'Gagal memperbarui data tipe kamar.';
    }
  }
}

$tipeRows = $pdo->query("SELECT t.*, kk.nama_kategori, kk.bisa_dipesan_online, a.nama AS admin_nama,
  (SELECT COUNT(*) FROM tb_kamar k WHERE k.id_tipe=t.id_tipe) AS total_kamar,
  (SELECT COUNT(*) FROM tb_kamar k WHERE k.id_tipe=t.id_tipe AND k.status_kamar='Available') AS kamar_available,
  (SELECT COUNT(*) FROM tb_kamar k WHERE k.id_tipe=t.id_tipe AND k.status_kamar='Occupied') AS kamar_occupied,
  (SELECT COUNT(*) FROM tb_kamar k WHERE k.id_tipe=t.id_tipe AND k.status_kamar='Maintenance') AS kamar_maintenance,
  t.id_kategori
  FROM tb_tipe_kamar t
  JOIN tb_kategori_kamar kk ON kk.id_kategori=t.id_kategori
  LEFT JOIN tb_admin a ON a.id_admin=t.id_admin
  ORDER BY kk.nama_kategori, t.jenis_tempat_tidur, t.id_tipe")->fetchAll();

$rooms = $pdo->query("SELECT k.id_kamar,k.nomor_kamar,k.lantai,k.status_kamar,k.catatan,
  t.id_tipe,t.jenis_tempat_tidur,t.harga,t.kapasitas,kk.nama_kategori
  FROM tb_kamar k
  JOIN tb_tipe_kamar t ON t.id_tipe=k.id_tipe
  JOIN tb_kategori_kamar kk ON kk.id_kategori=t.id_kategori
  ORDER BY k.lantai, CAST(k.nomor_kamar AS UNSIGNED), k.nomor_kamar")->fetchAll();

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

$totTipe = count($tipeRows);
$totKamar = count($rooms);
$avgHarga = $totTipe ? (int)round(array_sum(array_map(fn($r)=>(int)$r['harga'],$tipeRows))/$totTipe) : 0;
$minHarga = $totTipe ? (int)min(array_map(fn($r)=>(int)$r['harga'],$tipeRows)) : 0;
$maxHarga = $totTipe ? (int)max(array_map(fn($r)=>(int)$r['harga'],$tipeRows)) : 0;

if (!function_exists('rp')) { function rp($n){ return 'Rp'.number_format((float)$n,0,',','.'); } }
if (!function_exists('initials')) { function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; } }
if (!function_exists('shortName')) { function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); } }
if (!function_exists('dmy')) { function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; } }
if (!function_exists('stPill')) { function stPill($st){ return ['Available'=>'p-ok','Occupied'=>'p-info','Maintenance'=>'p-warn'][$st] ?? 'p-mute'; } }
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
<title>Tarif & Tipe Kamar · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px;display:flex;gap:8px;align-items:center}
.notice.ok{color:var(--ok);border-color:rgba(74,222,128,.35);background:rgba(74,222,128,.08)}
.notice.err{color:var(--bad);border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
.tgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px}
.tcard{padding:14px;display:flex;flex-direction:column;gap:10px}
.thead{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}
.tfoto{width:100%;aspect-ratio:4/3;border-radius:10px;overflow:hidden;border:1px solid var(--line);background:var(--glass);display:block;color:var(--muted);font-size:12px}
.tfoto img{width:100%;height:100%;object-fit:cover;object-position:center 50%;display:block}
.tname{font-weight:700;font-size:16px}
.tsub{font-size:12px;color:var(--muted)}
.fg{display:flex;flex-direction:column;gap:4px}
.fg label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.fg input{padding:8px 10px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit;font-size:13px}
.row{display:flex;gap:8px;flex-wrap:wrap}.row .fg{flex:1;min-width:100px}
.meta{display:flex;flex-wrap:wrap;gap:6px}
.kv{font-size:12px;color:var(--muted)}.kv b{color:var(--text)}
details summary{cursor:pointer;list-style:none}
details summary::-webkit-details-marker{display:none}
@media(max-width:700px){.tgrid{grid-template-columns:1fr}}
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
      <a href="./"><span class="ic"><?= icon('bed') ?></span><span class="label">Status Kamar</span></a>
      <a href="../kritik/"><span class="ic"><?= icon('msg') ?></span><span class="label">Kritik &amp; Saran</span></a>
      <a href="../log/"><span class="ic"><?= icon('log') ?></span><span class="label">Log Aktivitas</span></a>
      <div class="nav-group">Keuangan</div>
      <a href="../pembayaran/"><span class="ic"><?= icon('card') ?></span><span class="label">Pembayaran</span><?php if($payPending>0): ?><span class="tag"><?= $payPending ?></span><?php endif; ?></a>
      <a href="../denda/"><span class="ic"><?= icon('alert') ?></span><span class="label">Denda</span></a>
      <a href="../pembatalan/"><span class="ic"><?= icon('refund') ?></span><span class="label">Pembatalan &amp; Refund</span><?php if($refundReq>0): ?><span class="tag"><?= $refundReq ?></span><?php endif; ?></a>
      <a href="../laporan/"><span class="ic"><?= icon('chart') ?></span><span class="label">Laporan Keuangan</span></a>
      <div class="nav-group">Pengelolaan</div>
      <a class="on" href="tipe.php"><span class="ic"><?= icon('money') ?></span><span class="label">Tarif &amp; Tipe Kamar</span></a>
      <a href="../pengaturan/konten.php"><span class="ic"><?= icon('globe') ?></span><span class="label">Konten Website</span></a>
      <a href="../pengaturan/"><span class="ic"><?= icon('settings') ?></span><span class="label">Pengaturan Sistem</span></a>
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
        <div><h1>Tarif &amp; Tipe Kamar</h1><p>Kelola tarif dan data tipe kamar berdasarkan <b>tb_tipe_kamar</b>, <b>tb_kategori_kamar</b>, dan seluruh unit di <b>tb_kamar</b>. Harga ditetapkan per tipe kamar. Akses Super Admin.</p></div>
        <div class="ph-act"><a class="btn ghost" href="./">Status Kamar</a><a class="btn ghost" href="../">Dashboard</a></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Tipe kamar <span><?= icon('bed','icon sm') ?></span></div><div class="val"><?= $totTipe ?> <small>tipe</small></div><div class="note">Data tb_tipe_kamar</div></div>
        <div class="card glass stat"><div class="lbl">Total unit kamar <span><?= icon('key','icon sm') ?></span></div><div class="val"><?= $totKamar ?> <small>kamar</small></div><div class="note">Seluruh data tb_kamar</div></div>
        <div class="card glass stat"><div class="lbl">Rentang tarif <span><?= icon('money','icon sm') ?></span></div><div class="val" style="font-size:20px"><?= e(rp($minHarga)) ?></div><div class="note">s/d <?= e(rp($maxHarga)) ?> / malam</div></div>
        <div class="card glass stat"><div class="lbl">Rata-rata tarif <span><?= icon('chart','icon sm') ?></span></div><div class="val" style="font-size:20px"><?= e(rp($avgHarga)) ?></div><div class="note">Per tipe kamar</div></div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Daftar Tipe & Tarif</h2><div class="sub">Ubah harga dan detail tipe (tersimpan di tb_tipe_kamar, id_admin dicatat)</div></div></div>
        <div class="tgrid">
          <?php if(!$tipeRows): ?><div class="empty">Belum ada data tipe kamar.</div><?php endif; foreach($tipeRows as $t): ?>
          <?php $tfoto = kategori_foto_url($t['id_kategori'] ?? ''); ?>
          <article class="tcard glass">
            <div class="tfoto"><?php if($tfoto): ?><img src="<?= e($tfoto) ?>" alt="<?= e($t['nama_kategori']) ?>"><?php else: ?><span>Foto kamar</span><?php endif; ?></div>
            <div class="thead">
              <div>
                <div class="tname"><?= e($t['nama_kategori']) ?> · <?= e($t['jenis_tempat_tidur']) ?></div>
                <div class="tsub">ID Tipe: <?= e($t['id_tipe']) ?> · Kategori: <?= e($t['id_kategori']) ?><?= $t['bisa_dipesan_online']?' · Online':'' ?></div>
              </div>
              <span class="pill p-info"><?= e(rp($t['harga'])) ?>/mlm</span>
            </div>
            <div class="meta">
              <span class="pill p-ok">Available <?= (int)$t['kamar_available'] ?></span>
              <span class="pill p-warn">Occupied <?= (int)$t['kamar_occupied'] ?></span>
              <span class="pill p-mute">Maint <?= (int)$t['kamar_maintenance'] ?></span>
              <span class="pill p-mute">Total <?= (int)$t['total_kamar'] ?></span>
            </div>
            <div class="kv"><b>Kapasitas:</b> <?= (int)$t['kapasitas'] ?> · <b>Ukuran:</b> <?= e($t['lebar']) ?>×<?= e($t['panjang']) ?> m (<?= e($t['ukuran']) ?> m²) · <b>Diubah:</b> <?= e($t['admin_nama'] ?: $t['id_admin']) ?></div>
            <details>
              <summary class="btn ghost sm" style="display:inline-flex;align-items:center;gap:6px;margin-top:4px"><?= icon('edit','icon sm') ?> Ubah tarif & detail</summary>
              <form method="post" style="margin-top:10px">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_tipe">
                <input type="hidden" name="id_tipe" value="<?= e($t['id_tipe']) ?>">
                <div class="fg"><label>Jenis tempat tidur</label><input name="jenis_tempat_tidur" value="<?= e($t['jenis_tempat_tidur']) ?>" required></div>
                <div class="row">
                  <div class="fg"><label>Harga / malam (Rp)</label><input type="number" name="harga" min="0" step="1" value="<?= e($t['harga']) ?>" required></div>
                  <div class="fg"><label>Kapasitas</label><input type="number" name="kapasitas" min="1" step="1" value="<?= e($t['kapasitas']) ?>" required></div>
                </div>
                <div class="row">
                  <div class="fg"><label>Lebar (m)</label><input type="number" name="lebar" min="0" step="0.1" value="<?= e($t['lebar']) ?>"></div>
                  <div class="fg"><label>Panjang (m)</label><input type="number" name="panjang" min="0" step="0.1" value="<?= e($t['panjang']) ?>"></div>
                  <div class="fg"><label>Ukuran (m²)</label><input type="number" name="ukuran" min="0" step="0.1" value="<?= e($t['ukuran']) ?>"></div>
                </div>
                <button class="btn sm" type="submit" style="margin-top:8px"><?= icon('check','icon sm') ?> Simpan perubahan</button>
              </form>
            </details>
          </article>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Seluruh Kamar (<?= $totKamar ?> unit)</h2><div class="sub">Data kamar beserta tipe, kategori, dan tarif per tipe (tb_kamar, tb_tipe_kamar, tb_kategori_kamar)</div></div></div>
        <div class="tw"><table><thead><tr><th>Kamar</th><th>Lantai</th><th>Kategori / Tipe</th><th>ID Tipe</th><th>Kapasitas</th><th>Tarif / Malam</th><th>Status</th></tr></thead><tbody>
          <?php if(!$rooms): ?><tr><td colspan="7" class="empty">Belum ada data kamar.</td></tr><?php endif; foreach($rooms as $r): ?>
          <tr>
            <td><b>#<?= e($r['nomor_kamar']) ?></b><small><?= e($r['id_kamar']) ?></small></td>
            <td><?= e($r['lantai']) ?></td>
            <td><?= e($r['nama_kategori']) ?><small><?= e($r['jenis_tempat_tidur']) ?></small></td>
            <td><?= e($r['id_tipe']) ?></td>
            <td><?= (int)$r['kapasitas'] ?> tamu</td>
            <td><b><?= e(rp($r['harga'])) ?></b></td>
            <td><span class="pill <?= stPill($r['status_kamar']) ?>"><?= e($r['status_kamar']) ?></span><?php if(!empty($r['catatan'])): ?><small><?= e($r['catatan']) ?></small><?php endif; ?></td>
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
