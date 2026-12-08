<?php
require_once __DIR__ . '/../../config/app.php';
super_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');
$now = date('H:i');

$allowed = [
  'jam_checkin' => ['label'=>'Jam Check-in', 'type'=>'time'],
  'jam_checkout' => ['label'=>'Jam Check-out', 'type'=>'time'],
  'batas_bayar_jam' => ['label'=>'Batas Pembayaran (jam)', 'type'=>'number'],
  'dp_persen' => ['label'=>'Uang Muka / DP (%)', 'type'=>'number'],
  'harga_extra_bed' => ['label'=>'Harga Extra Bed (Rp)', 'type'=>'number'],
  'refund_h7_persen' => ['label'=>'Refund ≥ H-7 (%)', 'type'=>'number'],
  'refund_h3_persen' => ['label'=>'Refund H-3 s/d H-6 (%)', 'type'=>'number'],
  'refund_h1_persen' => ['label'=>'Refund H-1 / Hari H (%)', 'type'=>'number'],
  'reschedule_batas_jam' => ['label'=>'Batas Reschedule (jam sebelum check-in)', 'type'=>'number'],
  'reschedule_tanpa_konfirmasi' => ['label'=>'Kebijakan Reschedule Tanpa Konfirmasi', 'type'=>'text'],
  'denda_merokok' => ['label'=>'Denda Merokok (Rp)', 'type'=>'number'],
  'denda_kerusakan' => ['label'=>'Ketentuan Denda Kerusakan', 'type'=>'textarea'],
];

$msg=''; $err='';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_check($_POST['csrf'] ?? '')) { $err = 'Sesi kedaluwarsa, silakan muat ulang.'; }
  else {
    try {
      $pdo->beginTransaction();
      $upd = $pdo->prepare("UPDATE tb_pengaturan SET nilai=?, id_admin=? WHERE nama_pengaturan=?");
      $ins = $pdo->prepare("INSERT INTO tb_pengaturan (nama_pengaturan,id_admin,nilai) VALUES (?,?,?)");
      $exists = $pdo->prepare("SELECT COUNT(*) FROM tb_pengaturan WHERE nama_pengaturan=?");
      $count = 0;
      foreach ($allowed as $key => $meta) {
        if (!array_key_exists($key, $_POST)) continue;
        $val = trim((string)$_POST[$key]);
        // normalize some fields
        if ($meta['type'] === 'number') { $val = preg_replace('/[^0-9\-]/','',$val); }
        $exists->execute([$key]);
        if ($exists->fetchColumn()) { $upd->execute([$val, $adm['id'], $key]); }
        else { $ins->execute([$key, $adm['id'], $val]); }
        $count++;
      }
      $pdo->commit();
      $msg = $count ? "Pengaturan sistem berhasil disimpan ($count parameter)." : 'Tidak ada perubahan yang disimpan.';
    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $err = 'Gagal menyimpan pengaturan. Pastikan data valid.';
    }
  }
}

$rows = $pdo->query("SELECT p.*, a.nama AS admin_nama FROM tb_pengaturan p LEFT JOIN tb_admin a ON a.id_admin=p.id_admin ORDER BY p.nama_pengaturan")->fetchAll();
$cfg = [];
foreach ($rows as $r) { $cfg[$r['nama_pengaturan']] = $r; }
function val($key){ global $cfg; return isset($cfg[$key]) ? (string)$cfg[$key]['nilai'] : ''; }
function updater($key){ global $cfg; return isset($cfg[$key]) ? ($cfg[$key]['admin_nama'] ?: $cfg[$key]['id_admin']) : '-'; }

$payPending = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembayaran WHERE status_bayar='Pending'")->fetch()['c'];
$refundReq = (int)$pdo->query("SELECT COUNT(*) c FROM tb_pembatalan WHERE status_pembatalan='Requested'")->fetch()['c'];

function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; }
function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); }
function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; }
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
    'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'info'=>'<circle cx="12" cy="12" r="9"/><path d="M12 10v6"/><path d="M12 7h.01"/>',
  ];
  $d = $p[$name] ?? $p['home'];
  return '<svg class="'.$class.'" viewBox="0 0 24 24" aria-hidden="true">'.$d.'</svg>';
}

$totalKeys = count($cfg);
$mapped = count(array_intersect_key($allowed, $cfg));
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Pengaturan Sistem · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.grid2s{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.grid3s{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.stack{display:grid;gap:14px}
.fg{display:flex;flex-direction:column;gap:5px;margin-bottom:12px}
.fg label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.fg input,.fg textarea,.fg select{padding:10px 12px;border-radius:10px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit;font-size:14px}
.fg textarea{min-height:96px;resize:vertical}
.hint{font-size:12px;color:var(--muted);margin-top:2px}
.sec-head{display:flex;align-items:flex-start;gap:12px;margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid var(--line)}
.sec-head .icw{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:var(--glass2);border:1px solid var(--glass-border);flex:0 0 38px}
.sec-head h2{margin:0;font-size:16px}.sec-head .sub{font-size:12px;color:var(--muted);margin-top:2px}
.kvtag{font-size:11px;color:var(--muted);font-family:ui-monospace,monospace}
.notice{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);font-size:13px;display:flex;gap:8px;align-items:center}
.notice.ok{color:var(--ok);border-color:rgba(74,222,128,.35);background:rgba(74,222,128,.08)}
.notice.err{color:var(--bad);border-color:rgba(248,113,113,.35);background:rgba(248,113,113,.08)}
.notice.info{color:var(--info);border-color:rgba(96,165,250,.35);background:rgba(96,165,250,.08)}
.stickybar{position:sticky;bottom:12px;z-index:5;display:flex;justify-content:flex-end;gap:10px;padding:10px;border-radius:12px}
@media(max-width:1000px){.grid2s,.grid3s{grid-template-columns:1fr}}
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
      <a href="konten.php"><span class="ic"><?= icon('globe') ?></span><span class="label">Konten Website</span></a>
      <a class="on" href="./"><span class="ic"><?= icon('settings') ?></span><span class="label">Pengaturan Sistem</span></a>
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
        <div><h1>Pengaturan Sistem</h1><p>Konfigurasi kebijakan operasional hotel yang tersimpan di basis data. Perubahan disimpan ke parameter sistem dan dicatat pada admin yang memperbarui. Akses Super Admin.</p></div>
        <div class="ph-act"><a class="btn ghost" href="../">Dashboard</a></div>
      </div>

      <?php if($msg): ?><div class="notice ok glass"><?= icon('check','icon sm') ?> <?= e($msg) ?></div><?php endif; ?>
      <?php if($err): ?><div class="notice err glass"><?= icon('alert','icon sm') ?> <?= e($err) ?></div><?php endif; ?>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Parameter sistem <span><?= icon('settings','icon sm') ?></span></div><div class="val"><?= $totalKeys ?> <small>data</small></div><div class="note">Tersimpan di basis data</div></div>
        <div class="card glass stat"><div class="lbl">Dikelola di halaman ini <span><?= icon('check','icon sm') ?></span></div><div class="val"><?= count($allowed) ?> <small>parameter</small></div><div class="note"><?= $mapped ?> parameter terdeteksi</div></div>
        <div class="card glass stat"><div class="lbl">Jam operasional <span><?= icon('clock','icon sm') ?></span></div><div class="val" style="font-size:20px"><?= e(val('jam_checkin')?:'—') ?> / <?= e(val('jam_checkout')?:'—') ?></div><div class="note">Check-in · Check-out (WIB)</div></div>
        <div class="card glass stat"><div class="lbl">Akses <span><?= icon('crown','icon sm') ?></span></div><div class="val" style="font-size:18px">Super Admin</div><div class="note">Pembaruan parameter sistem</div></div>
      </div>

      <div class="notice info glass"><?= icon('info','icon sm') ?> Hanya parameter yang tersedia pada skema basis data yang dapat diubah di sini (waktu, batas bayar, DP, extra bed, refund, reschedule, denda). Fitur di luar skema (mis. gateway/kredensial, purge, MFA/audit terpisah) tidak dikelola dari halaman ini.</div>

      <form method="post">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="grid2s">
          <div class="card glass">
            <div class="sec-head"><div class="icw"><?= icon('clock') ?></div><div><h2>Waktu & Batas Pembayaran</h2><div class="sub">Kebijakan jam operasional dan batas waktu bayar</div></div></div>
            <div class="grid2s">
              <div class="fg"><label>Jam Check-in (WIB)</label><input type="time" name="jam_checkin" value="<?= e(val('jam_checkin')) ?>"><div class="hint">Parameter: jam_checkin · diubah oleh <?= e(updater('jam_checkin')) ?></div></div>
              <div class="fg"><label>Jam Check-out (WIB)</label><input type="time" name="jam_checkout" value="<?= e(val('jam_checkout')) ?>"><div class="hint">Parameter: jam_checkout · diubah oleh <?= e(updater('jam_checkout')) ?></div></div>
            </div>
            <div class="fg"><label>Batas waktu pembayaran (jam)</label><input type="number" name="batas_bayar_jam" min="0" step="1" value="<?= e(val('batas_bayar_jam')) ?>"><div class="hint">Parameter: batas_bayar_jam (contoh: 24 = 24 jam) · diubah oleh <?= e(updater('batas_bayar_jam')) ?></div></div>
          </div>

          <div class="card glass">
            <div class="sec-head"><div class="icw"><?= icon('money') ?></div><div><h2>Uang Muka (DP) & Biaya Tambahan</h2><div class="sub">Persentase DP dan tarif tambahan kamar</div></div></div>
            <div class="fg"><label>Uang muka / DP (%)</label><input type="number" name="dp_persen" min="0" max="100" step="1" value="<?= e(val('dp_persen')) ?>"><div class="hint">Parameter: dp_persen · diubah oleh <?= e(updater('dp_persen')) ?></div></div>
            <div class="fg"><label>Harga extra bed (Rp)</label><input type="number" name="harga_extra_bed" min="0" step="1" value="<?= e(val('harga_extra_bed')) ?>"><div class="hint">Parameter: harga_extra_bed · diubah oleh <?= e(updater('harga_extra_bed')) ?></div></div>
          </div>

          <div class="card glass">
            <div class="sec-head"><div class="icw"><?= icon('refund') ?></div><div><h2>Kebijakan Refund & Reschedule</h2><div class="sub">Persentase refund dan aturan reschedule (sesuai parameter)</div></div></div>
            <div class="grid3s">
              <div class="fg"><label>Refund ≥ H-7 (%)</label><input type="number" name="refund_h7_persen" min="0" max="100" step="1" value="<?= e(val('refund_h7_persen')) ?>"><div class="hint">refund_h7_persen</div></div>
              <div class="fg"><label>Refund H-3 s/d H-6 (%)</label><input type="number" name="refund_h3_persen" min="0" max="100" step="1" value="<?= e(val('refund_h3_persen')) ?>"><div class="hint">refund_h3_persen</div></div>
              <div class="fg"><label>Refund H-1 / Hari H (%)</label><input type="number" name="refund_h1_persen" min="0" max="100" step="1" value="<?= e(val('refund_h1_persen')) ?>"><div class="hint">refund_h1_persen</div></div>
            </div>
            <div class="grid2s">
              <div class="fg"><label>Batas reschedule (jam sebelum check-in)</label><input type="number" name="reschedule_batas_jam" min="0" step="1" value="<?= e(val('reschedule_batas_jam')) ?>"><div class="hint">Parameter: reschedule_batas_jam · diubah oleh <?= e(updater('reschedule_batas_jam')) ?></div></div>
              <div class="fg"><label>Reschedule tanpa konfirmasi</label><input type="text" name="reschedule_tanpa_konfirmasi" maxlength="255" value="<?= e(val('reschedule_tanpa_konfirmasi')) ?>"><div class="hint">Parameter: reschedule_tanpa_konfirmasi · diubah oleh <?= e(updater('reschedule_tanpa_konfirmasi')) ?></div></div>
            </div>
          </div>

          <div class="card glass">
            <div class="sec-head"><div class="icw"><?= icon('alert') ?></div><div><h2>Ketentuan Denda</h2><div class="sub">Nilai/ketentuan denda yang tersimpan pada parameter sistem</div></div></div>
            <div class="fg"><label>Denda merokok (Rp)</label><input type="number" name="denda_merokok" min="0" step="1" value="<?= e(val('denda_merokok')) ?>"><div class="hint">Parameter: denda_merokok · diubah oleh <?= e(updater('denda_merokok')) ?></div></div>
            <div class="fg"><label>Ketentuan denda kerusakan</label><textarea name="denda_kerusakan"><?= e(val('denda_kerusakan')) ?></textarea><div class="hint">Parameter: denda_kerusakan (teks kebijakan) · diubah oleh <?= e(updater('denda_kerusakan')) ?></div></div>
          </div>
        </div>

        <div class="card glass" style="margin-top:14px">
          <div class="card-h"><div><h2>Ringkasan Parameter (Basis Data)</h2><div class="sub">Daftar seluruh data di tabel pengaturan saat ini</div></div></div>
          <div class="tw"><table><thead><tr><th>Nama parameter</th><th>Nilai</th><th>Diubah oleh</th></tr></thead><tbody>
            <?php if(!$rows): ?><tr><td colspan="3" class="empty">Belum ada data pengaturan.</td></tr><?php endif; foreach($rows as $r): ?>
            <tr>
              <td><b class="kvtag"><?= e($r['nama_pengaturan']) ?></b></td>
              <td style="white-space:pre-wrap"><?= e($r['nilai'] !== null && $r['nilai'] !== '' ? $r['nilai'] : '-') ?></td>
              <td><?= e($r['admin_nama'] ?: $r['id_admin']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody></table></div>
        </div>

        <div class="stickybar glass" style="margin-top:14px">
          <a class="btn ghost" href="./">Batalkan</a>
          <button class="btn" type="submit"><?= icon('check','icon sm') ?> Simpan Pengaturan</button>
        </div>
      </form>

    </section>
  </div>
</div>
<script src="<?= asset('js/dashboard.js') ?>"></script>
<script src="<?= asset('js/admin-notif.js') ?>" data-notif-url="<?= BASE_URL ?>/api/admin/notifikasi.php" data-pemesanan-url="<?= BASE_URL ?>/admin/pemesanan/index.php"></script>
<?php include __DIR__ . '/../../includes/lenis.php'; ?>
</body>
</html>
