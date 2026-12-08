<?php
require_once __DIR__ . '/../../config/app.php';
admin_login_required();
$adm = admin_user();
$super = is_super();
$today = date('Y-m-d');
$now = date('H:i');

function initials($name){ $p=preg_split('/\s+/',trim((string)$name)); $s=''; foreach(array_slice($p,0,2) as $w){ $s.=mb_strtoupper(mb_substr($w,0,1)); } return $s?:'AD'; }
function shortName($name){ $p=preg_split('/\s+/',trim((string)$name)); return implode(' ', array_slice($p,0,2)); }
function dmy($d){ if(!$d) return '-'; $t=strtotime($d); return $t?date('d M Y',$t):'-'; }
function stClass($st){ return ['Pending'=>'p-warn','Confirmed'=>'p-info','Checked-in'=>'p-ok','Completed'=>'p-mute','Cancelled'=>'p-bad'][$st] ?? 'p-mute'; }

$rating = $_GET['rating'] ?? 'all';
$allowedRatings = ['all','5','4','3','2','1','low'];
if (!in_array($rating,$allowedRatings,true)) $rating='all';
$search = trim($_GET['q'] ?? '');

$where = "WHERE p.status_pesanan IN ('Checked-in','Completed')";
$params = [];
if ($rating === 'low') { $where .= " AND ks.rating <= 2"; }
elseif (in_array($rating,['1','2','3','4','5'],true)) { $where .= " AND ks.rating = ?"; $params[] = (int)$rating; }
if ($search !== '') {
  $where .= " AND (t.nama LIKE ? OR ks.isi_kritik LIKE ? OR p.id_pemesanan LIKE ? OR ks.id_kritik LIKE ? OR EXISTS (SELECT 1 FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=p.id_pemesanan AND k.nomor_kamar LIKE ?))";
  $like = '%'.$search.'%';
  array_push($params,$like,$like,$like,$like,$like);
}

$baseFrom = "FROM tb_kritik_saran ks
  JOIN tb_pemesanan p ON p.id_pemesanan = ks.id_pemesanan
  JOIN tb_tamu t ON t.id_tamu = p.id_tamu";

$stats = $pdo->prepare("SELECT COUNT(*) cnt, AVG(ks.rating) avg_rating,
  SUM(CASE WHEN ks.rating>=4 THEN 1 ELSE 0 END) positif,
  SUM(CASE WHEN ks.rating<=2 THEN 1 ELSE 0 END) negatif
  $baseFrom WHERE p.status_pesanan IN ('Checked-in','Completed')");
$stats->execute();
$st = $stats->fetch() ?: ['cnt'=>0,'avg_rating'=>0,'positif'=>0,'negatif'=>0];
$totalAll = (int)$st['cnt'];
$avgRating = $totalAll ? round((float)$st['avg_rating'], 1) : 0.0;
$posPct = $totalAll ? round(((int)$st['positif'])/$totalAll*100) : 0;
$negCnt = (int)$st['negatif'];

$distStmt = $pdo->prepare("SELECT ks.rating, COUNT(*) c $baseFrom WHERE p.status_pesanan IN ('Checked-in','Completed') GROUP BY ks.rating");
$distStmt->execute();
$dist = [1=>0,2=>0,3=>0,4=>0,5=>0];
foreach($distStmt->fetchAll() as $d){ $dist[(int)$d['rating']] = (int)$d['c']; }

$listSql = "SELECT ks.id_kritik, ks.id_pemesanan, ks.isi_kritik, ks.rating, ks.tanggal,
  t.nama AS tamu, p.status_pesanan, p.tgl_checkin, p.tgl_checkout,
  (SELECT k.nomor_kamar FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS nomor_kamar,
  (SELECT kk.nama_kategori FROM tb_detail_pemesanan d JOIN tb_kamar k ON k.id_kamar=d.id_kamar JOIN tb_tipe_kamar tk ON tk.id_tipe=k.id_tipe JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori WHERE d.id_pemesanan=p.id_pemesanan ORDER BY d.id_detail LIMIT 1) AS kategori
  $baseFrom $where
  ORDER BY ks.tanggal DESC, ks.id_kritik DESC
  LIMIT 200";
$list = $pdo->prepare($listSql);
$list->execute($params);
$rows = $list->fetchAll();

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
    'star'=>'<path d="m12 3 2.6 5.3 5.9.9-4.3 4.2 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.5 9.2l5.9-.9z"/>',
    'msg'=>'<path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'log'=>'<path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/><path d="M12 7v5l3 2"/>',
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
<title>Kritik &amp; Saran Tamu · <?= e(APP_NAME) ?></title>
<script>try{document.documentElement.dataset.theme=localStorage.getItem('kc_theme')||localStorage.getItem('theme')||'dark'}catch(e){}</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/dashboard.css') ?>">
<style>
.fbar{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
.fbar .fg{display:flex;flex-direction:column;gap:4px}
.fbar label{font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:.04em}
.fbar input,.fbar select{padding:8px 10px;border-radius:8px;border:1px solid var(--glass-border);background:var(--glass2);color:var(--text);font:inherit;font-size:13px;min-width:160px}
.feed{display:grid;gap:12px}
.rv{padding:16px}
.rv-top{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap}
.rv-who{display:flex;gap:12px;align-items:center;min-width:0}
.rv-av{width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--glass2);border:1px solid var(--glass-border);font-weight:700;font-size:13px;color:var(--accent);flex:0 0 auto}
.rv-meta{font-size:12px;color:var(--muted);margin-top:2px;display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.rv-body{margin-top:10px;font-size:14px;line-height:1.6;white-space:pre-wrap}
.stars{display:inline-flex;gap:2px;color:var(--warn);align-items:center}
.stars .off{color:var(--muted);opacity:.35}
.dist .row{display:flex;align-items:center;gap:8px;margin:6px 0;font-size:12px}
.dist .track{flex:1;height:8px;border-radius:999px;background:var(--glass2);overflow:hidden}
.dist .fill{height:100%;background:var(--accent);border-radius:999px}
.note-box{padding:12px 14px;border-radius:10px;border:1px solid var(--glass-border);background:var(--glass);font-size:13px;color:var(--muted);display:flex;gap:8px;align-items:flex-start}
@media(max-width:640px){.fbar{flex-direction:column;align-items:stretch}.fbar .fg,.fbar input,.fbar select{width:100%}}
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
      <a class="on" href="./"><span class="ic"><?= icon('msg') ?></span><span class="label">Kritik &amp; Saran</span></a>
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
      <label class="search"><?= icon('search','icon sm') ?><input form="filterForm" name="q" value="<?= e($search) ?>" placeholder="Cari tamu, ulasan, pesanan, kamar…" aria-label="Cari ulasan"></label>
      <div class="spacer"></div>
      <span class="role-badge <?= e($roleKey) ?>"><?= icon($super?'crown':'shield','icon sm') ?> <span class="role-text"><?= e($roleLabel) ?></span></span>
      <button class="ibtn" id="themeBtn" type="button" title="Ganti tema"></button>
      <a class="prof" href="../profil/" title="Profil saya" style="text-decoration:none;color:inherit"><span class="avatar"><?php $af=$_SESSION['admin']['foto_profil']??''; if($af!=='' && $af!==null): ?><img src="<?= e(BASE_URL.'/'.ltrim($af,'/')) ?>" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:50%;display:block"><?php else: ?><?= e($ini) ?><?php endif; ?></span><span class="nm"><?= e($nmShort) ?><small><?= e($roleLabel) ?></small></span></a>
      <a class="ibtn" href="../logout.php" title="Keluar"><?= icon('logout') ?></a>
</header>

    <section class="page">
      <div class="ph hero">
        <div><h1>Kritik, Saran &amp; Ulasan Tamu</h1><p>Umpan balik dari tamu. Kritik dan saran hanya dapat dikirim oleh tamu yang sudah <b>check-in / menginap</b> (status pemesanan Checked-in atau Completed).</p></div>
        <div class="ph-act"><a class="btn ghost" href="../">Dashboard</a></div>
      </div>

      <div class="grid4">
        <div class="card glass stat"><div class="lbl">Rata-rata rating <span><?= icon('star','icon sm') ?></span></div><div class="val"><?= $avgRating ? e(number_format($avgRating,1)) : '-' ?> <small>/ 5</small></div><div class="note">Dari <?= $totalAll ?> ulasan tamu menginap</div></div>
        <div class="card glass stat"><div class="lbl">Total ulasan <span><?= icon('msg','icon sm') ?></span></div><div class="val"><?= $totalAll ?> <small>ulasan</small></div><div class="note">Tamu yang sudah check-in</div></div>
        <div class="card glass stat"><div class="lbl">Sentimen positif <span><?= icon('star','icon sm') ?></span></div><div class="val" style="color:var(--ok)"><?= $posPct ?>% <small>rating ≥ 4</small></div><div class="note"><?= (int)$st['positif'] ?> ulasan</div></div>
        <div class="card glass stat"><div class="lbl">Perlu perhatian <span><?= icon('alert','icon sm') ?></span></div><div class="val" style="color:<?= $negCnt? 'var(--bad)':'var(--muted)' ?>"><?= $negCnt ?> <small>rating ≤ 2</small></div><div class="note">Tindak lanjut operasional</div></div>
      </div>

      <div class="grid2 eq">
        <div class="card glass">
          <div class="card-h"><div><h2>Distribusi rating</h2><div class="sub">Seluruh ulasan tamu menginap</div></div></div>
          <div class="dist">
            <?php for($r=5;$r>=1;$r--): $c=$dist[$r]; $w=$totalAll?round($c/$totalAll*100):0; ?>
              <div class="row"><span style="width:46px"><?= $r ?> ★</span><div class="track"><div class="fill" style="width:<?= $w ?>%"></div></div><span class="muted" style="width:70px;text-align:right"><?= $c ?> (<?= $w ?>%)</span></div>
            <?php endfor; ?>
          </div>
        </div>
        <div class="card glass">
          <div class="card-h"><div><h2>Filter ulasan</h2><div class="sub">Saring berdasarkan rating atau pencarian</div></div></div>
          <form id="filterForm" method="get" class="fbar">
            <div class="fg"><label>Cari</label><input type="text" name="q" value="<?= e($search) ?>" placeholder="Nama tamu, isi, pesanan, kamar"></div>
            <div class="fg"><label>Rating</label>
              <select name="rating">
                <option value="all" <?= $rating==='all'?'selected':'' ?>>Semua rating</option>
                <option value="5" <?= $rating==='5'?'selected':'' ?>>5 bintang</option>
                <option value="4" <?= $rating==='4'?'selected':'' ?>>4 bintang</option>
                <option value="3" <?= $rating==='3'?'selected':'' ?>>3 bintang</option>
                <option value="2" <?= $rating==='2'?'selected':'' ?>>2 bintang</option>
                <option value="1" <?= $rating==='1'?'selected':'' ?>>1 bintang</option>
                <option value="low" <?= $rating==='low'?'selected':'' ?>>Perlu perhatian (≤ 2)</option>
              </select>
            </div>
            <div class="fg"><label>&nbsp;</label><button class="btn" type="submit"><?= icon('filter','icon sm') ?> Terapkan</button></div>
          </form>
          <div class="note-box" style="margin-top:12px"><?= icon('shield','icon sm') ?> <span><b>Kebijakan:</b> formulir kritik & saran hanya tersedia untuk tamu dengan riwayat pemesanan berstatus <b>Checked-in</b> atau <b>Completed</b>. Balasan/publikasi ulasan belum disimpan di sistem.</span></div>
        </div>
      </div>

      <div class="card glass">
        <div class="card-h"><div><h2>Ulasan masuk</h2><div class="sub">Menampilkan <?= count($rows) ?> ulasan<?= ($rating!=='all'||$search!=='')?' (terfilter)':'' ?> · maks 200 terbaru</div></div></div>
        <div class="feed">
          <?php if(!$rows): ?>
            <div class="empty">Belum ada kritik & saran yang sesuai.</div>
          <?php endif; foreach($rows as $r): $rt=max(1,min(5,(int)$r['rating'])); ?>
            <article class="rv glass">
              <div class="rv-top">
                <div class="rv-who">
                  <div class="rv-av"><?= e(initials($r['tamu'])) ?></div>
                  <div style="min-width:0">
                    <div style="font-weight:700"><?= e($r['tamu']) ?></div>
                    <div class="rv-meta">
                      <span><?= e($r['id_pemesanan']) ?></span><span>•</span>
                      <span>Kamar <?= $r['nomor_kamar'] ? '#'.e($r['nomor_kamar']) : '-' ?><?= $r['kategori'] ? ' · '.e($r['kategori']) : '' ?></span><span>•</span>
                      <span><?= e(dmy($r['tgl_checkin'])) ?> → <?= e(dmy($r['tgl_checkout'])) ?></span>
                    </div>
                  </div>
                </div>
                <div style="text-align:right">
                  <div class="stars" aria-label="Rating <?= $rt ?> dari 5">
                    <?php for($i=1;$i<=5;$i++): ?><span class="<?= $i<=$rt?'':'off' ?>">★</span><?php endfor; ?>
                    <span style="margin-left:6px;font-weight:700;color:var(--text)"><?= $rt ?>.0</span>
                  </div>
                  <div class="rv-meta" style="justify-content:flex-end;margin-top:4px"><span><?= e(dmy($r['tanggal'])) ?></span><span class="pill <?= stClass($r['status_pesanan']) ?>"><?= e($r['status_pesanan']) ?></span></div>
                </div>
              </div>
              <div class="rv-body"><?= e($r['isi_kritik']) ?></div>
              <div class="rv-meta" style="margin-top:10px">ID ulasan: <?= e($r['id_kritik']) ?></div>
            </article>
          <?php endforeach; ?>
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
