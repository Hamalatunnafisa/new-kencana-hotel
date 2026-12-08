<?php
require_once __DIR__ . '/../config/app.php';

function genId($prefix, $len=10){ return substr($prefix . strtoupper(bin2hex(random_bytes(4))), 0, $len); }
function gen_num_id($pdo,$table,$col,$prefix,$pad=3){
  $st=$pdo->query("SELECT $col FROM $table WHERE $col LIKE '{$prefix}%' ORDER BY $col DESC LIMIT 1");
  $last=$st->fetchColumn();
  $n=$last ? (int)preg_replace('/\D/','',substr($last,strlen($prefix)))+1 : 1;
  return $prefix.str_pad((string)$n,$pad,'0',STR_PAD_LEFT);
}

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
$waLink = "https://wa.me/{$waNum}?text=".rawurlencode("Halo $namaHotel, saya ingin menanyakan status pemesanan saya. Terima kasih.");

$kode = trim((string)($_GET['kode'] ?? ($_POST['kode'] ?? '')));
$pesanan = null; $detail = []; $tamu = null; $kritik = null; $refundReqRow = null; $err=''; $msg=''; $formErr=''; $formMsg=''; $refundErr=''; $refundMsg='';

if ($kode !== '') {
  try {
    $st = $pdo->prepare("SELECT p.*, t.nama AS nama_tamu, t.email AS email_tamu, t.no_hp AS hp_tamu
      FROM tb_pemesanan p JOIN tb_tamu t ON t.id_tamu=p.id_tamu WHERE p.id_pemesanan=? LIMIT 1");
    $st->execute([$kode]);
    $pesanan = $st->fetch();
    if ($pesanan) {
      $st = $pdo->prepare("SELECT d.*, tk.jenis_tempat_tidur, tk.harga, tk.ukuran, kk.nama_kategori, km.nomor_kamar, km.lantai
        FROM tb_detail_pemesanan d
        JOIN tb_tipe_kamar tk ON tk.id_tipe=d.id_tipe
        JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori
        LEFT JOIN tb_kamar km ON km.id_kamar=d.id_kamar
        WHERE d.id_pemesanan=?");
      $st->execute([$kode]);
      $detail = $st->fetchAll();
      $st = $pdo->prepare("SELECT * FROM tb_kritik_saran WHERE id_pemesanan=? LIMIT 1");
      $st->execute([$kode]);
      $kritik = $st->fetch();
      try {
        $st = $pdo->prepare("SELECT * FROM tb_pembatalan WHERE id_pemesanan=? LIMIT 1");
        $st->execute([$kode]);
        $refundReqRow = $st->fetch();
      } catch(Throwable $e){}
    } else {
      $err = 'Kode pemesanan tidak ditemukan. Periksa kembali kode Anda.';
    }
  } catch(Throwable $e){ $err = 'Gagal memuat data pemesanan.'; }
}

if ($pesanan && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['kirim_kritik'])) {
  $rating = (int)($_POST['rating'] ?? 0);
  $isi = trim((string)($_POST['isi_kritik'] ?? ''));
  if (!in_array($pesanan['status_pesanan'], ['Completed','Checked-out'], true)) {
    $formErr = 'Kritik & saran hanya dapat dikirim setelah pesanan selesai (selesai check-out).';
  } elseif ($kritik) {
    $formErr = 'Kritik & saran untuk pemesanan ini sudah pernah dikirim.';
  } elseif ($rating < 1 || $rating > 5 || $isi==='') {
    $formErr = 'Mohon isi rating (1-5) dan kritik/saran.';
  } else {
    try {
      $idk = genId('KS', 10);
      $ins = $pdo->prepare("INSERT INTO tb_kritik_saran (id_kritik, id_pemesanan, isi_kritik, rating, tanggal) VALUES (?,?,?,?,CURDATE())");
      $ins->execute([$idk, $pesanan['id_pemesanan'], $isi, $rating]);
      $formMsg = 'Terima kasih. Kritik & saran Anda berhasil dikirim.';
      $st = $pdo->prepare("SELECT * FROM tb_kritik_saran WHERE id_pemesanan=? LIMIT 1");
      $st->execute([$pesanan['id_pemesanan']]);
      $kritik = $st->fetch();
    } catch(Throwable $e){ $formErr = 'Gagal mengirim kritik & saran. Silakan coba lagi.'; }
  }
}

if ($pesanan && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['ajukan_refund'])) {
  if (!csrf_check($_POST['csrf'] ?? '')) {
    $refundErr = 'Sesi kedaluwarsa, silakan muat ulang halaman.';
  } elseif ($refundReqRow) {
    $refundErr = 'Pengajuan pembatalan/refund untuk pesanan ini sudah pernah dikirim.';
  } else {
    $alasan = trim((string)($_POST['alasan'] ?? ''));
    $bank = trim((string)($_POST['nama_bank'] ?? ''));
    $rek = trim((string)($_POST['no_rekening'] ?? ''));
    $an = trim((string)($_POST['atas_nama'] ?? ''));
    $bankAllowed = ['BCA','BSI','BRI','DANA','ShopeePay','OVO'];
    if ($alasan === '' || $bank === '' || $rek === '' || $an === '') {
      $refundErr = 'Mohon lengkapi alasan, bank/e-money tujuan, nomor rekening/akun, dan nama pemilik untuk pengajuan pengembalian dana (refund).';
    } elseif (!in_array($bank, $bankAllowed, true)) {
      $refundErr = 'Pilih bank/e-money tujuan refund yang valid (BCA, BSI, BRI, DANA, ShopeePay, atau OVO).';
    } else {
      try {
        $idb = gen_num_id($pdo,'tb_pembatalan','id_pembatalan','BTL-',3);
        $ins = $pdo->prepare("INSERT INTO tb_pembatalan (id_pembatalan,id_pemesanan,id_admin,tgl_pengajuan,alasan,status_pembatalan,persen_refund,nominal_refund,nama_bank,no_rekening,atas_nama,tgl_proses) VALUES (?,?,NULL,CURDATE(),?,'Requested',NULL,NULL,?,?,?,NULL)");
        $ins->execute([$idb, $pesanan['id_pemesanan'], $alasan, $bank, $rek, $an]);
        $refundMsg = 'Pengajuan pembatalan & pengembalian dana (refund) berhasil dikirim. Status: Diajukan (menunggu diproses admin).';
        $st = $pdo->prepare("SELECT * FROM tb_pembatalan WHERE id_pemesanan=? LIMIT 1");
        $st->execute([$pesanan['id_pemesanan']]);
        $refundReqRow = $st->fetch();
      } catch(Throwable $e){
        $refundErr = 'Gagal mengirim pengajuan. Pesanan ini mungkin sudah memiliki pengajuan pembatalan/refund.';
      }
    }
  }
}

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
$canReview = $pesanan && in_array($pesanan['status_pesanan'], ['Completed','Checked-out'], true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Cek Pesanan - <?= h($namaHotel) ?></title>
<meta name="description" content="Cek status pesanan dan kirim kritik & saran tamu <?= h($namaHotel) ?>.">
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
.glass-panel,.mega-glass-panel{background:rgba(9,18,43,.15)!important;background-color:rgba(255,255,255,.12);backdrop-filter:blur(18px) saturate(140%)!important;-webkit-backdrop-filter:blur(18px) saturate(140%)!important;border:1px solid rgba(255,255,255,.30)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.20),0 10px 40px rgba(0,0,0,.28)!important;border-radius:10px!important}
.btn-solid-white{background:rgba(255,255,255,.96);color:#0b1b45;font-weight:600;border-radius:8px;transition:all .2s ease}
.btn-solid-white:hover{background:#fff;box-shadow:0 0 20px rgba(255,255,255,.45);transform:translateY(-1px)}
.btn-glass{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.30);color:#fff;border-radius:8px;backdrop-filter:blur(18px) saturate(140%);-webkit-backdrop-filter:blur(18px) saturate(140%);box-shadow:inset 0 1px 0 rgba(255,255,255,.20);transition:all .2s ease}
.btn-glass:hover{background:rgba(255,255,255,.24);border-color:rgba(255,255,255,.55);transform:translateY(-1px)}
.glass-input{background:rgba(5,13,38,.40)!important;border:1px solid rgba(255,255,255,.30)!important;border-radius:10px!important;color:#fff!important;outline:none;backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);box-shadow:inset 0 1px 2px rgba(0,0,0,.25)}
.glass-input:focus{border-color:#7fa6ff!important;background:rgba(8,18,50,.65)!important}
.glass-input option{background:#0b1b45;color:#fff}
.text-crisp{text-shadow:0 1px 3px rgba(0,0,0,.60)}
.site-header-wrap{position:sticky;top:0;z-index:60;padding-top:12px}
.photo-empty{background:linear-gradient(135deg,rgba(127,166,255,.18),rgba(11,27,69,.25));display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);font-size:12px;letter-spacing:.04em}
*{scrollbar-width:thin;scrollbar-color:rgba(127,166,255,.25) transparent}
*::-webkit-scrollbar{width:3px;height:3px}
*::-webkit-scrollbar-thumb{background:rgba(127,166,255,.25);border-radius:99px}
.social-link{width:36px;height:36px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.2);color:#fff;transition:.2s}
.social-link:hover{background:rgba(255,255,255,.22);transform:translateY(-1px)}
.alert{padding:12px 14px;border-radius:8px;font-size:14px}
.alert-ok{background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#dcfce7}
.alert-err{background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#fee2e2}
.alert-info{background:rgba(127,166,255,.12);border:1px solid rgba(127,166,255,.3);color:#dbeafe}
.kv{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,.10)}
.kv:last-child{border-bottom:0}
@media (prefers-reduced-motion: reduce){html{scroll-behavior:auto}}
</style>
</head>
<body class="min-h-screen text-white antialiased selection:bg-[#7fa6ff] selection:text-[#0b1b45]">
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<div aria-hidden="true" class="hotel-backdrop"></div>

<div class="site-header-wrap w-full max-w-[1120px] mx-auto px-4 pb-2 z-50">
  <header class="glass-panel w-full px-4 md:px-6 py-3 flex items-center justify-between relative">
    <button aria-controls="open-mega-menu" aria-expanded="false" class="flex items-center gap-2.5 text-white py-1 px-1.5 rounded-lg focus:outline-none z-10" id="menu-toggle-btn" type="button">
      <svg class="w-5 h-5 text-white" fill="none" id="menu-icon" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" stroke-linejoin="round"></path></svg>
      <span class="text-sm font-medium tracking-wide text-crisp" id="menu-btn-text">Menu</span>
    </button>
    <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex flex-col items-center select-none pointer-events-none">
      <span class="text-base md:text-[1.15rem] font-bold tracking-[3px] text-white text-crisp leading-none">NEW KENCANA</span>
      <span class="text-[10px] md:text-[11px] font-semibold tracking-[7px] text-[#7fa6ff] mt-0.5">HOTEL</span>
    </div>
    <div class="flex items-center gap-2 z-10">
      <a class="btn-solid-white px-5 md:px-6 py-2 text-sm tracking-wide shadow-md flex items-center justify-center font-semibold" href="<?= h(BASE_URL.'/pages/kamar.php') ?>">Pesan</a>
    </div>
  </header>
  <div class="hidden mega-glass-panel mt-3 p-6 md:p-8 transition-all duration-300 opacity-0 transform -translate-y-2" id="open-mega-menu">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 items-start">
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff]">Menu Navigasi</h3>
        <ul class="space-y-2.5 text-sm text-white/90">
          <li><a class="hover:text-white hover:underline text-crisp menu-link" href="<?= h($home) ?>#hero-section">Beranda</a></li>
          <li><a class="hover:text-white hover:underline text-crisp menu-link" href="<?= h(BASE_URL.'/pages/tentang.php') ?>">Tentang</a></li>
          <li><a class="hover:text-white hover:underline text-crisp menu-link" href="<?= h($home) ?>#room-section">Kamar Hotel</a></li>
          <li><a class="hover:text-white hover:underline text-crisp menu-link" href="<?= h(BASE_URL.'/pages/kontak.php') ?>">Kontak</a></li>
          <li><a class="hover:text-white hover:underline text-crisp menu-link" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a></li>
        </ul>
      </div>
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff]">Tipe Kamar</h3>
        <ul class="space-y-2.5 text-sm text-white/90">
          <?php foreach($cats as $c): if(!$c['bisa_dipesan_online']) continue; ?><li><a class="hover:text-white hover:underline text-crisp menu-link" href="<?= h(BASE_URL.'/pages/kamar.php?kategori='.urlencode($c['id_kategori'])) ?>"><?= h($c['nama_kategori']) ?></a></li><?php endforeach; ?>
        </ul>
      </div>
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff]">Kontak &amp; Alamat</h3>
        <div class="space-y-2 text-sm text-white/90 leading-relaxed">
          <p class="text-crisp"><?= h($alamat) ?></p>
          <p class="text-sm text-crisp">WhatsApp: <?= h($wa) ?></p>
          <p class="text-sm text-crisp">Telepon: <?= h($telp) ?></p>
          <?php if($email): ?><p class="text-sm text-crisp"><a class="hover:underline" href="mailto:<?= h($email) ?>"><?= h($email) ?></a></p><?php endif; ?>
        </div>
      </div>
      <div class="relative overflow-hidden rounded-lg border border-white/30 shadow-md h-[180px] lg:h-[190px] w-full photo-empty"><span>Foto dari admin</span></div>
    </div>
  </div>
</div>

<section class="w-full max-w-[1120px] mx-auto px-4 pt-10 md:pt-16 pb-10">
  <div class="glass-panel p-8 md:p-12 relative overflow-hidden text-center">
    <div class="absolute -top-16 left-1/2 -translate-x-1/2 w-72 h-72 bg-[#7fa6ff]/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="relative z-10 max-w-3xl mx-auto space-y-4">
      <span class="inline-flex items-center gap-2 text-[11px] uppercase font-semibold tracking-[4.5px] text-[#7fa6ff]">Hasil Pesanan Tamu</span>
      <h1 class="text-3xl md:text-4xl lg:text-[2.6rem] font-light tracking-tight text-white leading-[1.22] text-crisp">Cek <span class="font-semibold">Pesanan</span></h1>
      <p class="text-white/90 text-sm md:text-base font-light leading-relaxed text-crisp">Masukkan kode pemesanan untuk melihat status/hasil pesanan Anda. Kritik, rating, dan saran dapat dikirim di sini setelah masa inap selesai (check-out).</p>
    </div>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-10">
  <div class="glass-panel p-6 md:p-8">
    <form method="get" action="" class="flex flex-col sm:flex-row gap-3 items-end">
      <div class="flex-1 w-full space-y-1.5">
        <label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="kode">Kode Pemesanan</label>
        <input id="kode" name="kode" type="text" required class="glass-input w-full px-4 py-3 text-sm" placeholder="Masukkan kode pemesanan Anda" value="<?= h($kode) ?>">
      </div>
      <button type="submit" class="btn-solid-white px-6 py-3 text-sm font-semibold w-full sm:w-auto">Cek Pesanan</button>
    </form>
    <?php if($err): ?><div class="alert alert-err mt-4"><?= h($err) ?></div><?php endif; ?>
  </div>
</section>

<?php if($pesanan): ?>
<section class="w-full max-w-[1120px] mx-auto px-4 mb-20">
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-7 flex flex-col gap-5">
      <div class="glass-panel p-6 md:p-8">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
          <div>
            <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Hasil Pesanan</div>
            <h2 class="text-xl md:text-2xl font-normal text-white text-crisp mt-1">Pemesanan #<?= h($pesanan['id_pemesanan']) ?></h2>
          </div>
          <span class="px-3 py-1.5 rounded-lg text-xs font-semibold" style="<?= statusColor($pesanan['status_pesanan']) ?>"><?= h(statusLabel($pesanan['status_pesanan'])) ?></span>
        </div>
        <div class="text-sm">
          <div class="kv"><span class="text-white/70">Nama Tamu</span><span class="text-white font-medium text-right"><?= h($pesanan['nama_tamu']) ?></span></div>
          <div class="kv"><span class="text-white/70">Check-in</span><span class="text-white font-medium"><?= h(date('d M Y', strtotime($pesanan['tgl_checkin']))) ?></span></div>
          <div class="kv"><span class="text-white/70">Check-out</span><span class="text-white font-medium"><?= h(date('d M Y', strtotime($pesanan['tgl_checkout']))) ?></span></div>
          <div class="kv"><span class="text-white/70">Tamu</span><span class="text-white font-medium"><?= (int)$pesanan['jumlah_dewasa'] ?> dewasa<?= ((int)$pesanan['jumlah_anak']>0)?(', '.(int)$pesanan['jumlah_anak'].' anak'):'' ?></span></div>
          <div class="kv"><span class="text-white/70">Sumber</span><span class="text-white font-medium"><?= h($pesanan['sumber']) ?></span></div>
          <?php if(!empty($pesanan['permintaan_khusus'])): ?><div class="pt-3"><div class="text-white/70 text-xs uppercase tracking-[2px] mb-1">Permintaan Khusus</div><div class="text-white/90"><?= nl2br(h($pesanan['permintaan_khusus'])) ?></div></div><?php endif; ?>
        </div>
      </div>

      <?php if($detail): ?>
      <div class="glass-panel p-6 md:p-8">
        <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold mb-3">Detail Kamar</div>
        <div class="flex flex-col gap-3">
          <?php foreach($detail as $d): ?>
            <div class="p-4 rounded-lg bg-white/5 border border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
              <div>
                <div class="text-sm font-semibold text-white"><?= h($d['nama_kategori']) ?> · <?= h($d['jenis_tempat_tidur']) ?></div>
                <div class="text-xs text-white/80 mt-1"><?= h(rtrim(rtrim(number_format((float)$d['ukuran'],1,'.',''),'0'),'.')) ?> m²</div>
                <div class="text-xs mt-1 <?= !empty($d['nomor_kamar']) ? 'text-[#7fa6ff] font-medium' : 'text-amber-200' ?>">
                  <?= !empty($d['nomor_kamar']) ? ('Kamar #'.h($d['nomor_kamar']).' · Lantai '.h($d['lantai'] ?? '-')) : 'Nomor kamar & lantai: menunggu penetapan admin' ?>
                </div>
              </div>
              <div class="text-[#7fa6ff] font-semibold text-sm"><?= h(rp((int)$d['harga_per_malam'] ?: (int)$d['harga'])) ?> <span class="text-white/70 text-xs font-normal">/ malam</span></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="lg:col-span-5 flex flex-col gap-4">
      <div class="glass-panel p-6 md:p-7" id="kritik-saran">
        <div class="mb-4">
          <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Kritik, Rating & Saran</div>
          <h3 class="text-lg font-semibold text-white text-crisp mt-1">Masukan Tamu</h3>
        </div>

        <?php if($kritik): ?>
          <div class="alert alert-ok mb-4">Terima kasih, kritik & saran untuk pesanan ini sudah diterima.</div>
          <div class="p-4 rounded-lg bg-white/5 border border-white/10">
            <div class="text-[#fbbf24] text-lg mb-1"><?= str_repeat('Î“Ã¿Ã ', max(1,min(5,(int)$kritik['rating']))) ?><span class="text-white/30"><?= str_repeat('Î“Ã¿Ã ', 5-max(1,min(5,(int)$kritik['rating']))) ?></span></div>
            <div class="text-sm text-white/90 leading-relaxed"><?= nl2br(h($kritik['isi_kritik'])) ?></div>
            <div class="text-xs text-white/60 mt-2">Dikirim: <?= h(date('d M Y', strtotime($kritik['tanggal']))) ?></div>
          </div>
        <?php elseif($canReview): ?>
          <p class="text-sm text-white/80 mb-4">Pesanan Anda telah selesai (check-out). Silakan berikan kritik, rating, dan saran Anda.</p>
          <?php if($formMsg): ?><div class="alert alert-ok mb-4"><?= h($formMsg) ?></div><?php endif; ?>
          <?php if($formErr): ?><div class="alert alert-err mb-4"><?= h($formErr) ?></div><?php endif; ?>
          <?php if(!$formMsg): ?>
          <form method="post" class="flex flex-col gap-4">
            <input type="hidden" name="kode" value="<?= h($pesanan['id_pemesanan']) ?>">
            <div class="space-y-1.5">
              <label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="rating">Rating Pengalaman</label>
              <select id="rating" name="rating" required class="glass-input w-full px-3 py-2.5 text-sm">
                <option value="">Pilih rating (1-5)</option>
                <?php $rv=(int)($_POST['rating'] ?? 0); for($i=5;$i>=1;$i--): ?><option value="<?= $i ?>" <?= $rv===$i?'selected':'' ?>><?= $i ?> - <?= str_repeat('Î“Ã¿Ã ',$i) ?></option><?php endfor; ?>
              </select>
            </div>
            <div class="space-y-1.5">
              <label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="isi_kritik">Kritik & Saran</label>
              <textarea id="isi_kritik" name="isi_kritik" rows="5" required class="glass-input w-full px-3 py-2.5 text-sm" placeholder="Tuliskan pengalaman, kritik, atau saran Anda..."><?= h($_POST['isi_kritik'] ?? '') ?></textarea>
            </div>
            <button type="submit" name="kirim_kritik" value="1" class="btn-solid-white w-full py-3 text-sm font-semibold">Kirim Kritik & Saran</button>
          </form>
          <?php endif; ?>
        <?php else: ?>
          <div class="alert alert-info">Kritik, rating, dan saran hanya dapat diisi oleh tamu yang <strong>sudah selesai check-out</strong>. Status pesanan Anda saat ini: <strong><?= h(statusLabel($pesanan['status_pesanan'])) ?></strong>.</div>
        <?php endif; ?>
      </div>

      <div class="glass-panel p-6 md:p-7" id="refund">
        <div class="mb-4">
          <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Pembatalan & Pengembalian Dana</div>
          <h3 class="text-lg font-semibold text-white text-crisp mt-1">Ajukan Refund</h3>
          <p class="text-xs text-white/75 mt-1">Ajukan pembatalan dan pengembalian dana (refund) untuk pesanan ini. Pengajuan akan diproses oleh admin sesuai ketentuan.</p>
        </div>

        <?php if(!empty($refundReqRow)): 
          $rmap=['Requested'=>'Diajukan (menunggu diproses)','Approved'=>'Disetujui','Rejected'=>'Ditolak','Completed'=>'Selesai (dana dikembalikan)'];
          $rlabel=$rmap[$refundReqRow['status_pembatalan']] ?? $refundReqRow['status_pembatalan'];
          $rstyle=($refundReqRow['status_pembatalan']==='Completed')?'background:rgba(34,197,94,.18);border:1px solid rgba(34,197,94,.35);color:#86efac':(($refundReqRow['status_pembatalan']==='Rejected')?'background:rgba(239,68,68,.18);border:1px solid rgba(239,68,68,.35);color:#fca5a5':(($refundReqRow['status_pembatalan']==='Approved')?'background:rgba(127,166,255,.18);border:1px solid rgba(127,166,255,.35);color:#cfe0ff':'background:rgba(245,158,11,.18);border:1px solid rgba(245,158,11,.35);color:#fcd34d'));
        ?>
          <div class="alert alert-info mb-3">Pengajuan pembatalan/refund untuk pesanan ini sudah tercatat.</div>
          <div class="p-4 rounded-lg bg-white/5 border border-white/10 text-sm space-y-2">
            <div class="flex items-center justify-between gap-2 flex-wrap"><span class="text-white/70">Status</span><span class="px-2.5 py-1 rounded-lg text-xs font-semibold" style="<?= $rstyle ?>"><?= h($rlabel) ?></span></div>
            <div class="kv"><span class="text-white/70">ID Pengajuan</span><span class="text-white font-medium"><?= h($refundReqRow['id_pembatalan']) ?></span></div>
            <div class="kv"><span class="text-white/70">Tanggal Pengajuan</span><span class="text-white font-medium"><?= h(date('d M Y', strtotime($refundReqRow['tgl_pengajuan']))) ?></span></div>
            <?php if(!empty($refundReqRow['alasan'])): ?><div><div class="text-white/70 text-xs mb-1">Alasan</div><div class="text-white/90"><?= nl2br(h($refundReqRow['alasan'])) ?></div></div><?php endif; ?>
            <?php if($refundReqRow['nominal_refund']!==null && $refundReqRow['nominal_refund']!==''): ?><div class="kv"><span class="text-white/70">Nominal Refund</span><span class="text-white font-medium"><?= h(rp($refundReqRow['nominal_refund'])) ?><?= $refundReqRow['persen_refund']!==null?(' ('.(int)$refundReqRow['persen_refund'].'%)'):'' ?></span></div><?php endif; ?>
            <?php if(!empty($refundReqRow['nama_bank']) || !empty($refundReqRow['no_rekening'])): ?><div class="pt-1 border-t border-white/10"><div class="text-white/70 text-xs mb-1">Rekening Tujuan Refund</div><div class="text-white/90"><?= h(trim(($refundReqRow['nama_bank'] ?? '').' '.($refundReqRow['no_rekening'] ?? ''))) ?><?= !empty($refundReqRow['atas_nama']) ? (' a.n. '.h($refundReqRow['atas_nama'])) : '' ?></div></div><?php endif; ?>
            <?php if(!empty($refundReqRow['tgl_proses'])): ?><div class="kv"><span class="text-white/70">Tanggal Proses</span><span class="text-white font-medium"><?= h(date('d M Y H:i', strtotime($refundReqRow['tgl_proses']))) ?></span></div><?php endif; ?>
          </div>
          <?php if(!empty($refundMsg)): ?><div class="alert alert-ok mt-3"><?= h($refundMsg) ?></div><?php endif; ?>
        <?php else: ?>
          <?php if(!empty($refundMsg)): ?><div class="alert alert-ok mb-4"><?= h($refundMsg) ?></div><?php endif; ?>
          <?php if(!empty($refundErr)): ?><div class="alert alert-err mb-4"><?= h($refundErr) ?></div><?php endif; ?>
          <?php if($pesanan['status_pesanan'] === 'Cancelled'): ?>
            <div class="alert alert-info">Pesanan ini sudah berstatus dibatalkan. Jika memerlukan bantuan pengembalian dana, silakan hubungi resepsionis.</div>
          <?php else: ?>
          <form method="post" class="flex flex-col gap-4">
            <input type="hidden" name="kode" value="<?= h($pesanan['id_pemesanan']) ?>">
            <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
            <div class="space-y-1.5">
              <label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="alasan">Alasan Pembatalan / Refund <span class="text-red-300">*</span></label>
              <textarea id="alasan" name="alasan" rows="3" required class="glass-input w-full px-3 py-2.5 text-sm" placeholder="Jelaskan alasan pengajuan pembatalan/pengembalian dana..."><?= h($_POST['alasan'] ?? '') ?></textarea>
            </div>
            <div class="p-3 rounded-lg bg-white/5 border border-white/10 space-y-3">
              <div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Rekening Tujuan Pengembalian Dana</div>
              <div class="space-y-1.5">
                <label class="text-[11px] uppercase tracking-[2px] text-white/70 font-semibold" for="nama_bank">Bank / E-Money Tujuan <span class="text-red-300">*</span></label>
                <?php $selBank = trim((string)($_POST['nama_bank'] ?? '')); ?>
                <select id="nama_bank" name="nama_bank" required class="glass-input w-full px-3 py-2.5 text-sm">
                  <option value="">-- Pilih Bank / E-Money --</option>
                  <optgroup label="Bank">
                    <option value="BCA" <?= $selBank==='BCA'?'selected':'' ?>>BCA</option>
                    <option value="BSI" <?= $selBank==='BSI'?'selected':'' ?>>BSI</option>
                    <option value="BRI" <?= $selBank==='BRI'?'selected':'' ?>>BRI</option>
                  </optgroup>
                  <optgroup label="E-Money">
                    <option value="DANA" <?= $selBank==='DANA'?'selected':'' ?>>DANA</option>
                    <option value="ShopeePay" <?= $selBank==='ShopeePay'?'selected':'' ?>>ShopeePay</option>
                    <option value="OVO" <?= $selBank==='OVO'?'selected':'' ?>>OVO</option>
                  </optgroup>
                </select>
              </div>
              <div class="space-y-1.5">
                <label class="text-[11px] uppercase tracking-[2px] text-white/70 font-semibold" for="no_rekening">Nomor Rekening / No. Akun <span class="text-red-300">*</span></label>
                <input id="no_rekening" name="no_rekening" type="text" required class="glass-input w-full px-3 py-2.5 text-sm" placeholder="Nomor rekening (bank) atau nomor HP/akun (e-money)" value="<?= h($_POST['no_rekening'] ?? '') ?>">
              </div>
              <div class="space-y-1.5">
                <label class="text-[11px] uppercase tracking-[2px] text-white/70 font-semibold" for="atas_nama">Atas Nama <span class="text-red-300">*</span></label>
                <input id="atas_nama" name="atas_nama" type="text" required class="glass-input w-full px-3 py-2.5 text-sm" placeholder="Nama pemilik rekening/akun" value="<?= h($_POST['atas_nama'] ?? '') ?>">
              </div>
            </div>
            <div class="text-[11px] text-white/70">Pengajuan dikirim sebagai permintaan (Requested). Besaran/persetujuan refund mengikuti ketentuan dan diproses admin.</div>
            <button type="submit" name="ajukan_refund" value="1" class="btn-solid-white w-full py-3 text-sm font-semibold">Kirim Pengajuan Refund</button>
          </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="glass-panel p-5 text-sm text-white/90">
        <div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold mb-1">Butuh Bantuan?</div>
        <p>Hubungi resepsionis 24 jam: <a class="hover:underline font-medium" href="<?= h($waLink) ?>" target="_blank" rel="noopener"><?= h($wa) ?></a><?php if($telp && $telp!==$wa): ?> · <?= h($telp) ?><?php endif; ?></p>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="w-full max-w-[1120px] mx-auto px-4 mb-6 -mt-2">
  <div class="flex flex-col items-center justify-center gap-3 text-center">
    <span class="text-xs md:text-sm uppercase font-semibold tracking-[4px] text-[#7fa6ff]">Mitra Resmi</span>
    <img src="<?= h(BASE_URL.'/assets/img/traveloka.png') ?>" alt="Traveloka" class="h-14 md:h-20 lg:h-24 w-auto object-contain bg-white/95 rounded px-4 py-2.5 shadow-md" loading="lazy">
  </div>
</section>

<footer class="w-full max-w-[1120px] mx-auto px-4 pb-12">
  <div class="glass-panel p-8 md:p-12">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-10 pb-8 border-b border-white/15">
      <div class="space-y-4">
        <div class="select-none"><span class="text-base font-bold tracking-[3px] text-white text-crisp">NEW KENCANA</span><span class="block text-[10px] font-semibold tracking-[6px] text-[#7fa6ff]">HOTEL</span></div>
        <p class="text-xs text-white/90 leading-relaxed text-crisp"><?= h($alamat) ?></p>
        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg bg-white/10 border border-white/20 text-xs text-[#7fa6ff] font-medium"><span class="w-2 h-2 rounded-full bg-[#7fa6ff]"></span><span>Layanan Resepsionis & Check-In 24 Jam</span></div>
        <div class="flex items-center gap-3 pt-1">
          <a class="social-link" href="<?= h($igUrl) ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7zm5 3.5A5.5 5.5 0 1 1 6.5 13 5.5 5.5 0 0 1 12 7.5zm0 2A3.5 3.5 0 1 0 15.5 13 3.5 3.5 0 0 0 12 9.5zM18 6.2a1 1 0 1 1-1 1 1 1 0 0 1 1-1z"/></svg></a>
          <a class="social-link" href="<?= h($tiktokUrl) ?>" target="_blank" rel="noopener" aria-label="TikTok"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M14 3h2.2a5.7 5.7 0 0 0 3.8 3.6V9a8 8 0 0 1-4-1.2v6.7a5.5 5.5 0 1 1-5.5-5.5c.3 0 .7 0 1 .1v2.5a3 3 0 1 0 2 2.8V3h.5z"/></svg></a>
          <a class="social-link" href="<?= h($waLink) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 15l-1.1 4 4.1-1.1a9.9 9.9 0 1 0 5.5-17.9zm0 18.1a8.1 8.1 0 0 1-4.1-1.1l-.3-.2-2.4.6.6-2.3-.2-.3a8.1 8.1 0 1 1 6.4 3.3zm4.5-6.1c-.2-.1-1.4-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.6.1a6.6 6.6 0 0 1-1.9-1.2 7.4 7.4 0 0 1-1.4-1.7c-.1-.2 0-.4.1-.5l.4-.5c.1-.2.2-.3.3-.5s0-.4 0-.5-.6-1.5-.8-2-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.1 5.1 0 0 0 1.1 2.7 11.6 11.6 0 0 0 4.4 3.9 5 5 0 0 0 3 .9 2.6 2.6 0 0 0 1.7-1.2 2.1 2.1 0 0 0 .1-1.2c-.1-.1-.2-.1-.5-.2z"/></svg></a>
        </div>
      </div>
      <div class="space-y-3"><h4 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff]">Navigasi Cepat</h4><ul class="space-y-2 text-xs text-white/90"><li><a class="hover:text-white text-crisp" href="<?= h($home) ?>#hero-section">Beranda</a></li><li><a class="hover:text-white text-crisp" href="<?= h(BASE_URL.'/pages/tentang.php') ?>">Tentang</a></li><li><a class="hover:text-white text-crisp" href="<?= h($home) ?>#room-section">Kamar Hotel</a></li><li><a class="hover:text-white text-crisp" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a></li></ul></div>
      <div class="space-y-3"><h4 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff]">Tipe Kamar</h4><ul class="space-y-2 text-xs text-white/90"><?php foreach($cats as $c): if(!$c['bisa_dipesan_online']) continue; ?><li><a class="hover:text-white text-crisp" href="<?= h(BASE_URL.'/pages/kamar.php?kategori='.urlencode($c['id_kategori'])) ?>"><?= h($c['nama_kategori']) ?></a></li><?php endforeach; ?></ul></div>
      <div class="space-y-3"><h4 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff]">Kontak Resmi</h4><div class="space-y-2 text-xs text-white/90 leading-relaxed"><p class="text-crisp flex flex-col"><span class="text-[#7fa6ff] font-semibold text-[11px]">WhatsApp</span> <span><?= h($wa) ?></span></p><p class="text-crisp flex flex-col"><span class="text-[#7fa6ff] font-semibold text-[11px]">Telepon</span> <span><?= h($telp) ?></span></p><?php if($email): ?><p class="text-crisp flex flex-col"><span class="text-[#7fa6ff] font-semibold text-[11px]">Email</span> <a class="hover:underline" href="mailto:<?= h($email) ?>"><?= h($email) ?></a></p><?php endif; ?></div></div>
    </div>
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/90 font-light">
      <p class="text-crisp">&copy; <?= date('Y') ?> <?= h($namaHotel) ?>. Hak Cipta Dilindungi.</p>
      <div class="flex items-center gap-4 text-[11px] text-white/75 text-crisp"><a class="hover:text-white hover:underline" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Kebijakan</a><span>&bull;</span><a class="hover:text-white hover:underline" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a></div>
    </div>
  </div>
</footer>
<script>
(function(){
  var menuBtn=document.getElementById('menu-toggle-btn'), megaMenu=document.getElementById('open-mega-menu'), menuIcon=document.getElementById('menu-icon');
  function openMenu(){ if(!megaMenu) return; megaMenu.classList.remove('hidden'); requestAnimationFrame(function(){ megaMenu.classList.remove('opacity-0','-translate-y-2'); megaMenu.classList.add('opacity-100','translate-y-0'); }); if(menuBtn) menuBtn.setAttribute('aria-expanded','true'); if(menuIcon) menuIcon.innerHTML='<path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"></path>'; }
  function closeMenu(){ if(!megaMenu) return; megaMenu.classList.remove('opacity-100','translate-y-0'); megaMenu.classList.add('opacity-0','-translate-y-2'); if(menuBtn) menuBtn.setAttribute('aria-expanded','false'); if(menuIcon) menuIcon.innerHTML='<path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" stroke-linejoin="round"></path>'; setTimeout(function(){ if(menuBtn && menuBtn.getAttribute('aria-expanded')==='false') megaMenu.classList.add('hidden'); },300); }
  if(menuBtn && megaMenu){ menuBtn.addEventListener('click',function(e){ e.stopPropagation(); var closed=megaMenu.classList.contains('hidden')||megaMenu.classList.contains('opacity-0'); closed?openMenu():closeMenu(); }); document.addEventListener('click',function(e){ if(!megaMenu.contains(e.target) && !menuBtn.contains(e.target) && !megaMenu.classList.contains('hidden')) closeMenu(); }); megaMenu.querySelectorAll('.menu-link').forEach(function(a){ a.addEventListener('click', closeMenu); }); }
})();
</script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body>
</html>
