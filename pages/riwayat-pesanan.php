<?php
require_once __DIR__ . '/../config/app.php';
tamu_login_required(BASE_URL . '/pages/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/pages/riwayat-pesanan.php'));
$tamu = tamu_user();

function statusLabel($s){
  $s=(string)$s;
  $map=['Pending'=>'Menunggu Konfirmasi','Confirmed'=>'Dikonfirmasi','Checked-in'=>'Sedang Menginap','Completed'=>'Selesai (Check-out)','Cancelled'=>'Dibatalkan'];
  return $map[$s] ?? $s;
}
function statusColor($s){
  $s=(string)$s;
  if($s==='Completed') return 'background:rgba(34,197,94,.18);border:1px solid rgba(34,197,94,.35);color:#86efac';
  if($s==='Checked-in') return 'background:rgba(59,130,246,.18);border:1px solid rgba(59,130,246,.35);color:#93c5fd';
  if($s==='Confirmed') return 'background:rgba(127,166,255,.18);border:1px solid rgba(127,166,255,.35);color:#cfe0ff';
  if($s==='Cancelled') return 'background:rgba(239,68,68,.18);border:1px solid rgba(239,68,68,.35);color:#fca5a5';
  return 'background:rgba(245,158,11,.18);border:1px solid rgba(245,158,11,.35);color:#fcd34d';
}
function refundLabel($s){ $m=['Requested'=>'Diajukan','Approved'=>'Disetujui','Rejected'=>'Ditolak','Completed'=>'Selesai']; return $m[$s] ?? $s; }
function refundColor($s){ if($s==='Completed') return 'background:rgba(34,197,94,.18);border:1px solid rgba(34,197,94,.35);color:#86efac'; if($s==='Rejected') return 'background:rgba(239,68,68,.18);border:1px solid rgba(239,68,68,.35);color:#fca5a5'; if($s==='Approved') return 'background:rgba(127,166,255,.18);border:1px solid rgba(127,166,255,.35);color:#cfe0ff'; return 'background:rgba(245,158,11,.18);border:1px solid rgba(245,158,11,.35);color:#fcd34d'; }

$cats = $pdo->query("SELECT k.*, (SELECT MIN(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_min FROM tb_kategori_kamar k WHERE k.id_kategori <> 'STD' AND k.nama_kategori NOT LIKE '%Standard%' ORDER BY harga_min ASC, k.nama_kategori ASC")->fetchAll();
$namaHotel = konten('nama_hotel', defined('APP_NAME')?APP_NAME:'New Kencana Hotel');
$alamat = konten('alamat', 'Jl. Pujowiyoto No.1, Purbalingga Wetan, Purbalingga, Jawa Tengah');
$telp = konten('telepon', '0815 6818 577');
$wa = konten('whatsapp', $telp);
$email = konten('email', 'info@newkencanahotel.com');
$home = BASE_URL.'/index.php';
$waNum = preg_replace('/[^0-9]/','',$wa); if(strpos($waNum,'0')===0) $waNum = '62'.substr($waNum,1);
$igUrl = 'https://www.instagram.com/newkencanahotel.pbg/';
$tiktokUrl = 'https://www.tiktok.com/@hotelkencana.pbg';
$waLink = "https://wa.me/{$waNum}?text=".rawurlencode("Halo $namaHotel, saya ingin menanyakan pesanan saya. Terima kasih.");

$idTamu = $tamu['id_tamu'] ?? '';
$rows = [];
$err = '';
try {
  $st = $pdo->prepare("SELECT p.id_pemesanan, p.tgl_pesan, p.tgl_checkin, p.tgl_checkout, p.status_pesanan, p.jumlah_dewasa, p.jumlah_anak, p.sumber,
      (SELECT GROUP_CONCAT(DISTINCT CONCAT(kk.nama_kategori,' (',tk.jenis_tempat_tidur,')') ORDER BY d.id_detail SEPARATOR ', ')
         FROM tb_detail_pemesanan d JOIN tb_tipe_kamar tk ON tk.id_tipe=d.id_tipe JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori
         WHERE d.id_pemesanan=p.id_pemesanan) AS kamar_info,
      (SELECT GROUP_CONCAT(DISTINCT CONCAT('#',km.nomor_kamar,' Lt.',COALESCE(km.lantai,'-')) ORDER BY d.id_detail SEPARATOR ', ')
         FROM tb_detail_pemesanan d JOIN tb_kamar km ON km.id_kamar=d.id_kamar
         WHERE d.id_pemesanan=p.id_pemesanan AND d.id_kamar IS NOT NULL) AS kamar_nomor,
      (SELECT COALESCE(SUM(b.jumlah),0) FROM tb_pembayaran b WHERE b.id_pemesanan=p.id_pemesanan AND b.status_bayar='Success') AS total_bayar_sukses,
      (SELECT b.status_bayar FROM tb_pembayaran b WHERE b.id_pemesanan=p.id_pemesanan ORDER BY b.tgl_bayar DESC, b.id_pembayaran DESC LIMIT 1) AS status_bayar_akhir,
      r.id_pembatalan, r.status_pembatalan, r.nominal_refund
    FROM tb_pemesanan p
    LEFT JOIN tb_pembatalan r ON r.id_pemesanan=p.id_pemesanan
    WHERE p.id_tamu=?
    ORDER BY p.tgl_pesan DESC, p.id_pemesanan DESC
    LIMIT 100");
  $st->execute([$idTamu]);
  $rows = $st->fetchAll();
} catch(Throwable $e){ $err = 'Gagal memuat riwayat pesanan.'; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Riwayat Pesanan - <?= h($namaHotel) ?></title>
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','sans-serif']},colors:{brandNavy:'#0b1b45',brandDark:'#050d26',brandAccent:'#7fa6ff'},borderRadius:{'custom':'10px'}}}}</script>
<style>
:root{--glass-bg:rgba(9,18,43,.15);--glass-border:rgba(255,255,255,.30);--glass-shadow:0 10px 40px rgba(0,0,0,.28);--glass-inset:inset 0 1px 0 rgba(255,255,255,.20)}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:"Inter",sans-serif;background-color:#050d26;color:#fff;overflow-x:hidden;margin:0;padding:0;-webkit-font-smoothing:antialiased;transition:background-color .25s ease,color .25s ease}
.hotel-backdrop{position:fixed;inset:0;z-index:-10;background:linear-gradient(rgba(5,13,38,.50),rgba(11,27,69,.62)), url('<?= h(BASE_URL.'/assets/img/bg-hero.jpg') ?>') center/cover no-repeat;transform:translateZ(0)}
.glass-panel,.mega-glass-panel{background:rgba(9,18,43,.15)!important;backdrop-filter:blur(18px) saturate(140%)!important;-webkit-backdrop-filter:blur(18px) saturate(140%)!important;border:1px solid rgba(255,255,255,.30)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.20),0 10px 40px rgba(0,0,0,.28)!important;border-radius:10px!important}
.btn-solid-white{background:rgba(255,255,255,.96);color:#0b1b45;font-weight:600;border-radius:8px;transition:all .2s ease;display:inline-flex;align-items:center;justify-content:center}
.btn-glass{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.30);color:#fff;border-radius:8px;transition:all .2s ease;display:inline-flex;align-items:center;justify-content:center}
.text-crisp{text-shadow:0 1px 3px rgba(0,0,0,.60)}
.site-header-wrap{position:sticky;top:0;z-index:60;padding-top:12px}
.alert{padding:12px 14px;border-radius:8px;font-size:14px}
.alert-err{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#fee2e2}
.alert-info{background:rgba(127,166,255,.12);border:1px solid rgba(127,166,255,.3);color:#dbeafe}
.card-row{display:flex;flex-direction:column;gap:12px;padding:16px;border-radius:8px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.1)}
*{scrollbar-width:thin;scrollbar-color:rgba(127,166,255,.25) transparent}
*::-webkit-scrollbar{width:3px;height:3px}
*::-webkit-scrollbar-thumb{background:rgba(127,166,255,.25);border-radius:99px}
</style>
</head>
<body class="min-h-screen text-white antialiased selection:bg-[#7fa6ff] selection:text-[#0b1b45]">
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<div aria-hidden="true" class="hotel-backdrop"></div>

<div class="site-header-wrap w-full max-w-[1120px] mx-auto px-4 pb-2 z-50">
  <header class="glass-panel w-full px-4 md:px-6 py-3 flex items-center justify-between relative">
    <a href="<?= h($home) ?>" class="flex items-center gap-2.5 text-white py-1 px-1.5 rounded-lg focus:outline-none z-10">
      <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"></path></svg>
      <span class="text-sm font-medium tracking-wide text-crisp">Beranda</span>
    </a>
    <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex flex-col items-center select-none pointer-events-none">
      <span class="text-base md:text-[1.15rem] font-bold tracking-[3px] text-white text-crisp leading-none">NEW KENCANA</span>
      <span class="text-[10px] md:text-[11px] font-semibold tracking-[7px] text-[#7fa6ff] mt-0.5">HOTEL</span>
    </div>
    <div class="flex items-center gap-2 z-10">
      <a class="btn-glass px-3 md:px-4 py-2 text-xs md:text-sm font-medium" href="<?= h(BASE_URL.'/pages/profil.php') ?>">Profil</a>
      <a class="btn-glass px-3 md:px-4 py-2 text-xs md:text-sm font-medium hidden sm:inline-flex" href="<?= h(BASE_URL.'/pages/logout.php') ?>">Keluar</a>
    </div>
  </header>
</div>

<section class="w-full max-w-[1120px] mx-auto px-4 pt-10 md:pt-14 pb-10">
  <div class="glass-panel p-8 md:p-10 relative overflow-hidden">
    <div class="relative z-10 space-y-3">
      <span class="inline-flex items-center gap-2 text-[11px] uppercase font-semibold tracking-[4px] text-[#7fa6ff]">Akun Tamu</span>
      <h1 class="text-2xl md:text-3xl lg:text-[2.2rem] font-light tracking-tight text-white leading-[1.25] text-crisp">Riwayat <span class="font-semibold">Pesanan Saya</span></h1>
      <p class="text-white/85 text-sm md:text-base font-light">Halo, <strong><?= h($tamu['nama'] ?? '') ?></strong>. Berikut riwayat pesanan kamar Anda. Dari sini Anda dapat melihat detail, status, dan mengajukan/memantau <strong>pengembalian dana (refund)</strong> untuk setiap pesanan.</p>
      <div class="flex flex-wrap gap-2 pt-1">
        <a class="btn-solid-white px-5 py-2.5 text-sm font-semibold" href="<?= h(BASE_URL.'/pages/kamar.php') ?>">Pesan Kamar</a>
        <a class="btn-glass px-5 py-2.5 text-sm font-medium" href="<?= h(BASE_URL.'/pages/profil.php') ?>">Profil Saya</a>
        <a class="btn-glass px-5 py-2.5 text-sm font-medium" href="<?= h(BASE_URL.'/pages/cek-pesanan.php') ?>">Cek Pesanan (Kode)</a>
      </div>
    </div>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-20">
  <?php if($err): ?><div class="alert alert-err mb-4"><?= h($err) ?></div><?php endif; ?>
  <?php if(!$rows): ?>
    <div class="glass-panel p-8 text-center">
      <div class="alert alert-info inline-block text-left">Belum ada riwayat pesanan untuk akun ini.</div>
      <div class="mt-4"><a class="btn-solid-white px-6 py-3 text-sm font-semibold" href="<?= h(BASE_URL.'/pages/kamar.php') ?>">Mulai Pesan Kamar</a></div>
    </div>
  <?php else: ?>
    <div class="flex flex-col gap-4">
      <?php foreach($rows as $r): 
        $detailUrl = BASE_URL.'/pages/cek-pesanan.php?kode='.urlencode($r['id_pemesanan']);
        $refundUrl = $detailUrl.'#refund';
      ?>
      <div class="glass-panel p-5 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-3">
          <div>
            <div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Pesanan</div>
            <div class="text-lg md:text-xl font-semibold text-white text-crisp">#<?= h($r['id_pemesanan']) ?></div>
            <div class="text-xs text-white/70 mt-0.5">Dipesan: <?= h(date('d M Y H:i', strtotime($r['tgl_pesan']))) ?> WIB · <?= h($r['sumber']) ?></div>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <span class="px-3 py-1.5 rounded-lg text-xs font-semibold" style="<?= statusColor($r['status_pesanan']) ?>"><?= h(statusLabel($r['status_pesanan'])) ?></span>
            <?php if(!empty($r['status_pembatalan'])): ?>
              <span class="px-3 py-1.5 rounded-lg text-xs font-semibold" style="<?= refundColor($r['status_pembatalan']) ?>">Refund: <?= h(refundLabel($r['status_pembatalan'])) ?></span>
            <?php endif; ?>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
          <div class="card-row">
            <div class="flex justify-between gap-3"><span class="text-white/70">Kamar</span><span class="text-white font-medium text-right"><?= h($r['kamar_info'] ?: '-') ?></span></div>
            <div class="flex justify-between gap-3"><span class="text-white/70">No. Kamar / Lantai</span><span class="<?= !empty($r['kamar_nomor']) ? 'text-[#7fa6ff] font-medium' : 'text-amber-200' ?> text-right"><?= h($r['kamar_nomor'] ?: 'Menunggu penetapan') ?></span></div>
            <div class="flex justify-between gap-3"><span class="text-white/70">Check-in / Check-out</span><span class="text-white font-medium text-right"><?= h(date('d M Y', strtotime($r['tgl_checkin']))) ?> – <?= h(date('d M Y', strtotime($r['tgl_checkout']))) ?></span></div>
            <div class="flex justify-between gap-3"><span class="text-white/70">Tamu</span><span class="text-white font-medium"><?= (int)$r['jumlah_dewasa'] ?> dewasa<?= ((int)$r['jumlah_anak']>0)?(', '.(int)$r['jumlah_anak'].' anak'):'' ?></span></div>
          </div>
          <div class="card-row">
            <div class="flex justify-between gap-3"><span class="text-white/70">Pembayaran (sukses)</span><span class="text-white font-medium"><?= h(rp($r['total_bayar_sukses'] ?? 0)) ?></span></div>
            <div class="flex justify-between gap-3"><span class="text-white/70">Status Bayar Terakhir</span><span class="text-white font-medium"><?= h($r['status_bayar_akhir'] ?: '-') ?></span></div>
            <div class="flex justify-between gap-3"><span class="text-white/70">Pengajuan Refund</span><span class="text-white font-medium text-right"><?php if(!empty($r['status_pembatalan'])): ?><?= h(refundLabel($r['status_pembatalan'])) ?><?= ($r['nominal_refund']!==null && $r['nominal_refund']!=='') ? (' · '.h(rp($r['nominal_refund']))) : '' ?><?php else: ?>Belum ada<?php endif; ?></span></div>
          </div>
        </div>

        <div class="flex flex-wrap gap-2 mt-4 pt-3 border-t border-white/10">
          <a class="btn-glass px-4 py-2 text-xs md:text-sm font-medium" href="<?= h($detailUrl) ?>">Lihat Detail & Status</a>
          <?php if(empty($r['status_pembatalan']) && $r['status_pesanan'] !== 'Cancelled'): ?>
            <a class="btn-solid-white px-4 py-2 text-xs md:text-sm font-semibold" href="<?= h($refundUrl) ?>">Ajukan Refund</a>
          <?php else: ?>
            <a class="btn-glass px-4 py-2 text-xs md:text-sm font-medium" href="<?= h($refundUrl) ?>">Lihat Status Refund</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<footer class="w-full max-w-[1120px] mx-auto px-4 pb-12">
  <div class="glass-panel p-6 md:p-8 text-center text-xs text-white/80">
    <p>&copy; <?= date('Y') ?> <?= h($namaHotel) ?>. <a class="hover:underline" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat & Ketentuan</a> · <a class="hover:underline" href="<?= h(BASE_URL.'/pages/kontak.php') ?>">Kontak</a></p>
  </div>
</footer>

<script>
(function(){
})();
</script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body>
</html>
