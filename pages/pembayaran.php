<?php
require_once __DIR__ . '/../config/app.php';

function gen_code($prefix, $len=10){
  try { return substr($prefix . strtoupper(bin2hex(random_bytes(5))), 0, $len); }
  catch(Throwable $e){ return substr($prefix . strtoupper(dechex(mt_rand(0,0xfffffff))), 0, $len); }
}
function gen_num_id($pdo,$table,$col,$prefix,$pad=3){
  $st=$pdo->query("SELECT $col FROM $table WHERE $col LIKE '{$prefix}%' ORDER BY $col DESC LIMIT 1");
  $last=$st->fetchColumn();
  $n=$last ? (int)preg_replace('/\D/','',substr($last,strlen($prefix)))+1 : 1;
  return $prefix.str_pad((string)$n,$pad,'0',STR_PAD_LEFT);
}
function fasIcon($name){
  $n = mb_strtolower(trim((string)$name));
  $c='viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
  if (strpos($n,'wi-fi')!==false || strpos($n,'wifi')!==false) return '<svg '.$c.'><path d="M2.5 8.5a13.5 13.5 0 0 1 19 0"/><path d="M5.5 11.5a9.5 9.5 0 0 1 13 0"/><path d="M8.8 14.6a5 5 0 0 1 6.4 0"/><circle cx="12" cy="18.2" r="1.3" fill="currentColor" stroke="none"/></svg>';
  if ($n==='ac' || strpos($n,'pendingin')!==false || strpos($n,'air cond')!==false) return '<svg '.$c.'><rect x="2.5" y="4" width="19" height="8.5" rx="2.2"/><path d="M7 8h.01M11 8h6"/><path d="M7 16c.7-1.2 1.3-1.2 2 0s1.3 1.2 2 0 1.3-1.2 2 0 1.3 1.2 2 0 1.3-1.2 2 0"/></svg>';
  if (strpos($n,'smart tv')!==false) return '<svg '.$c.'><rect x="2.5" y="4.5" width="19" height="12" rx="2.2"/><path d="M8 20h8"/><path d="M10 16.5 9 20M14 16.5l1 3.5"/><path d="M7.5 9.5h3M7.5 12h5"/></svg>';
  if (strpos($n,'tv')!==false) return '<svg '.$c.'><rect x="2.5" y="5" width="19" height="11.5" rx="2.2"/><path d="M8 20h8"/><path d="M10 16.5 9 20M14 16.5l1 3.5"/></svg>';
  if (strpos($n,'water')!==false || strpos($n,'heater')!==false || strpos($n,'air panas')!==false) return '<svg '.$c.'><path d="M12 3.2S6.5 9 6.5 13.8a5.5 5.5 0 1 0 11 0c0-4.8-5.5-10.6-5.5-10.6z"/><path d="M9.2 14.8c.6.9 1.6 1.4 2.8 1.4s2.2-.5 2.8-1.4"/></svg>';
  if (strpos($n,'kamar mandi')!==false || strpos($n,'closet')!==false || strpos($n,'toilet')!==false || strpos($n,'bath')!==false) return '<svg '.$c.'><path d="M4 11h16v3.5A4.5 4.5 0 0 1 15.5 19h-7A4.5 4.5 0 0 1 4 14.5V11z"/><path d="M6.5 11V7.5A2.5 2.5 0 0 1 9 5h1.5"/><path d="M6 19v2M18 19v2"/><path d="M15 5.5h2v2"/></svg>';
  if (strpos($n,'kulkas')!==false || strpos($n,'mini bar')!==false) return '<svg '.$c.'><rect x="6" y="2.5" width="12" height="19" rx="2.2"/><path d="M6 9.5h12"/><path d="M9.2 6v1.8M9.2 13v3.2"/></svg>';
  if (strpos($n,'extra bed')!==false) return '<svg '.$c.'><path d="M3 17.5V9a2 2 0 0 1 2-2h4.5a3.5 3.5 0 0 1 3.5 3.5v7"/><path d="M3 13.5h18v4H3z"/><path d="M3 17.5v2M21 17.5v2"/><path d="M5.5 10.5h3"/></svg>';
  return '<svg '.$c.'><circle cx="12" cy="12" r="8.5"/><path d="M8.5 12.3l2.3 2.3 4.9-5.1"/></svg>';
}

$cats = $pdo->query("SELECT k.*, (SELECT MIN(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_min FROM tb_kategori_kamar k WHERE k.id_kategori <> 'STD' AND k.nama_kategori NOT LIKE '%Standard%' ORDER BY harga_min ASC, k.nama_kategori ASC")->fetchAll();
$namaHotel = konten('nama_hotel', defined('APP_NAME')?APP_NAME:'New Kencana Hotel');
$alamat = konten('alamat', 'Jl. Pujowiyoto No.1, Purbalingga Wetan, Purbalingga, Jawa Tengah');
$telp = konten('telepon', '0815 6818 577');
$wa = konten('whatsapp', $telp);
$emailHotel = konten('email', 'info@newkencanahotel.com');
$jamIn = cfg('jam_checkin','14:00');
$jamOut = cfg('jam_checkout','12:00');
$hargaExtra = (int)cfg('harga_extra_bed', 100000);
$dpPersen = cfg('dp_persen','50');
$batasBayar = cfg('batas_bayar_jam','24');
$home = BASE_URL.'/index.php';
$waNum = preg_replace('/[^0-9]/','',$wa); if(strpos($waNum,'0')===0) $waNum = '62'.substr($waNum,1);
$igUrl = 'https://www.instagram.com/newkencanahotel.pbg/';
$tiktokUrl = 'https://www.tiktok.com/@hotelkencana.pbg';

$src = $_SERVER['REQUEST_METHOD']==='POST' ? $_POST : $_GET;
$idKat = trim((string)($src['id_kategori'] ?? ''));
$idTipe = trim((string)($src['id_tipe'] ?? ''));
$checkin = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($src['checkin'] ?? '')) ? $src['checkin'] : date('Y-m-d');
$checkout = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($src['checkout'] ?? '')) ? $src['checkout'] : date('Y-m-d', strtotime('+1 day'));
$tamuJ = max(1, (int)($src['tamu'] ?? 1));
$extra = (string)($src['extra'] ?? '0') === '1' ? 1 : 0;
$nama = trim((string)($src['nama'] ?? ''));
$nowa = trim((string)($src['nowa'] ?? ''));
$emailIn = trim((string)($src['email'] ?? ''));
$negaraTamu = trim((string)($src['negara'] ?? 'Indonesia')); if($negaraTamu==='') $negaraTamu='Indonesia';
$untukOrangLain = ((string)($src['untuk_orang_lain'] ?? '0') === '1') ? 1 : 0;
$namaPenghuni = trim((string)($src['nama_penghuni'] ?? ''));
$kodeNegaraPenghuni = trim((string)($src['kode_negara_penghuni'] ?? ''));
$noHpPenghuni = trim((string)($src['no_hp_penghuni'] ?? ''));
$negaraPenghuni = trim((string)($src['negara_penghuni'] ?? ''));
$catatan = trim((string)($src['catatan'] ?? ''));
if ($untukOrangLain !== 1) { $namaPenghuni=''; $kodeNegaraPenghuni=''; $noHpPenghuni=''; $negaraPenghuni=''; }
$pay = (string)($src['pay'] ?? 'Cash');
if (!in_array($pay, ['Cash','QRIS','Transfer','E-Wallet'], true)) $pay = 'Cash';
$jenisBayar = (string)($src['jenis_bayar'] ?? 'Penuh');
if (!in_array($jenisBayar, ['DP','Penuh'], true)) $jenisBayar = 'Penuh';
$doCreate = ($_SERVER['REQUEST_METHOD']==='POST' && ($src['action'] ?? '') === 'create_cash');
$viewPesanan = trim((string)($_GET['pesanan'] ?? ''));

$kat = null; $tipe = null; $fasilitas=[]; $err=''; $created = null; $booking = null; $payRow = null; $drow = null;
$sessTamu = function_exists('tamu_user') ? tamu_user() : null;

// Load from DB if viewing an existing booking (PRG target / refresh-safe)
if ($viewPesanan !== '') {
  try {
    $st = $pdo->prepare("SELECT p.*, t.nama AS tamu_nama, t.no_hp AS tamu_hp, t.email AS tamu_email
      FROM tb_pemesanan p JOIN tb_tamu t ON t.id_tamu=p.id_tamu WHERE p.id_pemesanan=? LIMIT 1");
    $st->execute([$viewPesanan]);
    $booking = $st->fetch();
    if ($booking) {
      $nama = $booking['tamu_nama']; $nowa = $booking['tamu_hp']; $emailIn = (string)($booking['tamu_email'] ?? '');
      $checkin = $booking['tgl_checkin']; $checkout = $booking['tgl_checkout']; $tamuJ = (int)$booking['jumlah_dewasa'];
      $catatan = (string)($booking['permintaan_khusus'] ?? '');
      $extra = (stripos($catatan,'Extra bed') !== false) ? 1 : 0;
      $st = $pdo->prepare("SELECT d.*, tk.id_tipe, tk.id_kategori, tk.jenis_tempat_tidur, tk.harga, tk.ukuran, kk.nama_kategori, km.nomor_kamar, km.lantai
        FROM tb_detail_pemesanan d
        JOIN tb_tipe_kamar tk ON tk.id_tipe=d.id_tipe
        JOIN tb_kategori_kamar kk ON kk.id_kategori=tk.id_kategori
        LEFT JOIN tb_kamar km ON km.id_kamar=d.id_kamar
        WHERE d.id_pemesanan=? ORDER BY d.id_detail LIMIT 1");
      $st->execute([$viewPesanan]);
      $drow = $st->fetch();
      if ($drow) { $idKat=$drow['id_kategori']; $idTipe=$drow['id_tipe']; }
      $st = $pdo->prepare("SELECT * FROM tb_pembayaran WHERE id_pemesanan=? ORDER BY tgl_bayar DESC, id_pembayaran DESC LIMIT 1");
      $st->execute([$viewPesanan]);
      $payRow = $st->fetch();
      if ($payRow) $pay = $payRow['metode_bayar'];
    } else {
      $err = 'Kode pesanan tidak ditemukan.';
    }
  } catch(Throwable $e){ $err = 'Gagal memuat data pesanan.'; }
}

if ($idKat !== '' && !$err) {
  $st = $pdo->prepare("SELECT k.*, (SELECT MIN(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_min FROM tb_kategori_kamar k WHERE k.id_kategori=? LIMIT 1");
  $st->execute([$idKat]); $kat = $st->fetch();
}
if (!$kat && !$err && $viewPesanan==='') { $err = 'Data kamar tidak ditemukan. Silakan kembali dan pilih kamar.'; }
if ($kat) {
  $st = $pdo->prepare("SELECT t.* FROM tb_tipe_kamar t WHERE t.id_kategori=? ORDER BY t.harga ASC, t.jenis_tempat_tidur ASC");
  $st->execute([$kat['id_kategori']]); $tipes = $st->fetchAll();
  if ($tipes) {
    foreach($tipes as $t){ if($t['id_tipe']===$idTipe){ $tipe=$t; break; } }
    if(!$tipe) $tipe = $tipes[0];
  }
  if ($tipe) {
    try {
      $st = $pdo->prepare("SELECT fk.nama_fasilitas FROM tb_tipe_fasilitas tf JOIN tb_fasilitas_kamar fk ON fk.id_fasilitas_kamar=tf.id_fasilitas_kamar WHERE tf.id_tipe=? ORDER BY fk.nama_fasilitas");
      $st->execute([$tipe['id_tipe']]); foreach($st as $r) $fasilitas[]=$r['nama_fasilitas'];
    } catch(Throwable $e){}
  }
}

$localRoomImg = '';
if ($kat) {
  $mapImg = ['DLX'=>'assets/img/kamar/deluxe.jpeg','SMT'=>'assets/img/kamar/smart.jpeg','SUP'=>'assets/img/kamar/superior.jpeg'];
  if (!empty($mapImg[$kat['id_kategori']])) $localRoomImg = BASE_URL.'/'.$mapImg[$kat['id_kategori']];
}
$mainImg = $localRoomImg;
if (!$mainImg && $kat && !empty($kat['foto'])) $mainImg = preg_match('~^https?://~',$kat['foto']) ? $kat['foto'] : BASE_URL.'/'.ltrim($kat['foto'],'/');

function _qris_parse_tlv($s){
  $out=[]; $i=0; $len=strlen($s);
  while($i+4 <= $len){
    $tag=substr($s,$i,2); $l=(int)substr($s,$i+2,2); $i+=4;
    if($i+$l > $len) break;
    $out[]=['tag'=>$tag,'len'=>$l,'val'=>substr($s,$i,$l)];
    $i+=$l;
  }
  return $out;
}
function _qris_crc16($payload){
  $crc=0xFFFF; $poly=0x1021; $bytes=unpack('C*', $payload);
  foreach($bytes as $b){ $crc ^= ($b << 8); for($j=0;$j<8;$j++){ $crc = ($crc & 0x8000) ? (($crc<<1)^$poly) : ($crc<<1); $crc &= 0xFFFF; } }
  return strtoupper(str_pad(dechex($crc),4,'0',STR_PAD_LEFT));
}
function qris_dynamic_payload($staticPayload, $amount){
  $s=preg_replace('/\s+/','', (string)$staticPayload);
  if($s==='' || !preg_match('/^[0-9A-Za-z\.\-\* ]+$/', $staticPayload)) return '';
  $tlv=_qris_parse_tlv($s); if(!$tlv) return '';
  $amt=number_format((float)$amount, 2, '.', ''); if(substr($amt,-3)==='.00') $amt=substr($amt,0,-3);
  $rebuilt=''; $has54=false; $has01=false;
  foreach($tlv as $f){
    if($f['tag']==='63') continue;
    if($f['tag']==='01'){ $val='12'; $has01=true; }
    elseif($f['tag']==='54'){ $val=$amt; $has54=true; }
    else { $val=$f['val']; }
    $rebuilt .= $f['tag'].str_pad((string)strlen($val),2,'0',STR_PAD_LEFT).$val;
  }
  if(!$has01){ $rebuilt = '01'.'02'.'12'.$rebuilt; }
  if(!$has54){ $ins='54'.str_pad((string)strlen($amt),2,'0',STR_PAD_LEFT).$amt; $pos=strpos($rebuilt,'5303'); if($pos!==false){ $rebuilt=substr($rebuilt,0,$pos).$ins.substr($rebuilt,$pos); } else { $pos=strpos($rebuilt,'5802'); if($pos!==false){ $rebuilt=substr($rebuilt,0,$pos).$ins.substr($rebuilt,$pos); } else { $rebuilt.=$ins; } } }
  $toCrc=$rebuilt.'6304';
  return $toCrc._qris_crc16($toCrc);
}

$qrisPayloadStatic = ''; $qrisDynamic = ''; $qrisQrUrl = ''; $qrisDemo = false; $qrisImg = '';
$batasTimer = ($payRow['batas_bayar'] ?? null) ?: null;
if (!$batasTimer && $booking && !empty($booking['tgl_pesan'])) $batasTimer = date('Y-m-d H:i:s', strtotime($booking['tgl_pesan'].' +'.(int)$batasBayar.' hours'));
if (!$batasTimer) $batasTimer = date('Y-m-d H:i:s', strtotime('+'.(int)$batasBayar.' hours'));

$inTs = strtotime($checkin); $outTs = strtotime($checkout);
$nights = ($inTs && $outTs) ? (int)round(($outTs-$inTs)/86400) : 1; if($nights<1) $nights=1;
$hargaMalam = $tipe ? (int)$tipe['harga'] : (int)($kat['harga_min'] ?? 0);
$totalTagihan = ($hargaMalam + ($extra?$hargaExtra:0)) * $nights;
$dpNominal = (int)max((int)ceil($totalTagihan * (float)$dpPersen / 100), 100000);
if ($dpNominal > $totalTagihan) $dpNominal = $totalTagihan;
if ($dpNominal < 0) $dpNominal = 0;
$bayarSekarang = ($jenisBayar === 'DP') ? $dpNominal : $totalTagihan;
$sisaBayar = max($totalTagihan - $bayarSekarang, 0);
$total = $bayarSekarang; // nominal pembayaran saat ini (untuk pembuatan/cetak tagihan)

// Data tamu/pemesanan dibuat setelah login/daftar
if ($viewPesanan==='' && ($_SERVER['REQUEST_METHOD']==='POST' || $idKat!=='') && !$sessTamu) {
  $next = $_SERVER['REQUEST_URI'] ?? (BASE_URL.'/pages/pembayaran.php');
  header('Location: ' . BASE_URL . '/pages/login.php?next=' . urlencode($next)); exit;
}
// validasi wajib data tamu (setelah login/submit pemesanan)
if ($viewPesanan==='' && ($_SERVER['REQUEST_METHOD']==='POST' || $doCreate) && $sessTamu && !$err) {
  if ($nama==='' || $nowa==='' || $negaraTamu==='' || $emailIn==='') { $err = 'Data pemesan wajib diisi lengkap (nama, nomor HP/WhatsApp, negara, dan email).'; }
  elseif ($untukOrangLain===1 && ($namaPenghuni==='' || $kodeNegaraPenghuni==='' || $noHpPenghuni==='' || $negaraPenghuni==='')) { $err = 'Data penghuni wajib diisi lengkap (nama, kode negara, no. HP, dan negara) untuk pemesanan atas nama orang lain.'; }
}
$canAutoCash = ($pay==='Cash' && $doCreate && $kat && $tipe && $sessTamu && $nama!=='' && $nowa!=='' && !$err && $viewPesanan==='');
if ($canAutoCash) {
  try {
    $pdo->beginTransaction();
    $idTamu = $sessTamu['id_tamu'];
    // sinkronkan info akun tamu dari input pemesanan (sesuai skema aktual tb_tamu)
    try { $pdo->prepare("UPDATE tb_tamu SET nama=?, no_hp=?, negara=? WHERE id_tamu=?")->execute([$nama,$nowa,$negaraTamu,$idTamu]); } catch(Throwable $e){}
    $idPesanan = gen_num_id($pdo,'tb_pemesanan','id_pemesanan','PS-',4);
    $statusPesanan = 'Pending';
    $ins = $pdo->prepare("INSERT INTO tb_pemesanan (id_pemesanan,id_tamu,id_admin,sumber,tgl_pesan,tgl_checkin,tgl_checkout,jumlah_dewasa,jumlah_anak,permintaan_khusus,status_pesanan,untuk_orang_lain,nama_penghuni,kode_negara_penghuni,no_hp_penghuni,negara_penghuni) VALUES (?,?,NULL,'Online',NOW(),?,?,?,?,?,?,?,?,?,?,?)");
    $catFull = $catatan; if($extra){ $catFull = trim($catFull . ($catFull!==''?"\n":'') . 'Permintaan: Extra bed (1).'); }
    $ins->execute([$idPesanan,$idTamu,$checkin,$checkout,$tamuJ,0, ($catFull!==''?$catFull:null), $statusPesanan, $untukOrangLain, ($namaPenghuni!==''?$namaPenghuni:null), ($kodeNegaraPenghuni!==''?$kodeNegaraPenghuni:null), ($noHpPenghuni!==''?$noHpPenghuni:null), ($negaraPenghuni!==''?$negaraPenghuni:null)]);
    $idDetail = gen_num_id($pdo,'tb_detail_pemesanan','id_detail','DT-',4);
    $ins = $pdo->prepare("INSERT INTO tb_detail_pemesanan (id_detail,id_pemesanan,id_tipe,id_kamar,harga_per_malam) VALUES (?,?,?,?,?)");
    $ins->execute([$idDetail,$idPesanan,$tipe['id_tipe'],null,$hargaMalam]);
    $idBayar = gen_num_id($pdo,'tb_pembayaran','id_pembayaran','BYR-',4);
    $batas = date('Y-m-d H:i:s', strtotime('+' . (int)$batasBayar . ' hours'));
    $jenisBayarIns = ($jenisBayar === 'DP') ? 'DP' : 'Penuh';
    $catBayar = $jenisBayarIns === 'DP'
      ? ('Reservasi online (cash). DP sebesar '.rp($bayarSekarang).' dari total '.rp($totalTagihan).'. Sisa dilunasi di hotel.')
      : 'Reservasi online (cash). Pembayaran penuh di hotel.';
    $ins = $pdo->prepare("INSERT INTO tb_pembayaran (id_pembayaran,id_pemesanan,id_admin,metode_bayar,jenis_bayar,jumlah,bukti_bayar,status_bayar,batas_bayar,tgl_bayar,catatan) VALUES (?,?,NULL,'Cash',?,?,NULL,'Pending',?,NULL,?)");
    $ins->execute([$idBayar,$idPesanan,$jenisBayarIns,$bayarSekarang,$batas,$catBayar]);
    $pdo->commit();
    header('Location: ' . BASE_URL . '/pages/pembayaran.php?pesanan=' . urlencode($idPesanan) . '&ok=1');
    exit;
  } catch(Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $err = 'Gagal membuat reservasi otomatis. Silakan coba lagi atau hubungi resepsionis.';
  }
}

if ($booking) {
  $created = ['id_pemesanan'=>$booking['id_pemesanan'],'id_pembayaran'=>($payRow['id_pembayaran'] ?? '-'),'id_tamu'=>$booking['id_tamu'],'status'=>$booking['status_pesanan']];
  if ($payRow) {
    if (!empty($payRow['jenis_bayar']) && in_array($payRow['jenis_bayar'], ['DP','Penuh','Pelunasan'], true)) $jenisBayar = $payRow['jenis_bayar'];
    if (isset($payRow['jumlah']) && $payRow['jumlah'] !== '') $bayarSekarang = (int)$payRow['jumlah'];
    $total = $bayarSekarang;
  }
  $sisaBayar = max($totalTagihan - $bayarSekarang, 0);
}

// QRIS (setelah nominal final/bayar sekarang diketahui)
$qrisPayloadStatic = cfg('qris_payload',''); if($qrisPayloadStatic==='') $qrisPayloadStatic = cfg('qris_string',''); if($qrisPayloadStatic==='') $qrisPayloadStatic = cfg('qris_merchant','');
$qrisDynamic = ($qrisPayloadStatic!=='') ? qris_dynamic_payload($qrisPayloadStatic, $bayarSekarang) : '';
$qrisQrUrl = $qrisDynamic!=='' ? ('https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=0&data='.rawurlencode($qrisDynamic)) : '';
$qrisDemo = false;
$qrisImg = cfg('qris_image',''); if($qrisImg==='') $qrisImg = cfg('gambar_qris',''); if($qrisImg==='') $qrisImg = cfg('qris',''); if($qrisImg==='') $qrisImg = konten('qris_image',''); if($qrisImg==='') $qrisImg = konten('gambar_qris','');
if ($qrisImg !== '' && !preg_match('~^https?://~',$qrisImg)) $qrisImg = BASE_URL.'/'.ltrim($qrisImg,'/');
if ($qrisImg === '') {
  foreach(['uploads/qris.png','uploads/qris.jpg','uploads/qris.jpeg','assets/img/qris.png','assets/img/qris.jpg','assets/img/qris.jpeg'] as $qp){ if(file_exists(__DIR__.'/../'.$qp)){ $qrisImg = BASE_URL.'/'.$qp; break; } }
}
if ($qrisQrUrl !== '') { $qrisImg = $qrisQrUrl; } // QRIS dinamis per tagihan
elseif ($qrisImg === '') {
  $demoText = "TAGIHAN PEMBAYARAN\n".$namaHotel."\nPesanan: ".($booking['id_pemesanan'] ?? ($created['id_pemesanan'] ?? '-'))."\nNominal: Rp ".number_format((float)$bayarSekarang,0,',','.')."\nJenis: ".($jenisBayar==='DP'?'DP':'Penuh')." (Demo Presentasi)";
  $qrisImg = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=0&data='.rawurlencode($demoText);
  $qrisDemo = true;
}

$waText = "Halo $namaHotel, saya ingin konfirmasi pemesanan.\n"
  .($created?"Kode Pesanan: {$created['id_pemesanan']}\n":'')
  ."Kamar: ".($kat?$kat['nama_kategori']:'-').($tipe?" ({$tipe['jenis_tempat_tidur']})":'')."\n"
  ."Nama: $nama\nWhatsApp: $nowa\nCheck-in: $checkin\nCheck-out: $checkout\nTamu: $tamuJ\n"
  ."Extra bed: ".($extra?'Ya':'Tidak')."\nMetode bayar: $pay".($pay!=='Cash'?' (Online)':' (Cash)')."\n"
  ."Jenis bayar: ".($jenisBayar==='DP'?'DP (Uang Muka)':'Bayar Penuh')."\n"
  ."Total tagihan: ".rp($totalTagihan)."\nBayar sekarang: ".rp($bayarSekarang).($jenisBayar==='DP'?"\nSisa: ".rp($sisaBayar):'')."\nMohon konfirmasi ketersediaan dan langkah selanjutnya. Terima kasih.";
$waLinkPay = "https://wa.me/{$waNum}?text=".rawurlencode($waText);

$methodLabel = $pay==='Cash' ? 'Bayar di Hotel (Cash)' : ($pay==='Transfer' ? 'Transfer Bank / Virtual Account' : $pay);
$statusBayar = $payRow ? ($payRow['status_bayar'] ?? 'Pending') : ($created ? 'Pending' : '-');
$statusPesananDb = $booking ? ($booking['status_pesanan'] ?? '-') : '-';
$okFlag = isset($_GET['ok']) && $_GET['ok']=='1';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title>Detail Pembayaran - <?= h($namaHotel) ?></title>
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','sans-serif']},colors:{brandNavy:'#0b1b45',brandDark:'#050d26',brandAccent:'#7fa6ff'},borderRadius:{'custom':'10px'}}}}</script>
<style>
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:"Inter",sans-serif;background-color:#050d26;color:#fff;overflow-x:hidden;margin:0;padding:0;-webkit-font-smoothing:antialiased}
.hotel-backdrop{position:fixed;inset:0;z-index:-10;background:linear-gradient(rgba(5,13,38,.50),rgba(11,27,69,.62)), url('<?= h(BASE_URL.'/assets/img/bg-hero.jpg') ?>') center/cover no-repeat;transform:translateZ(0)}
.glass-panel,.mega-glass-panel{background:rgba(9,18,43,.15)!important;backdrop-filter:blur(18px) saturate(140%)!important;-webkit-backdrop-filter:blur(18px) saturate(140%)!important;border:1px solid rgba(255,255,255,.30)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.20),0 10px 40px rgba(0,0,0,.28)!important;border-radius:10px!important}
.btn-solid-white{background:rgba(255,255,255,.96);color:#0b1b45;font-weight:600;border-radius:8px;transition:all .2s ease}
.btn-solid-white:hover{background:#fff;box-shadow:0 0 20px rgba(255,255,255,.45);transform:translateY(-1px)}
.btn-glass{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.30);color:#fff;border-radius:8px;backdrop-filter:blur(18px) saturate(140%);-webkit-backdrop-filter:blur(18px) saturate(140%);transition:all .2s ease}
.text-crisp{text-shadow:0 1px 3px rgba(0,0,0,.60)} 
.site-header-wrap{position:sticky;top:0;z-index:60;padding-top:12px}
.photo-empty{background:linear-gradient(135deg,rgba(127,166,255,.18),rgba(11,27,69,.25));display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);font-size:12px;letter-spacing:.04em}
*{scrollbar-width:thin;scrollbar-color:rgba(127,166,255,.25) transparent}
*::-webkit-scrollbar{width:3px;height:3px} *::-webkit-scrollbar-thumb{background:rgba(127,166,255,.25);border-radius:99px}
.kv{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid rgba(255,255,255,.10)} .kv:last-child{border-bottom:0}
.room-photo{width:100%;height:100%;object-fit:cover;display:block}
.fac-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,rgba(127,166,255,.22),rgba(127,166,255,.08));border:1px solid rgba(127,166,255,.35);color:#cfe0ff;flex:0 0 40px}
.fac-icon svg{width:20px;height:20px}
.social-link{width:36px;height:36px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.2);color:#fff;transition:.2s}
.pay-tab{flex:1;padding:10px 8px;border-radius:8px;font-size:13px;font-weight:600;border:1px solid rgba(255,255,255,.12);background:rgba(255,255,255,.05);color:rgba(255,255,255,.8)}
.pay-tab.on{background:rgba(127,166,255,.18);border-color:rgba(127,166,255,.45);color:#fff}
.otab{display:none}.otab.active{display:flex}
.alert-ok{padding:14px 16px;border-radius:8px;background:rgba(34,197,94,.12);border:1px solid rgba(34,197,94,.3);color:#dcfce7}
.alert-err{padding:14px 16px;border-radius:8px;background:rgba(239,68,68,.12);border:1px solid rgba(239,68,68,.3);color:#fee2e2}
.copy-badge{display:inline-flex;align-items:center;gap:6px;padding:6px 10px;border-radius:8px;background:rgba(127,166,255,.12);border:1px dashed rgba(127,166,255,.4);color:#cfe0ff;font-family:ui-monospace,monospace;font-weight:700;letter-spacing:.08em}
</style>
</head>
<body class="min-h-screen text-white antialiased selection:bg-[#7fa6ff] selection:text-[#0b1b45]">
<?php include __DIR__ . '/../includes/page-loader.php'; ?>
<div aria-hidden="true" class="hotel-backdrop"></div>

<div class="site-header-wrap w-full max-w-[1120px] mx-auto px-4 pb-2 z-50">
  <header class="glass-panel w-full px-4 md:px-6 py-3 flex items-center justify-between relative">
    <a href="<?= h($home) ?>" class="flex items-center gap-2.5 text-white py-1 px-1.5 rounded-lg z-10">
      <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6" stroke-linecap="round" stroke-linejoin="round"></path></svg>
      <span class="text-sm font-medium tracking-wide text-crisp">Beranda</span>
    </a>
    <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex flex-col items-center select-none pointer-events-none">
      <span class="text-base md:text-[1.15rem] font-bold tracking-[3px] text-white text-crisp leading-none">NEW KENCANA</span>
      <span class="text-[10px] md:text-[11px] font-semibold tracking-[7px] text-[#7fa6ff] mt-0.5">HOTEL</span>
    </div>
    <div class="flex items-center gap-2 z-10">
    </div>
  </header>
</div>

<section class="w-full max-w-[1120px] mx-auto px-4 pt-8 md:pt-12 pb-6">
  <div class="glass-panel p-7 md:p-10 relative overflow-hidden">
    <div class="absolute -top-16 left-1/3 w-72 h-72 bg-[#7fa6ff]/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="relative z-10 flex flex-col md:flex-row md:items-end md:justify-between gap-4">
      <div>
        <span class="inline-flex items-center gap-2 text-[11px] uppercase font-semibold tracking-[4px] text-[#7fa6ff]">Detail Pembayaran</span>
        <h1 class="text-2xl md:text-3xl lg:text-[2.2rem] font-light tracking-tight text-white leading-[1.25] text-crisp mt-2">Rincian & <span class="font-semibold">Pembayaran Reservasi</span></h1>
        <p class="text-white/85 text-sm md:text-base font-light mt-2 max-w-2xl">Halaman detail pemesanan dan instruksi pembayaran (metode sesuai sistem: Cash, QRIS, Transfer, E-Wallet).</p>
      </div>
      <?php if($created): ?>
      <div class="shrink-0 p-4 rounded-lg bg-emerald-500/10 border border-emerald-400/30">
        <div class="text-[11px] uppercase tracking-[2px] text-emerald-300 font-semibold">Nomor Pesanan</div>
        <div class="text-2xl font-bold text-white mt-1 tracking-wide"><?= h($created['id_pemesanan']) ?></div>
        <div class="text-xs text-white/80 mt-1">ID Bayar: <?= h($created['id_pembayaran']) ?> • Pesanan: <?= h($statusPesananDb!=='-'?$statusPesananDb:$created['status']) ?> • Bayar: <?= h($statusBayar) ?></div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="w-full max-w-[1120px] mx-auto px-4 pb-16">
  <?php if($okFlag && $created): ?>
    <div class="alert-ok glass-panel mb-5" role="status" aria-live="polite">
      <div class="flex items-start gap-3">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="shrink-0 mt-0.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="m8.5 12.5 2.5 2.5 4.5-5"/></svg>
        <div>
          <div class="font-semibold text-white">Pemesanan berhasil dibuat!</div>
          <div class="text-sm text-emerald-100/90 mt-0.5">Nomor pesanan kamu <strong><?= h($created['id_pemesanan']) ?></strong> sudah tercatat. Simpan nomor ini untuk cek status dan pembayaran.</div>
        </div>
      </div>
    </div>
  <?php endif; ?>
  <?php if($err): ?>
    <div class="alert-err glass-panel"><?= h($err) ?></div>
  <?php elseif($kat): ?>
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-7 flex flex-col gap-5">
      <div class="glass-panel overflow-hidden">
        <div class="relative h-[260px] md:h-[380px] w-full overflow-hidden">
          <?php if($mainImg): ?><img src="<?= h($mainImg) ?>" alt="<?= h($kat['nama_kategori']) ?>" class="room-photo">
          <?php else: ?><div class="w-full h-full photo-empty text-sm">Foto kamar (dari admin)</div><?php endif; ?>
          <div class="absolute bottom-0 left-0 right-0 p-4 md:p-5 bg-gradient-to-t from-[#050d26]/85 via-[#050d26]/30 to-transparent">
            <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold"><?= h($kat['nama_kategori']) ?><?= $tipe?(' • '.h($tipe['jenis_tempat_tidur'])):'' ?></div>
            <div class="text-xl md:text-2xl font-semibold text-white text-crisp mt-1"><?= h($kat['nama_kategori']) ?></div>
          </div>
        </div>
      </div>

      <div class="glass-panel p-6 md:p-8">
        <div class="flex items-center justify-between gap-3 mb-4">
          <div><div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Ringkasan Pemesanan</div><h2 class="text-lg md:text-xl font-semibold text-white text-crisp mt-1">Detail Tamu & Menginap</h2></div>
          <?php if($created): ?><span class="text-xs px-3 py-1.5 rounded bg-emerald-500/15 border border-emerald-400/30 text-emerald-200 font-semibold">Reservasi tercatat</span><?php endif; ?>
        </div>
        <div class="text-sm">
          <div class="kv"><span class="text-white/70">Nama Tamu</span><span class="text-white font-medium text-right"><?= h($nama ?: '-') ?></span></div>
          <div class="kv"><span class="text-white/70">WhatsApp</span><span class="text-white font-medium"><?= h($nowa ?: '-') ?></span></div>
          <?php if($emailIn!==''): ?><div class="kv"><span class="text-white/70">Email</span><span class="text-white font-medium text-right"><?= h($emailIn) ?></span></div><?php endif; ?>
          <div class="kv"><span class="text-white/70">Kamar</span><span class="text-white font-medium text-right"><?= h($kat['nama_kategori']) ?><?= $tipe?(' ('.h($tipe['jenis_tempat_tidur']).')'):'' ?></span></div>
          <?php if($drow && !empty($drow['nomor_kamar'])): ?>
          <div class="kv"><span class="text-white/70">Nomor Kamar</span><span class="text-white font-semibold text-right">#<?= h($drow['nomor_kamar']) ?></span></div>
          <div class="kv"><span class="text-white/70">Lantai</span><span class="text-white font-medium text-right">Lantai <?= h($drow['lantai'] ?? '-') ?></span></div>
          <?php elseif($created): ?>
          <div class="kv"><span class="text-white/70">Nomor Kamar / Lantai</span><span class="text-amber-200 font-medium text-right">Menunggu penetapan/admin</span></div>
          <?php endif; ?>
          <div class="kv"><span class="text-white/70">Check-in</span><span class="text-white font-medium"><?= h(date('d M Y', strtotime($checkin))) ?> • <?= h($jamIn) ?> WIB</span></div>
          <div class="kv"><span class="text-white/70">Check-out</span><span class="text-white font-medium"><?= h(date('d M Y', strtotime($checkout))) ?> • <?= h($jamOut) ?> WIB</span></div>
          <div class="kv"><span class="text-white/70">Durasi</span><span class="text-white font-medium"><?= $nights ?> malam</span></div>
          <div class="kv"><span class="text-white/70">Tamu</span><span class="text-white font-medium"><?= $tamuJ ?> orang</span></div>
          <div class="kv"><span class="text-white/70">Extra Bed</span><span class="text-white font-medium"><?= $extra?('Ya (+'.rp($hargaExtra).'/malam)'):'Tidak' ?></span></div>
          <?php if($catatan!==''): ?><div class="pt-3"><div class="text-white/70 text-xs uppercase tracking-[2px] mb-1">Catatan</div><div class="text-white/90"><?= nl2br(h($catatan)) ?></div></div><?php endif; ?>
        </div>
        <?php if($created): ?>
        <div class="mt-4 p-4 rounded-lg bg-white/5 border border-white/10">
          <div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold mb-2">Informasi Reservasi<?= ($booking?'':' (Otomatis)') ?></div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm">
            <div><span class="text-white/70">Nomor Pesanan:</span> <strong class="text-white"><?= h($created['id_pemesanan']) ?></strong></div>
            <div><span class="text-white/70">ID Pembayaran:</span> <strong class="text-white"><?= h($created['id_pembayaran']) ?></strong></div>
            <div><span class="text-white/70">Metode (DB):</span> <strong class="text-white"><?= h($pay) ?></strong></div>
            <div><span class="text-white/70">Jenis Bayar:</span> <strong class="text-white"><?= h($jenisBayar==='DP'?'DP (Uang Muka)':($jenisBayar==='Pelunasan'?'Pelunasan':'Bayar Penuh')) ?></strong></div>
            <div><span class="text-white/70">Total Tagihan:</span> <strong class="text-white"><?= h(rp($totalTagihan)) ?></strong></div>
            <div><span class="text-white/70">Bayar Sekarang:</span> <strong class="text-white"><?= h(rp($bayarSekarang)) ?></strong></div>
            <?php if($jenisBayar==='DP' && $sisaBayar>0): ?><div><span class="text-white/70">Sisa Tagihan:</span> <strong class="text-amber-200"><?= h(rp($sisaBayar)) ?></strong></div><?php endif; ?>
            <div><span class="text-white/70">Status Bayar:</span> <strong class="<?= $statusBayar==='Success'?'text-emerald-300':($statusBayar==='Failed'||$statusBayar==='Expired'?'text-red-300':'text-amber-200') ?>"><?= h($statusBayar) ?></strong></div>
            <div><span class="text-white/70">Status Pesanan:</span> <strong class="text-white"><?= h($statusPesananDb) ?></strong></div>
          </div>
          <p class="text-xs text-white/70 mt-2">Simpan nomor pesanan ini. Cek pembaruan status di <a class="text-[#7fa6ff] hover:underline" href="<?= h(BASE_URL.'/pages/cek-pesanan.php?kode='.urlencode($created['id_pemesanan'])) ?>">Cek Pesanan</a>. <a class="text-[#7fa6ff] hover:underline" href="<?= h(BASE_URL.'/pages/pembayaran.php?pesanan='.urlencode($created['id_pemesanan'])) ?>">Muat ulang status</a> untuk melihat perubahan setelah admin mencatat/memverifikasi pembayaran.</p>
        </div>
        <?php endif; ?>
      </div>

      <?php if($fasilitas): ?>
      <div class="glass-panel p-6 md:p-8">
        <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold mb-3">Fasilitas Kamar</div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <?php foreach(array_slice($fasilitas,0,10) as $f): ?>
            <div class="flex items-center gap-3 p-3 rounded-lg bg-white/5 border border-white/10"><div class="fac-icon"><?= fasIcon($f) ?></div><div class="text-sm font-medium text-white text-crisp"><?= h($f) ?></div></div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="lg:col-span-5 flex flex-col gap-4 lg:sticky lg:top-24">
      <div class="glass-panel p-6 md:p-7">
        <div class="flex items-center justify-between gap-2 mb-3">
          <div><div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Rincian Biaya</div><div class="text-lg font-semibold text-white text-crisp mt-1">Estimasi Pembayaran</div></div>
          <span class="text-[10px] px-2.5 py-1 rounded bg-white/10 border border-white/20 text-white/90 font-semibold uppercase">Aman</span>
        </div>
        <div class="p-4 rounded-lg bg-white/5 border border-white/10 text-sm space-y-1.5">
          <div class="flex justify-between"><span class="text-white/80">Tarif (<?= h(rp($hargaMalam)) ?> x <?= $nights ?> malam)</span><span class="text-white font-medium"><?= h(rp($hargaMalam*$nights)) ?></span></div>
          <?php if($extra): ?><div class="flex justify-between"><span class="text-white/80">Extra bed (<?= h(rp($hargaExtra)) ?> x <?= $nights ?>)</span><span class="text-white font-medium"><?= h(rp($hargaExtra*$nights)) ?></span></div><?php endif; ?>
          <div class="border-t border-white/10 pt-2 mt-1 flex justify-between items-baseline"><span class="text-white font-semibold">Total Tagihan</span><span class="text-white text-lg font-semibold"><?= h(rp($totalTagihan)) ?></span></div>
          <div class="flex justify-between items-baseline"><span class="text-white font-semibold">Bayar Sekarang (<?= h($jenisBayar==='DP'?'DP':'Penuh') ?>)</span><span class="text-[#7fa6ff] text-2xl font-bold"><?= h(rp($bayarSekarang)) ?></span></div>
          <?php if($jenisBayar==='DP' && $sisaBayar>0): ?><div class="flex justify-between items-baseline"><span class="text-white/80">Sisa Tagihan</span><span class="text-amber-200 font-semibold"><?= h(rp($sisaBayar)) ?></span></div><?php endif; ?>
          <div class="text-[11px] text-white/70 pt-1">Metode: <strong class="text-white"><?= h($methodLabel) ?></strong> (DB: <?= h($pay) ?>). Jenis: <strong class="text-white"><?= h($jenisBayar==='DP'?'DP (Uang Muka)':'Bayar Penuh') ?></strong>. <?php if($jenisBayar==='DP'): ?>DP minimal Rp 100.000 (<?= h($dpPersen) ?>% dari total, minimum Rp 100.000) &mdash; sisa dilunasi sesuai ketentuan.<?php else: ?>Pembayaran lunas.<?php endif; ?> Batas bayar <?= h($batasBayar) ?> jam. Total final dikonfirmasi resepsionis.</div>
        </div>
      </div>

      <?php if($created && $pay==='Cash'): ?>
      <div class="glass-panel p-6 md:p-7 flex flex-col gap-4 border border-emerald-400/25">
        <div class="flex items-start gap-3">
          <div class="w-10 h-10 rounded-full bg-emerald-500/15 text-emerald-300 flex items-center justify-center shrink-0"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg></div>
          <div>
            <div class="text-sm font-semibold text-white"><?= ($okFlag || !$booking) ? 'Pembayaran Cash &mdash; Berhasil Dicatat (Otomatis)' : 'Detail Pembayaran Cash' ?></div>
            <div class="text-xs text-white/80 mt-1">
              <?php if($statusBayar==='Success'): ?>
                Pembayaran <?= h($jenisBayar==='DP'?'DP (uang muka)':'penuh') ?> telah <strong>berhasil/diverifikasi</strong>.<?php if($jenisBayar==='DP' && $sisaBayar>0): ?> Sisa tagihan <strong><?= h(rp($sisaBayar)) ?></strong> dilunasi sesuai ketentuan.<?php endif; ?> Silakan menuju <strong>resepsionis</strong> untuk proses check-in dan <strong>pengambilan kunci kamar</strong> dengan menunjukkan nomor pesanan.
              <?php else: ?>
                Reservasi & pembayaran cash (<?= h($jenisBayar==='DP'?'DP/uang muka':'penuh') ?>) <strong>tercatat otomatis</strong> (uji coba) dan Anda mendapatkan nomor pesanan tanpa konfirmasi WhatsApp. Bayar sekarang: <strong><?= h(rp($bayarSekarang)) ?></strong><?php if($jenisBayar==='DP' && $sisaBayar>0): ?> (sisa <strong><?= h(rp($sisaBayar)) ?></strong> dilunasi di hotel/sesuai ketentuan)<?php endif; ?>. Setelah pembayaran diverifikasi/dicatat oleh admin, silakan menuju <strong>resepsionis</strong> untuk <strong>pengambilan kunci kamar</strong> dengan menunjukkan nomor pesanan.
              <?php endif; ?>
            </div>
          </div>
        </div>
        <div class="p-4 rounded-lg bg-white/5 border border-white/10 space-y-2 text-sm">
          <div class="flex items-center justify-between gap-2"><span class="text-white/70">Nomor Pesanan</span><span class="copy-badge" id="kodePesanan"><?= h($created['id_pemesanan']) ?></span></div>
          <div class="flex items-center justify-between gap-2"><span class="text-white/70">Total Tagihan</span><span class="text-white font-semibold"><?= h(rp($totalTagihan)) ?></span></div>
          <div class="flex items-center justify-between gap-2"><span class="text-white/70">Bayar Sekarang (<?= h($jenisBayar==='DP'?'DP':'Penuh') ?>)</span><span class="text-white font-semibold"><?= h(rp($bayarSekarang)) ?></span></div>
          <?php if($jenisBayar==='DP' && $sisaBayar>0): ?><div class="flex items-center justify-between gap-2"><span class="text-white/70">Sisa Tagihan</span><span class="text-amber-200 font-semibold"><?= h(rp($sisaBayar)) ?></span></div><?php endif; ?>
          <div class="flex items-center justify-between gap-2"><span class="text-white/70">Status Bayar</span><span class="<?= $statusBayar==='Success'?'text-emerald-300':($statusBayar==='Failed'||$statusBayar==='Expired'?'text-red-300':'text-amber-200') ?> font-semibold"><?= h($statusBayar) ?></span></div>
          <div class="flex items-center justify-between gap-2"><span class="text-white/70">Status Pesanan</span><span class="text-white font-semibold"><?= h($statusPesananDb) ?></span></div>
        </div>
        <div class="flex flex-col gap-2">
          <button type="button" class="btn-solid-white w-full py-3 text-sm font-semibold" onclick="copyKode()">Salin Nomor Pesanan</button>
          <a class="btn-glass w-full py-3 text-sm font-medium text-center" href="<?= h(BASE_URL.'/pages/cek-pesanan.php?kode='.urlencode($created['id_pemesanan'])) ?>">Buka Cek Pesanan</a>
          <a class="btn-glass w-full py-3 text-sm font-medium text-center" href="<?= h(BASE_URL.'/pages/pembayaran.php?pesanan='.urlencode($created['id_pemesanan'])) ?>">Muat Ulang Status Pembayaran</a>
        </div>
        <p class="text-[11px] text-white/70">Status diperbarui setelah admin memverifikasi/mencatat pembayaran. Muat ulang halaman ini untuk melihat status terbaru, lalu tunjukkan nomor pesanan ke resepsionis untuk pengambilan kunci.</p>
      </div>
      <?php else: ?>
      <div class="glass-panel p-6 md:p-7 flex flex-col gap-4">
        <div><div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Instruksi Pembayaran</div><div class="text-sm text-white/85 mt-1">Metode: <strong class="text-white"><?= h($methodLabel) ?></strong> (DB: <?= h($pay) ?>)</div></div>
        <div class="p-4 rounded-lg bg-emerald-500/10 border border-emerald-400/25 text-sm">
          <div class="flex items-start gap-2">
            <svg class="w-5 h-5 text-emerald-300 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 3l8 4v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V7l8-4z"/><path d="M9 12l2 2 4-4"/></svg>
            <div><div class="font-semibold text-white">Rekomendasi paling aman</div><div class="text-white/85 mt-0.5 text-xs leading-relaxed"><strong>Bayar di Hotel (Cash)</strong> langsung di resepsionis adalah pilihan paling aman (tanpa risiko salah transfer/tautan). Untuk pembayaran online, lakukan <strong>verifikasi tujuan/nominal/QR</strong> hanya melalui kontak resmi hotel dan kirim bukti untuk diverifikasi resepsionis sebelum dianggap sah.</div></div>
          </div>
        </div>
        <div class="flex gap-2">
          <button type="button" class="pay-tab on" data-otab="qris" onclick="switchTab('qris',this)">QRIS</button>
          <button type="button" class="pay-tab" data-otab="va" onclick="switchTab('va',this)">Transfer/VA</button>
          <button type="button" class="pay-tab" data-otab="ewallet" onclick="switchTab('ewallet',this)">E-Wallet</button>
        </div>
        <div class="p-4 rounded-lg bg-white/5 border border-white/10">
          <div id="otab-qris" class="otab active flex-col gap-3">
            <div class="text-xs text-white/85 space-y-3">
              <p class="font-medium text-white">Bayar via QRIS (metode: QRIS)</p>
              <div class="flex flex-col sm:flex-row gap-4 items-center sm:items-start">
                <div class="bg-white rounded-[4px] p-3 shrink-0 flex flex-col items-center justify-center min-w-[180px]">
                  <?php if($qrisImg): ?>
                    <img src="<?= h($qrisImg) ?>" alt="QRIS Tagihan <?= h($namaHotel) ?>" class="w-44 h-44 object-contain">
                    <?php if($qrisDynamic!==''): ?><div class="text-[10px] text-slate-600 mt-1 text-center font-medium">QRIS dinamis per tagihan</div>
                    <?php elseif(!empty($qrisDemo)): ?><div class="text-[10px] text-amber-700 mt-1 text-center font-medium">QR Tagihan (Demo/Presentasi)</div><?php endif; ?>
                  <?php else: ?>
                    <div class="w-44 h-44 flex items-center justify-center text-center text-xs text-slate-600 px-2">QRIS belum tersedia.</div>
                  <?php endif; ?>
                </div>
                <div class="flex-1 space-y-2 w-full">
                  <div class="p-3 rounded-lg bg-white/5 border border-white/10">
                    <div class="text-[11px] uppercase tracking-[1px] text-[#7fa6ff] font-semibold">Batas Waktu Pembayaran</div>
                    <div id="qrisTimer" class="text-xl font-bold text-amber-200 mt-1" data-deadline="<?= h($batasTimer) ?>">24:00:00</div>
                    <div class="text-[11px] text-white/70 mt-1">Selesaikan pembayaran dalam 24 jam (sebelum <?= h(date('d/m/Y H:i', strtotime($batasTimer))) ?> WIB).</div>
                  </div>
                  <div class="text-[11px] text-white/75">Bayar sekarang (<?= h($jenisBayar==='DP'?'DP':'Penuh') ?>): <strong class="text-white"><?= h(rp($bayarSekarang)) ?></strong><?= $qrisDynamic!=='' ? ' &mdash; nominal tertanam di QRIS.' : ((!empty($qrisDemo)) ? ' &mdash; QR tagihan demo per pesanan (presentasi), bukan pembayaran live.' : '.') ?><?php if($jenisBayar==='DP' && $sisaBayar>0): ?> <span class="block mt-0.5">Total tagihan <?= h(rp($totalTagihan)) ?>, sisa <?= h(rp($sisaBayar)) ?>.</span><?php endif; ?></div>
                </div>
              </div>
              <ol class="list-decimal list-inside space-y-1 text-white/80"><li>Scan QRIS di atas (tagihan sesuai pesanan Anda) dan bayar sesuai nominal <strong class="text-white"><?= h(rp($bayarSekarang)) ?></strong><?php if($jenisBayar==='DP' && $sisaBayar>0): ?> (DP, sisa <?= h(rp($sisaBayar)) ?> dilunasi kemudian)<?php endif; ?>.</li><li>Selesaikan pembayaran sebelum timer berakhir (24 jam).</li><li>Simpan bukti pembayaran dan tunjukkan ke resepsionis untuk verifikasi & pencatatan.</li></ol>
            </div>
          </div>
          <div id="otab-va" class="otab flex-col gap-3">
            <p class="text-xs text-white/85">Pembayaran dicatat sebagai <strong>Transfer</strong>.</p>
            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-400/30 text-xs text-amber-100">Untuk keamanan, <strong>nomor rekening/Virtual Account tidak ditampilkan di halaman ini</strong>. Minta nomor VA/rekening tujuan, nama penerima, dan nominal final langsung dari resepsionis melalui kontak resmi, lalu <strong>verifikasi sebelum transfer</strong>.</div>
            <div class="p-3 rounded-lg bg-white/5 border border-white/10"><div class="text-[11px] uppercase tracking-[1px] text-[#7fa6ff] font-semibold">Kontak Resmi Verifikasi</div><div class="text-sm text-white font-medium">Resepsionis <?= h($namaHotel) ?></div><div class="text-[11px] text-white/70">Minta VA/rekening & nominal final via kontak resmi (telepon: <?= h($telp) ?>).</div></div>
            <div class="text-[11px] text-white/70">Setelah transfer, simpan bukti dan tunjukkan ke resepsionis untuk verifikasi & pencatatan (metode: Transfer).</div>
          </div>
          <div id="otab-ewallet" class="otab flex-col gap-3">
            <p class="text-xs text-white/85">Pembayaran dicatat sebagai <strong>E-Wallet</strong> (sesuai ketersediaan).</p>
            <div class="p-3 rounded-lg bg-amber-500/10 border border-amber-400/30 text-xs text-amber-100">Untuk keamanan, <strong>tujuan/QR e-wallet tidak ditampilkan di halaman ini</strong>. Minta tujuan & nominal final langsung dari resepsionis melalui kontak resmi dan verifikasi sebelum membayar.</div>
            <div class="p-3 rounded-lg bg-white/5 border border-white/10 text-sm text-white/90">E-wallet (mis. GoPay/OVO/DANA/ShopeePay) sesuai ketersediaan — konfirmasi tujuan & nominal ke resepsionis, lalu simpan/tunjukkan bukti untuk verifikasi & pencatatan.</div>
          </div>
        </div>
        <div class="p-4 rounded-lg bg-white/5 border border-white/10 text-xs text-white/85 space-y-2">
          <div class="font-semibold text-white">Verifikasi Keamanan</div>
          <ul class="list-disc list-inside text-white/80 space-y-1">
            <li>Pastikan data pemesanan & nominal sudah benar.</li>
            <li>Hanya transfer/scan ke tujuan yang <strong>dikonfirmasi resepsionis resmi</strong> (kontak di halaman ini).</li>
            <li>Pembayaran <strong>dianggap sah setelah diverifikasi/dicatat</strong> oleh admin/resepsionis. Simpan bukti.</li>
          </ul>
        </div>
        <div class="p-3 rounded-lg bg-white/5 border border-white/10 text-[11px] text-white/75">Reservasi/pembayaran online via web ini bersifat permintaan: <strong>belum otomatis tercatat</strong> sebagai pesanan final sampai diverifikasi & dicatat resepsionis. Tidak diperlukan konfirmasi WhatsApp melalui halaman ini — silakan hubungi/temui resepsionis di kontak resmi untuk verifikasi & pencatatan.</div>
        <div class="p-3 rounded-lg bg-white/5 border border-white/10 text-sm text-white/90">Kontak resmi: <strong><?= h($telp) ?></strong><?php if($emailHotel): ?> · <a class="underline" href="mailto:<?= h($emailHotel) ?>"><?= h($emailHotel) ?></a><?php endif; ?></div>
      </div>
      <?php endif; ?>

      <div class="glass-panel p-5 text-sm text-white/90">
        <div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold mb-1">Butuh Bantuan? (24 Jam)</div>
        <p>Resepsionis: <strong><?= h($telp) ?></strong><?php if($emailHotel): ?> · <a class="hover:underline" href="mailto:<?= h($emailHotel) ?>"><?= h($emailHotel) ?></a><?php endif; ?></p>
      </div>
    </div>
  </div>
  <?php endif; ?>
</section>

<footer class="w-full max-w-[1120px] mx-auto px-4 pb-12">
  <div class="glass-panel p-8 md:p-10">
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/90 font-light">
      <p class="text-crisp">&copy; <?= date('Y') ?> <?= h($namaHotel) ?>. Hak Cipta Dilindungi.</p>
      <div class="flex items-center gap-4 text-[11px] text-white/75 text-crisp"><a class="hover:text-white hover:underline" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat & Ketentuan</a><span>&bull;</span><a class="hover:text-white hover:underline" href="<?= h(BASE_URL.'/pages/kontak.php') ?>">Kontak</a></div>
    </div>
  </div>
</footer>

<script>
(function(){
})();
function switchTab(tab,btn){
  document.querySelectorAll('.otab').forEach(function(el){ el.classList.remove('active'); });
  var a=document.getElementById('otab-'+tab); if(a) a.classList.add('active');
  document.querySelectorAll('.pay-tab').forEach(function(b){ b.classList.remove('on'); });
  if(btn) btn.classList.add('on');
}
function copyText(t,msg){ if(navigator.clipboard){ navigator.clipboard.writeText(t).then(function(){ alert(msg||'Disalin'); }); } else { prompt('Salin:', t); } }
function copyKode(){ var el=document.getElementById('kodePesanan'); if(!el) return; copyText(el.textContent.trim(), 'Nomor pesanan disalin: '+el.textContent.trim()); }
(function(){
  var def='<?= h($pay) ?>';
  var map={QRIS:'qris',Transfer:'va','E-Wallet':'ewallet',Cash:'qris'};
  var tab=map[def]||'qris';
  var btn=document.querySelector('.pay-tab[data-otab="'+tab+'"]');
  if(btn) switchTab(tab,btn);
})();
(function(){
  var chk=document.getElementById('verifyPayChk'), btn=document.getElementById('waPayBtn'), err=document.getElementById('verifyPayErr');
  if(!chk || !btn) return;
  function sync(){
    var ok=chk.checked;
    btn.classList.toggle('opacity-60', !ok);
    btn.classList.toggle('pointer-events-none', !ok);
    btn.setAttribute('aria-disabled', ok?'false':'true');
    if(err) err.classList.toggle('hidden', ok);
  }
  chk.addEventListener('change', sync);
  btn.addEventListener('click', function(e){ if(!chk.checked){ e.preventDefault(); if(err) err.classList.remove('hidden'); } });
  sync();
})();
(function(){
  var el=document.getElementById('qrisTimer'); if(!el) return;
  var dl=(el.getAttribute('data-deadline')||'').replace(' ','T');
  var end=new Date(dl);
  function pad(n){return (n<10?'0':'')+n;}
  function tick(){
    if(isNaN(end.getTime())) return;
    var diff=end - new Date();
    if(diff<=0){ el.textContent='00:00:00'; el.classList.remove('text-amber-200'); el.classList.add('text-red-300'); var ex=document.getElementById('qrisExpired'); if(ex) ex.classList.remove('hidden'); return; }
    var s=Math.floor(diff/1000);
    var h=Math.floor(s/3600), m=Math.floor((s%3600)/60), sec=s%60;
    el.textContent=pad(h)+':'+pad(m)+':'+pad(sec);
  }
  tick(); setInterval(tick,1000);
})();
</script>
<?php include __DIR__ . '/../includes/lenis.php'; ?>
</body>
</html>
