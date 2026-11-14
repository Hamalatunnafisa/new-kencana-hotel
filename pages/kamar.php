<?php
require_once __DIR__ . '/../config/app.php';

function h($v){ return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rp($n){ return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function cfg($key, $default=''){
  global $pdo; static $c = null;
  if ($c === null) { $c=[]; foreach($pdo->query("SELECT nama_pengaturan,nilai FROM tb_pengaturan") as $r){ $c[$r['nama_pengaturan']]=$r['nilai']; } }
  return array_key_exists($key,$c) && $c[$key]!==null && $c[$key]!=='' ? $c[$key] : $default;
}
function konten($kunci, $default=''){
  global $pdo; static $k=null;
  if($k===null){ $k=[]; try{ foreach($pdo->query("SELECT kunci_konten,isi FROM tb_konten") as $r){ $k[$r['kunci_konten']]=$r['isi']; } }catch(Throwable $e){} }
  return array_key_exists($kunci,$k) && $k[$kunci]!==null && $k[$kunci]!=='' ? $k[$kunci] : $default;
}
function fasIcon($name){
  $n = mb_strtolower(trim((string)$name));
  $c='viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
  if (strpos($n,'wi-fi')!==false || strpos($n,'wifi')!==false) return '<svg '.$c.'><path d="M2.5 8.5a13.5 13.5 0 0 1 19 0"/><path d="M5.5 11.5a9.5 9.5 0 0 1 13 0"/><path d="M8.8 14.6a5 5 0 0 1 6.4 0"/><circle cx="12" cy="18.2" r="1.3" fill="currentColor" stroke="none"/></svg>';
  if ($n==='ac' || strpos($n,' ac')!==false || strpos($n,'ac ')!==false || strpos($n,'pendingin')!==false || strpos($n,'air cond')!==false) return '<svg '.$c.'><rect x="2.5" y="4" width="19" height="8.5" rx="2.2"/><path d="M7 8h.01M11 8h6"/><path d="M7 16c.7-1.2 1.3-1.2 2 0s1.3 1.2 2 0 1.3-1.2 2 0 1.3 1.2 2 0 1.3-1.2 2 0"/></svg>';
  if (strpos($n,'smart tv')!==false) return '<svg '.$c.'><rect x="2.5" y="4.5" width="19" height="12" rx="2.2"/><path d="M8 20h8"/><path d="M10 16.5 9 20M14 16.5l1 3.5"/><path d="M7.5 9.5h3M7.5 12h5"/></svg>';
  if (strpos($n,'tv')!==false || strpos($n,'televisi')!==false) return '<svg '.$c.'><rect x="2.5" y="5" width="19" height="11.5" rx="2.2"/><path d="M8 20h8"/><path d="M10 16.5 9 20M14 16.5l1 3.5"/></svg>';
  if (strpos($n,'water')!==false || strpos($n,'heater')!==false || strpos($n,'air panas')!==false) return '<svg '.$c.'><path d="M12 3.2S6.5 9 6.5 13.8a5.5 5.5 0 1 0 11 0c0-4.8-5.5-10.6-5.5-10.6z"/><path d="M9.2 14.8c.6.9 1.6 1.4 2.8 1.4s2.2-.5 2.8-1.4"/></svg>';
  if (strpos($n,'kamar mandi')!==false || strpos($n,'closet')!==false || strpos($n,'toilet')!==false || strpos($n,'bath')!==false) return '<svg '.$c.'><path d="M4 11h16v3.5A4.5 4.5 0 0 1 15.5 19h-7A4.5 4.5 0 0 1 4 14.5V11z"/><path d="M6.5 11V7.5A2.5 2.5 0 0 1 9 5h1.5"/><path d="M6 19v2M18 19v2"/><path d="M15 5.5h2v2"/></svg>';
  if (strpos($n,'kulkas')!==false || strpos($n,'mini bar')!==false || strpos($n,'minibar')!==false) return '<svg '.$c.'><rect x="6" y="2.5" width="12" height="19" rx="2.2"/><path d="M6 9.5h12"/><path d="M9.2 6v1.8M9.2 13v3.2"/></svg>';
  if (strpos($n,'extra bed')!==false || strpos($n,'kasur tambahan')!==false) return '<svg '.$c.'><path d="M3 17.5V9a2 2 0 0 1 2-2h4.5a3.5 3.5 0 0 1 3.5 3.5v7"/><path d="M3 13.5h18v4H3z"/><path d="M3 17.5v2M21 17.5v2"/><path d="M5.5 10.5h3"/></svg>';
  if (strpos($n,'bigger')!==false || strpos($n,'luas')!==false || strpos($n,'lebih lega')!==false) return '<svg '.$c.'><path d="M4 7.5h16v9H4z"/><path d="M8 4.5v3M16 4.5v3M8 16.5v3M16 16.5v3"/><path d="M9 12h6"/></svg>';
  if (strpos($n,'new')!==false || strpos($n,'baru')!==false) return '<svg '.$c.'><path d="M12 3.2l2.4 4.9 5.4.8-3.9 3.8.9 5.4-4.8-2.5-4.8 2.5.9-5.4-3.9-3.8 5.4-.8z"/></svg>';
  if (strpos($n,'sarapan')!==false || strpos($n,'breakfast')!==false) return '<svg '.$c.'><path d="M4 10h10v4.5A4.5 4.5 0 0 1 9.5 19h-1A4.5 4.5 0 0 1 4 14.5V10z"/><path d="M14 11h1.8a2.8 2.8 0 0 1 0 5.6H14"/><path d="M6 4v3M9 4v3M12 4v3"/></svg>';
  return '<svg '.$c.'><circle cx="12" cy="12" r="8.5"/><path d="M8.5 12.3l2.3 2.3 4.9-5.1"/></svg>';
}

$idKat = isset($_GET['kategori']) ? trim((string)$_GET['kategori']) : (isset($_GET['id'])?trim((string)$_GET['id']):'DLX');
if ($idKat === '') $idKat = 'DLX';
$st = $pdo->prepare("SELECT k.*,
  (SELECT MIN(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_min,
  (SELECT MAX(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_max,
  (SELECT MAX(t.kapasitas) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS kap_max,
  (SELECT COUNT(*) FROM tb_kamar km JOIN tb_tipe_kamar t ON t.id_tipe=km.id_tipe WHERE t.id_kategori=k.id_kategori AND km.status_kamar='Available') AS kamar_tersedia,
  (SELECT COUNT(*) FROM tb_kamar km JOIN tb_tipe_kamar t ON t.id_tipe=km.id_tipe WHERE t.id_kategori=k.id_kategori) AS kamar_total
  FROM tb_kategori_kamar k WHERE k.id_kategori=? LIMIT 1");
$st->execute([$idKat]);
$kat = $st->fetch();
if(!$kat){
  $st = $pdo->query("SELECT k.*, (SELECT MIN(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_min,(SELECT MAX(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_max,(SELECT MAX(t.kapasitas) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS kap_max,(SELECT COUNT(*) FROM tb_kamar km JOIN tb_tipe_kamar t ON t.id_tipe=km.id_tipe WHERE t.id_kategori=k.id_kategori AND km.status_kamar='Available') AS kamar_tersedia,(SELECT COUNT(*) FROM tb_kamar km JOIN tb_tipe_kamar t ON t.id_tipe=km.id_tipe WHERE t.id_kategori=k.id_kategori) AS kamar_total FROM tb_kategori_kamar k WHERE k.id_kategori <> 'STD' AND k.nama_kategori NOT LIKE '%Standard%' ORDER BY harga_min ASC LIMIT 1");
  $kat = $st->fetch();
}
if(!$kat){ http_response_code(404); die('Kamar tidak ditemukan.'); }
$idKat = $kat['id_kategori'];

$cats = $pdo->query("SELECT k.*, (SELECT MIN(t.harga) FROM tb_tipe_kamar t WHERE t.id_kategori=k.id_kategori) AS harga_min FROM tb_kategori_kamar k WHERE k.id_kategori <> 'STD' AND k.nama_kategori NOT LIKE '%Standard%' ORDER BY harga_min ASC, k.nama_kategori ASC")->fetchAll();

$tipes=[]; $fasByTipe=[]; $tipeStats=[];
try {
  $st = $pdo->prepare("SELECT t.*,
    (SELECT COUNT(*) FROM tb_kamar km WHERE km.id_tipe=t.id_tipe) AS kamar_total,
    (SELECT COUNT(*) FROM tb_kamar km WHERE km.id_tipe=t.id_tipe AND km.status_kamar='Available') AS kamar_tersedia
    FROM tb_tipe_kamar t WHERE t.id_kategori=? ORDER BY t.harga ASC, t.jenis_tempat_tidur ASC");
  $st->execute([$idKat]); $tipes = $st->fetchAll();
  $st = $pdo->query("SELECT tf.id_tipe, fk.nama_fasilitas FROM tb_tipe_fasilitas tf JOIN tb_fasilitas_kamar fk ON fk.id_fasilitas_kamar=tf.id_fasilitas_kamar ORDER BY fk.nama_fasilitas");
  foreach($st as $r){ $fasByTipe[$r['id_tipe']][]=$r['nama_fasilitas']; }
  foreach($tipes as $t){
    $floors=[];
    try{
      $q=$pdo->prepare("SELECT COALESCE(lantai,0) AS lantai, COUNT(*) AS total, SUM(CASE WHEN status_kamar='Available' THEN 1 ELSE 0 END) AS tersedia FROM tb_kamar WHERE id_tipe=? GROUP BY COALESCE(lantai,0) ORDER BY lantai ASC");
      $q->execute([$t['id_tipe']]); $floors=$q->fetchAll();
    }catch(Throwable $e){}
    $tipeStats[$t['id_tipe']] = ['total'=>(int)$t['kamar_total'],'tersedia'=>(int)$t['kamar_tersedia'],'floors'=>$floors];
  }
} catch(Throwable $e){}

$galeri=[]; $brosurItems=[];
try{
  // ambil galeri; dukung skema baru (jenis,id_kategori) dan lama
  $allGal = $pdo->query("SELECT * FROM tb_galeri ORDER BY urutan ASC, id_foto ASC")->fetchAll();
  foreach($allGal as $g){
    $jenis = strtolower((string)($g['jenis'] ?? ''));
    $idk = $g['id_kategori'] ?? null;
    $isBrosur = ($jenis === 'brosur');
    $forKat = ($idk === null || $idk === '' || $idk === $idKat);
    $f = $g['nama_berkas'] ?? '';
    if ($f === '') continue;
    $url = preg_match('~^https?://~',$f) ? $f : BASE_URL.'/'.ltrim($f,'/');
    $item = ['url'=>$url,'nama'=>$f,'id_kategori'=>$idk,'jenis'=>$jenis];
    if ($isBrosur && $forKat) $brosurItems[] = $item;
    elseif (!$isBrosur && $forKat) $galeri[] = $g;
  }
} catch(Throwable $e){}

$peraturanUmum=[];
try{
  $st = $pdo->query("SELECT judul, isi FROM tb_pengumuman WHERE tampil=1 ORDER BY tgl_buat DESC, id_pengumuman DESC");
  $peraturanUmum = $st->fetchAll();
} catch(Throwable $e){}

$namaHotel = konten('nama_hotel', defined('APP_NAME')?APP_NAME:'New Kencana Hotel');
$alamat = konten('alamat', 'Jl. Pujowiyoto No.1, Purbalingga Wetan, Purbalingga, Jawa Tengah');
$telp = konten('telepon', '0815 6818 577');
$wa = konten('whatsapp', $telp);
$email = konten('email', 'info@newkencanahotel.com');
$jamIn = cfg('jam_checkin','14:00');
$jamOut = cfg('jam_checkout','12:00');
$hargaExtra = (int)cfg('harga_extra_bed', 100000);
$dpPersen = cfg('dp_persen','50');
$batasBayar = cfg('batas_bayar_jam','24');
$dendaMerokok = (int)cfg('denda_merokok', 200000);
$dendaKerusakan = cfg('denda_kerusakan', 'Sesuai besaran kerugian.');
$refH7 = cfg('refund_h7_persen','');
$refH3 = cfg('refund_h3_persen','');
$refH1 = cfg('refund_h1_persen','');
$resBatas = cfg('reschedule_batas_jam','');
$resTanpa = cfg('reschedule_tanpa_konfirmasi','');
$kontenPeraturan = konten('peraturan_menginap', '');
$kontenBrosur = konten('brosur', '');
$today = date('Y-m-d');
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$inVal = (isset($_GET['checkin']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['checkin'])) ? $_GET['checkin'] : $today;
$outVal = (isset($_GET['checkout']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['checkout'])) ? $_GET['checkout'] : $tomorrow;
$dewasaVal = isset($_GET['dewasa']) ? max(1, (int)$_GET['dewasa']) : 2;
$home = BASE_URL.'/index.php';

$waNum = preg_replace('/[^0-9]/','',$wa); if(strpos($waNum,'0')===0) $waNum = '62'.substr($waNum,1);
$igUrl = 'https://www.instagram.com/newkencanahotel.pbg/';
$tiktokUrl = 'https://www.tiktok.com/@hotelkencana.pbg';
$waText = rawurlencode("Halo $namaHotel, saya ingin menanyakan ketersediaan dan melakukan pemesanan kamar {$kat['nama_kategori']}. Mohon info kamar yang tersedia, harga, dan cara reservasinya. Terima kasih.");
$waLink = "https://wa.me/{$waNum}?text={$waText}";

$hargaMin = (int)($kat['harga_min'] ?? 0);
$kapMax = (int)($kat['kap_max'] ?? 0);
$avail = (int)($kat['kamar_tersedia'] ?? 0);
$total = (int)($kat['kamar_total'] ?? 0);
$online = (int)($kat['bisa_dipesan_online'] ?? 0) === 1;
$desc = $kat['deskripsi'] ?: ('Kenyamanan menginap di '.$kat['nama_kategori'].' '.$namaHotel.'.');

$selTipeId = isset($_GET['tipe']) ? trim((string)$_GET['tipe']) : '';
if ($selTipeId !== '' && !isset($tipeStats[$selTipeId])) $selTipeId = '';
if ($selTipeId === '' && $tipes) $selTipeId = $tipes[0]['id_tipe'];
$selTipe = null;
foreach($tipes as $t){ if($t['id_tipe']===$selTipeId){ $selTipe=$t; break; } }
if($selTipe){ $hargaMin = (int)$selTipe['harga']; $kapMax = (int)$selTipe['kapasitas']; }

$beds=[]; $fset=[]; $sizes=[];
foreach($tipes as $t){
  $beds[$t['jenis_tempat_tidur']]=true; $sizes[]=(float)$t['ukuran'];
  foreach(($fasByTipe[$t['id_tipe']]??[]) as $f){ $fset[$f]=true; }
}
$bedTxt = implode(' / ', array_keys($beds));
$sizeTxt = $sizes ? (min($sizes)==max($sizes) ? (rtrim(rtrim(number_format(min($sizes),1,'.',''),'0'),'.').' m²') : (rtrim(rtrim(number_format(min($sizes),1,'.',''),'0'),'.').'–'.rtrim(rtrim(number_format(max($sizes),1,'.',''),'0'),'.').' m²')) : '';
$fasilitas = array_values(array_keys($fset));

$imgs=[];
$localMap = ['DLX'=>'assets/img/kamar/deluxe.jpeg','SMT'=>'assets/img/kamar/smart.jpeg','SUP'=>'assets/img/kamar/superior.jpeg'];
if (!empty($localMap[$kat['id_kategori']])) $imgs[] = BASE_URL.'/'.$localMap[$kat['id_kategori']];
if (!empty($kat['foto'])) { $imgs[] = preg_match('~^https?://~',$kat['foto']) ? $kat['foto'] : BASE_URL.'/'.ltrim($kat['foto'],'/'); }
foreach($galeri as $g){ $f=$g['nama_berkas']??''; if($f==='') continue; $imgs[] = preg_match('~^https?://~',$f)?$f:BASE_URL.'/'.ltrim($f,'/'); }
// tampilkan semua foto (termasuk jika ada yang sama/berulang dari sumber berbeda)
$imgs = array_values($imgs);
$mainImg = $imgs[0] ?? '';

$rules = [];
$rules[] = ['t'=>'Waktu Check-in & Check-out', 'd'=>"Check-in mulai <strong class=\"text-white\">".h($jamIn)." WIB</strong>, check-out maksimal <strong class=\"text-white\">".h($jamOut)." WIB</strong>."];
$rules[] = ['t'=>'Identitas Tamu', 'd'=>'Wajib menunjukkan identitas resmi asli (KTP/SIM/Paspor) saat check-in.'];
$rules[] = ['t'=>'Pembayaran', 'd'=>"DP <strong class=\"text-white\">".h($dpPersen)."%</strong>, batas pembayaran <strong class=\"text-white\">".h($batasBayar)." jam</strong>."];
$rules[] = ['t'=>'Larangan Merokok', 'd'=>"Dilarang merokok di dalam kamar. Denda <strong class=\"text-white\">".h(rp($dendaMerokok))."</strong> per kejadian (biaya pembersihan/penggantian linen sesuai ketentuan)."];
$rules[] = ['t'=>'Kerusakan & Barang', 'd'=>h($dendaKerusakan)];
if ($refH7!=='' || $refH3!=='' || $refH1!=='') {
  $rules[] = ['t'=>'Kebijakan Refund', 'd'=>"H-7: <strong class=\"text-white\">".h($refH7!==''?$refH7:'-')."%</strong> • H-3: <strong class=\"text-white\">".h($refH3!==''?$refH3:'-')."%</strong> • H-1/Hari H: <strong class=\"text-white\">".h($refH1!==''?$refH1:'-')."%</strong>."];
}
if ($resBatas!=='' || $resTanpa!=='') {
  $rules[] = ['t'=>'Reschedule', 'd'=>"Batas konfirmasi reschedule <strong class=\"text-white\">".h($resBatas!==''?$resBatas:'-')." jam</strong>".($resTanpa!=='' ? ". Tanpa konfirmasi: <strong class=\"text-white\">".h($resTanpa)."</strong>." : '.')];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta content="width=device-width, initial-scale=1.0" name="viewport">
<title><?= h($kat['nama_kategori']) ?> - <?= h($namaHotel) ?></title>
<meta name="description" content="<?= h(mb_strimwidth(strip_tags($desc),0,160,'…','UTF-8')) ?>">
<link href="https://fonts.googleapis.com" rel="preconnect">
<link crossorigin href="https://fonts.gstatic.com" rel="preconnect">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
  tailwind.config = { theme:{ extend:{ fontFamily:{sans:['Inter','sans-serif']}, colors:{brandNavy:'#0b1b45',brandDark:'#050d26',brandAccent:'#7fa6ff'}, borderRadius:{'custom':'2px'} } } }
</script>
<style>
:root{--glass-bg:rgba(9,18,43,.15);--glass-border:rgba(255,255,255,.30);--glass-shadow:0 10px 40px rgba(0,0,0,.28);--glass-inset:inset 0 1px 0 rgba(255,255,255,.20);}
html{scroll-behavior:smooth;-webkit-text-size-adjust:100%}
body{font-family:"Inter",sans-serif;background-color:#050d26;color:#fff;overflow-x:hidden;margin:0;padding:0;-webkit-font-smoothing:antialiased;transition:background-color .25s ease,color .25s ease}
body.light{background-color:#eef3ff;color:#0b1b45}
.hotel-backdrop{position:fixed;inset:0;z-index:-10;background:linear-gradient(160deg,#050d26,#0b1b45 55%,#050d26)}
body.light .hotel-backdrop{background:linear-gradient(160deg,#e8eeff,#d6e2ff 55%,#f5f8ff)}
.glass-panel,.mega-glass-panel{background:rgba(9,18,43,.15)!important;background-color:rgba(255,255,255,.12);backdrop-filter:blur(18px) saturate(140%)!important;-webkit-backdrop-filter:blur(18px) saturate(140%)!important;border:1px solid rgba(255,255,255,.30)!important;box-shadow:inset 0 1px 0 rgba(255,255,255,.20),0 10px 40px rgba(0,0,0,.28)!important;border-radius:2px!important}
body.light .glass-panel,body.light .mega-glass-panel{background:rgba(255,255,255,.55)!important;background-color:rgba(255,255,255,.55);border:1px solid rgba(255,255,255,.85)!important;box-shadow:0 10px 30px rgba(29,58,133,.12),inset 0 1px 0 rgba(255,255,255,.9)!important;color:#0b1b45}
.btn-solid-white{background:rgba(255,255,255,.96);color:#0b1b45;font-weight:600;border-radius:2px;transition:all .2s ease}
body.light .btn-solid-white{background:#0b1b45;color:#fff}
.btn-solid-white:hover{background:#fff;box-shadow:0 0 20px rgba(255,255,255,.45);transform:translateY(-1px)}
body.light .btn-solid-white:hover{background:#1d3a85;color:#fff}
.btn-glass{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.30);color:#fff;border-radius:2px;backdrop-filter:blur(18px) saturate(140%);-webkit-backdrop-filter:blur(18px) saturate(140%);box-shadow:inset 0 1px 0 rgba(255,255,255,.20);transition:all .2s ease}
body.light .btn-glass{background:rgba(11,27,69,.08);border-color:rgba(11,27,69,.18);color:#0b1b45}
.btn-glass:hover{background:rgba(255,255,255,.24);border-color:rgba(255,255,255,.55);transform:translateY(-1px)}
.glass-input{background:rgba(5,13,38,.40)!important;border:1px solid rgba(255,255,255,.30)!important;border-radius:2px!important;color:#fff!important;outline:none;backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);box-shadow:inset 0 1px 2px rgba(0,0,0,.25)}
body.light .glass-input{background:rgba(255,255,255,.8)!important;border-color:rgba(11,27,69,.18)!important;color:#0b1b45!important}
.glass-input:focus{border-color:#7fa6ff!important;background:rgba(8,18,50,.65)!important}
body.light .glass-input:focus{background:#fff!important;border-color:#1d3a85!important}
.glass-input option{background:#0b1b45;color:#fff}
body.light .glass-input option{background:#fff;color:#0b1b45}
.text-crisp{text-shadow:0 1px 3px rgba(0,0,0,.60)}
body.light .text-crisp{text-shadow:none}
body.light .text-white,body.light .text-white\/90,body.light .text-white\/80,body.light .text-white\/70{color:#0b1b45!important}
body.light .text-[#7fa6ff]{color:#1d3a85!important}
body.light .border-white\/30,body.light .border-white\/20,body.light .border-white\/15,body.light .border-white\/10{border-color:rgba(11,27,69,.15)!important}
.site-header-wrap{position:sticky;top:0;z-index:60;padding-top:12px}
.photo-empty{background:linear-gradient(135deg,rgba(127,166,255,.18),rgba(11,27,69,.25));display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);font-size:12px;letter-spacing:.04em}
body.light .photo-empty{background:linear-gradient(135deg,rgba(29,58,133,.10),rgba(29,58,133,.04));color:rgba(11,27,69,.55)}
*{scrollbar-width:thin;scrollbar-color:rgba(127,166,255,.25) transparent}
*::-webkit-scrollbar{width:3px;height:3px}
*::-webkit-scrollbar-track{background:transparent}
*::-webkit-scrollbar-thumb{background:rgba(127,166,255,.25);border-radius:99px}
body.light *::-webkit-scrollbar-thumb{background:rgba(11,27,69,.22)}
.social-link{width:36px;height:36px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.2);color:#fff;transition:.2s}
.social-link:hover{background:rgba(255,255,255,.22);transform:translateY(-1px)}
body.light .social-link{background:rgba(11,27,69,.08);border-color:rgba(11,27,69,.15);color:#0b1b45}
.step{display:none}.step.active{display:flex}
.thumb-grid{scrollbar-width:thin}
.fac-icon{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,rgba(127,166,255,.22),rgba(127,166,255,.08));border:1px solid rgba(127,166,255,.35);color:#cfe0ff;flex:0 0 44px;box-shadow:inset 0 1px 0 rgba(255,255,255,.12),0 4px 14px rgba(5,13,38,.18)}
body.light .fac-icon{background:linear-gradient(135deg,rgba(29,58,133,.14),rgba(29,58,133,.05));border-color:rgba(29,58,133,.22);color:#1d3a85;box-shadow:inset 0 1px 0 rgba(255,255,255,.7)}
.fac-icon svg{width:22px;height:22px}
.fac-card{display:flex;align-items:center;gap:14px;padding:14px 16px;border-radius:8px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.12);transition:all .2s ease}
.fac-card:hover{background:rgba(255,255,255,.08);border-color:rgba(127,166,255,.35);transform:translateY(-1px)}
body.light .fac-card{background:rgba(255,255,255,.55);border-color:rgba(11,27,69,.10)}
body.light .fac-card:hover{background:rgba(255,255,255,.8);border-color:rgba(29,58,133,.22)}
.fac-name{font-size:14px;font-weight:600;color:#fff;line-height:1.3}
body.light .fac-name{color:#0b1b45}
.fac-sub{font-size:11px;color:rgba(255,255,255,.65);margin-top:2px}
body.light .fac-sub{color:rgba(11,27,69,.6)}
.rule-card{padding:14px 16px;border-radius:2px;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.10)}
body.light .rule-card{background:rgba(11,27,69,.04);border-color:rgba(11,27,69,.10)}
.brosur-card{border-radius:2px;overflow:hidden;border:1px solid rgba(255,255,255,.20);background:rgba(255,255,255,.05)}
body.light .brosur-card{border-color:rgba(11,27,69,.12);background:rgba(11,27,69,.03)}
@media (prefers-reduced-motion: reduce){html{scroll-behavior:auto}}
</style>
</head>
<body class="min-h-screen text-white antialiased selection:bg-[#7fa6ff] selection:text-[#0b1b45]">
<script>try{var t=localStorage.getItem('nk_site_theme')||'dark'; if(t==='light') document.body.classList.add('light');}catch(e){}</script>
<div aria-hidden="true" class="hotel-backdrop"></div>

<div class="site-header-wrap w-full max-w-[1120px] mx-auto px-4 pb-2 z-50">
  <header class="glass-panel w-full px-4 md:px-6 py-3 flex items-center justify-between relative" data-purpose="site-header">
    <button aria-controls="open-mega-menu" aria-expanded="false" class="flex items-center gap-2.5 text-white hover:text-white transition-colors duration-150 py-1 px-1.5 rounded-[2px] focus:outline-none z-10" id="menu-toggle-btn" type="button">
      <svg class="w-5 h-5 text-white filter drop-shadow transition-transform duration-200" fill="none" id="menu-icon" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" stroke-linejoin="round"></path></svg>
      <span class="text-sm font-medium tracking-wide text-crisp" id="menu-btn-text">Menu</span>
    </button>
    <div class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 flex flex-col items-center select-none pointer-events-none" data-purpose="brand-logo">
      <span class="text-base md:text-[1.15rem] font-bold tracking-[3px] text-white text-crisp leading-none">NEW KENCANA</span>
      <span class="text-[10px] md:text-[11px] font-semibold tracking-[7px] text-[#7fa6ff] mt-0.5 filter drop-shadow">HOTEL</span>
    </div>
    <div class="flex items-center gap-2 z-10" data-purpose="header-cta">
      <button id="themeToggleSite" type="button" class="btn-glass w-9 h-9 md:w-10 md:h-10 flex items-center justify-center" title="Mode siang/malam" aria-label="Ganti tema">
        <svg id="themeIconSite" class="w-4 h-4 md:w-5 md:h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/></svg>
      </button>
      <a class="btn-solid-white px-5 md:px-6 py-2 text-sm tracking-wide shadow-md flex items-center justify-center font-semibold" href="#booking">Pesan</a>
    </div>
  </header>

  <div class="hidden mega-glass-panel mt-3 p-6 md:p-8 transition-all duration-300 opacity-0 transform -translate-y-2" data-purpose="mega-menu-panel" id="open-mega-menu">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 items-start">
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Menu Navigasi</h3>
        <ul class="space-y-2.5 text-sm text-white/90 font-normal">
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h($home) ?>#hero-section">Beranda</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/tentang.php') ?>">Tentang</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp font-semibold text-[#7fa6ff] menu-link" href="<?= h($home) ?>#room-section">Kamar Hotel</a></li>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a></li>
        </ul>
      </div>
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Tipe Kamar</h3>
        <ul class="space-y-2.5 text-sm text-white/90 font-normal">
          <?php foreach($cats as $c): if(!$c['bisa_dipesan_online']) continue; ?>
          <li><a class="hover:text-white hover:underline transition-colors text-crisp menu-link <?= $c['id_kategori']===$idKat?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h(BASE_URL.'/pages/kamar.php?kategori='.urlencode($c['id_kategori'])) ?>"><?= h($c['nama_kategori']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div class="space-y-4">
        <h3 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Kontak &amp; Alamat</h3>
        <div class="space-y-2 text-sm text-white/90 leading-relaxed font-normal">
          <p class="text-crisp"><?= h($alamat) ?></p>
          <p class="text-white/90 text-sm text-crisp">WhatsApp: <?= h($wa) ?></p>
          <p class="text-white/90 text-sm text-crisp">Telepon: <?= h($telp) ?></p>
          <?php if($email): ?><p class="text-white/90 text-sm text-crisp"><a class="hover:underline" href="mailto:<?= h($email) ?>"><?= h($email) ?></a></p><?php endif; ?>
        </div>
      </div>
      <div class="relative overflow-hidden rounded-[2px] border border-white/30 shadow-md h-[180px] lg:h-[190px] w-full photo-empty" data-purpose="menu-visual-preview"><span>Foto dari admin</span></div>
    </div>
  </div>
</div>

<div class="w-full max-w-[1120px] mx-auto px-4 pt-3 pb-1">
  <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] uppercase tracking-[2px] text-white/70">
    <div class="flex items-center gap-2"><a href="<?= h($home) ?>#room-section" class="hover:text-[#7fa6ff]">Kamar Hotel</a><span class="text-[#7fa6ff]">›</span><span class="text-white font-semibold"><?= h($kat['nama_kategori']) ?></span></div>
    <div class="text-white/80"><?= $avail>0 ? ('Tersedia '.$avail.' kamar'.($total?' dari '.$total.' unit':'')) : 'Info ketersediaan hubungi resepsionis' ?></div>
  </div>
</div>

<section class="w-full max-w-[1120px] mx-auto px-4 pt-4 pb-10">
  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-7 flex flex-col gap-5">
      <div class="glass-panel overflow-hidden">
        <div class="relative h-[300px] md:h-[420px] w-full overflow-hidden">
          <?php if($mainImg): ?><img id="mainImg" src="<?= h($mainImg) ?>" alt="<?= h($kat['nama_kategori']) ?>" class="w-full h-full object-cover">
          <?php else: ?><div id="mainImg" class="w-full h-full photo-empty text-sm">Foto kamar (dari admin)</div><?php endif; ?>
          <div class="absolute top-3 left-3 flex flex-wrap gap-2">
            <span class="bg-[#050d26]/70 border border-white/30 backdrop-blur-md px-3 py-1 text-[11px] text-white tracking-wider font-medium rounded-[2px] text-crisp"><?= h($kat['nama_kategori']) ?></span>
            <?php if($avail>0): ?><span class="bg-white/15 border border-white/30 backdrop-blur-md px-3 py-1 text-[11px] text-white tracking-wider font-medium rounded-[2px] text-crisp">Sisa <?= $avail ?> kamar</span><?php endif; ?>
          </div>
          <div class="absolute bottom-0 left-0 right-0 p-4 md:p-5 bg-gradient-to-t from-[#050d26]/85 via-[#050d26]/35 to-transparent flex items-end justify-between gap-3">
            <div>
              <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold"><?= h($bedTxt ?: 'Tipe Kamar') ?><?= $sizeTxt ? ' • '.h($sizeTxt) : '' ?><?= $kapMax? ' • maks '.(int)$kapMax.' tamu':'' ?></div>
              <h1 class="text-2xl md:text-3xl font-semibold text-white text-crisp mt-1"><?= h($kat['nama_kategori']) ?></h1>
            </div>
            <div class="text-right shrink-0">
              <div class="text-[11px] text-white/80 uppercase tracking-[2px]">Mulai dari</div>
              <div class="text-xl md:text-2xl font-bold text-white text-crisp"><?= h($hargaMin?rp($hargaMin):'-') ?></div>
              <div class="text-[11px] text-white/80">/ malam</div>
            </div>
          </div>
        </div>
        <?php if(count($imgs)>1): ?>
        <div class="p-3 grid grid-cols-4 gap-2 thumb-grid">
          <?php foreach(array_slice($imgs,0,4) as $i=>$src): ?>
            <button type="button" class="relative h-16 md:h-20 overflow-hidden rounded-[2px] border border-white/20 hover:border-[#7fa6ff]/60 transition" onclick="setMainImg('<?= h($src) ?>')"><img src="<?= h($src) ?>" alt="Foto <?= $i+1 ?>" class="w-full h-full object-cover"></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="glass-panel p-6 md:p-8 flex flex-col gap-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/15 pb-4">
          <div>
            <span class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Spesifikasi & Fasilitas</span>
            <h2 class="text-xl md:text-2xl font-normal text-white text-crisp mt-1">Detail <?= h($kat['nama_kategori']) ?></h2>
          </div>
          <div class="text-sm text-white/90 text-crisp"><?= $sizeTxt?('<strong>'.h($sizeTxt).'</strong>') : '' ?><?= $total?(' • Total '.$total.' unit') : '' ?></div>
        </div>
        <p class="text-sm md:text-[15px] text-white/90 leading-[1.8] text-crisp"><?= nl2br(h($desc)) ?></p>

        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
          <?php $bedShow = $selTipe ? $selTipe['jenis_tempat_tidur'] : $bedTxt; $sizeShow = $selTipe ? rtrim(rtrim(number_format((float)$selTipe['ukuran'],1,'.',''),'0'),'.').' m²' : $sizeTxt; $kapShow = $selTipe ? (int)$selTipe['kapasitas'] : (int)$kapMax; ?>
          <?php if($bedShow): ?><div class="p-3 rounded-[2px] bg-white/5 border border-white/10"><div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Tempat Tidur</div><div class="text-sm text-white mt-1"><?= h($bedShow) ?></div></div><?php endif; ?>
          <?php if($kapShow): ?><div class="p-3 rounded-[2px] bg-white/5 border border-white/10"><div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Kapasitas</div><div class="text-sm text-white mt-1">Maks. <?= $kapShow ?> tamu</div></div><?php endif; ?>
          <?php if($sizeShow): ?><div class="p-3 rounded-[2px] bg-white/5 border border-white/10"><div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Ukuran</div><div class="text-sm text-white mt-1"><?= h($sizeShow) ?></div></div><?php endif; ?>
          <div class="p-3 rounded-[2px] bg-white/5 border border-white/10"><div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Check-in/out</div><div class="text-sm text-white mt-1"><?= h($jamIn) ?> / <?= h($jamOut) ?> WIB</div></div>
          <?php if($selTipe): $sts=$tipeStats[$selTipe['id_tipe']]??null; if($sts): ?><div class="p-3 rounded-[2px] bg-white/5 border border-white/10"><div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Ketersediaan</div><div class="text-sm text-white mt-1"><?= (int)$sts['tersedia'] ?> dari <?= (int)$sts['total'] ?> unit</div></div><?php endif; endif; ?>
        </div>

        <?php if(count($tipes)>1): ?>
        <div>
          <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold mb-3">Pilihan Tipe Kamar</div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <?php foreach($tipes as $t): $ts=$tipeStats[$t['id_tipe']]??['total'=>0,'tersedia'=>0,'floors'=>[]]; $active=$t['id_tipe']===$selTipeId; $turl=BASE_URL.'/pages/kamar.php?kategori='.urlencode($idKat).'&tipe='.urlencode($t['id_tipe']); ?>
            <a href="<?= h($turl) ?>#detail-tipe" class="rule-card block transition <?= $active?'border-[#7fa6ff]/60 bg-white/10':'hover:bg-white/8' ?>" id="<?= $active?'detail-tipe':'' ?>">
              <div class="flex items-start justify-between gap-2 mb-1.5">
                <div class="flex items-center gap-2"><div class="fac-icon" style="width:34px;height:34px;border-radius:9px;flex:0 0 34px"><?= fasIcon($t['jenis_tempat_tidur']) ?></div><div class="text-sm font-semibold text-white"><?= h($t['jenis_tempat_tidur']) ?></div></div>
                <?php if($active): ?><span class="text-[10px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Dipilih</span><?php endif; ?>
              </div>
              <div class="text-[#7fa6ff] font-semibold text-sm"><?= h(rp($t['harga'])) ?> <span class="text-white/70 text-xs font-normal">/ malam</span></div>
              <div class="text-xs text-white/80 mt-1"><?= h(rtrim(rtrim(number_format((float)$t['ukuran'],1,'.',''),'0'),'.')) ?> m² • Maks. <?= (int)$t['kapasitas'] ?> tamu</div>
              <div class="text-xs text-white/80 mt-1">Tersedia <strong class="text-white"><?= (int)$ts['tersedia'] ?></strong> dari <?= (int)$ts['total'] ?> unit</div>
              <?php if(!empty($ts['floors'])): ?><div class="mt-2 pt-2 border-t border-white/10 flex flex-col gap-1"><?php foreach($ts['floors'] as $fl): ?><div class="text-[11px] text-white/75 flex items-center justify-between"><span>Lantai <?= (int)$fl['lantai'] ?></span><span><?= (int)$fl['total'] ?> unit (<?= (int)$fl['tersedia'] ?> tersedia)</span></div><?php endforeach; ?></div><?php endif; ?>
            </a>
            <?php endforeach; ?>
          </div>
          <p class="text-xs text-white/70 mt-2">Kategori <?= h($kat['nama_kategori']) ?> memiliki <?= count($tipes) ?> pilihan tipe (mis. single &amp; twin). Pilih tipe untuk melihat tarif dan ketersediaan per tipe.</p>
        </div>
        <?php endif; ?>

        <div>
          <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold mb-3">Fasilitas Kamar</div>
          <?php if($fasilitas): ?>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <?php foreach($fasilitas as $f): ?>
              <div class="fac-card">
                <div class="fac-icon"><?= fasIcon($f) ?></div>
                <div>
                  <div class="fac-name text-crisp"><?= h($f) ?></div>
                  <div class="fac-sub">Tersedia di kamar</div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="p-4 rounded-[2px] bg-white/5 border border-white/10 text-sm text-white/80">Informasi fasilitas mengikuti data kamar di sistem.</div>
          <?php endif; ?>
        </div>

        <?php if($hargaExtra>0): ?>
        <div class="fac-card flex items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <div class="fac-icon"><?= fasIcon('Extra Bed') ?></div>
            <div><div class="fac-name">Opsi Extra Bed</div><div class="fac-sub">Kasur tambahan (sesuai ketersediaan), per malam</div></div>
          </div>
          <div class="text-[#7fa6ff] font-semibold text-sm shrink-0">+ <?= h(rp($hargaExtra)) ?></div>
        </div>
        <?php endif; ?>
      </div>

      <div class="glass-panel p-6 md:p-8" id="peraturan-menginap">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
          <div>
            <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Peraturan Menginap</div>
            <h2 class="text-xl md:text-2xl font-normal text-white text-crisp mt-1">Ketentuan & Tata Tertib Tamu</h2>
          </div>
          <a href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>" class="text-xs text-[#7fa6ff] hover:underline font-medium">Lihat selengkapnya</a>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm text-white/90">
          <?php foreach($rules as $r): ?>
            <div class="rule-card">
              <div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold mb-1.5"><?= h($r['t']) ?></div>
              <div class="leading-relaxed"><?= $r['d'] ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <?php if($peraturanUmum): ?>
          <div class="mt-4 grid grid-cols-1 gap-3">
            <?php foreach($peraturanUmum as $p): if(trim((string)$p['isi'])==='') continue; ?>
              <div class="rule-card">
                <?php if(!empty($p['judul'])): ?><div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold mb-1.5"><?= h($p['judul']) ?></div><?php endif; ?>
                <div class="text-sm text-white/90 leading-relaxed"><?= nl2br(h($p['isi'])) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if($kontenPeraturan!==''): ?>
          <div class="mt-4 p-4 rounded-[2px] bg-white/5 border border-white/10 text-sm text-white/90 leading-relaxed"><?= nl2br(h($kontenPeraturan)) ?></div>
        <?php endif; ?>
        <p class="text-xs text-white/70 mt-4">Ketersediaan, tarif final, dan kebijakan detail mengikuti konfirmasi sistem/resepsionis. Lihat <a href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>" class="text-[#7fa6ff] hover:underline">Syarat &amp; Ketentuan</a>.</p>
      </div>

      <div class="glass-panel p-6 md:p-8" id="brosur">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
          <div>
            <div class="text-[11px] uppercase tracking-[3px] text-[#7fa6ff] font-semibold">Brosur</div>
            <h2 class="text-xl md:text-2xl font-normal text-white text-crisp mt-1">Brosur & Informasi <?= h($kat['nama_kategori']) ?></h2>
          </div>
        </div>
        <?php if($kontenBrosur!==''): ?>
          <div class="mb-4 p-4 rounded-[2px] bg-white/5 border border-white/10 text-sm text-white/90 leading-relaxed">
            <?php if(preg_match('~^https?://~',$kontenBrosur)): ?>
              <a class="btn-glass inline-flex items-center gap-2 px-4 py-2.5 text-sm font-medium" href="<?= h($kontenBrosur) ?>" target="_blank" rel="noopener">Buka Brosur</a>
            <?php else: ?>
              <?= nl2br(h($kontenBrosur)) ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <?php if($brosurItems): ?>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <?php foreach($brosurItems as $b): $burl=$b['url']; $isImg=preg_match('~\.(jpg|jpeg|png|webp|gif)(\?.*)?$~i',$burl); ?>
              <div class="brosur-card">
                <?php if($isImg): ?>
                  <a href="<?= h($burl) ?>" target="_blank" rel="noopener" class="block"><img src="<?= h($burl) ?>" alt="Brosur <?= h($kat['nama_kategori']) ?>" class="w-full h-48 object-cover"></a>
                <?php endif; ?>
                <div class="p-4 flex items-center justify-between gap-3">
                  <div class="text-sm text-white/90">Brosur/Informasi kamar</div>
                  <a class="btn-glass px-3 py-1.5 text-xs font-medium" href="<?= h($burl) ?>" target="_blank" rel="noopener">Lihat / Unduh</a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php elseif($kontenBrosur===''): ?>
          <div class="p-5 rounded-[2px] bg-white/5 border border-dashed border-white/20 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
              <div class="text-sm font-medium text-white">Brosur belum tersedia</div>
              <div class="text-xs text-white/70 mt-1">Brosur/informasi kamar akan ditampilkan di sini saat tersedia dari admin. Hubungi kami untuk informasi tarif & paket terbaru.</div>
            </div>
            <a class="btn-solid-white px-4 py-2.5 text-sm font-semibold shrink-0" href="<?= h($waLink) ?>" target="_blank" rel="noopener">Minta Brosur via WhatsApp</a>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="lg:col-span-5 flex flex-col gap-4 lg:sticky lg:top-24" id="booking">
      <div class="glass-panel p-6 md:p-7 flex flex-col gap-4">
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            <div id="b1" class="w-7 h-7 rounded-full bg-[#7fa6ff] text-[#0b1b45] text-xs font-bold flex items-center justify-center">1</div>
            <div class="w-6 h-px bg-white/30"></div>
            <div id="b2" class="w-7 h-7 rounded-full bg-white/15 text-white text-xs font-bold flex items-center justify-center">2</div>
            <div class="w-6 h-px bg-white/30"></div>
            <div id="b3" class="w-7 h-7 rounded-full bg-white/15 text-white text-xs font-bold flex items-center justify-center">3</div>
          </div>
          <span id="stepTitle" class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Jadwal</span>
        </div>

        <div id="step1" class="step active flex-col gap-4">
          <div><h3 class="text-lg font-semibold text-white text-crisp">Pilih Jadwal Menginap</h3><p class="text-xs text-white/80 mt-1">Kamar: <strong><?= h($kat['nama_kategori']) ?></strong><?php if($selTipe): ?> • Tipe: <strong><?= h($selTipe['jenis_tempat_tidur']) ?></strong><?php endif; ?> • Check-in <?= h($jamIn) ?> / Check-out <?= h($jamOut) ?> WIB</p></div>
          <?php if(count($tipes)>1): ?>
          <div class="space-y-1.5">
            <label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="tipeSel">Tipe Tempat Tidur</label>
            <select id="tipeSel" class="glass-input w-full px-3 py-2.5 text-sm" onchange="if(this.value){location.href='<?= h(BASE_URL.'/pages/kamar.php?kategori='.urlencode($idKat)) ?>&tipe='+encodeURIComponent(this.value)+'#booking';}">
              <?php foreach($tipes as $t): $ts=$tipeStats[$t['id_tipe']]??['tersedia'=>0,'total'=>0]; ?>
                <option value="<?= h($t['id_tipe']) ?>" <?= $t['id_tipe']===$selTipeId?'selected':'' ?>><?= h($t['jenis_tempat_tidur']) ?> — <?= h(rp($t['harga'])) ?>/malam (<?= (int)$ts['tersedia'] ?> tersedia)</option>
              <?php endforeach; ?>
            </select>
            <p class="text-[11px] text-white/70">Kategori <?= h($kat['nama_kategori']) ?> tersedia dalam <?= count($tipes) ?> pilihan (mis. single/twin). Pilih sesuai preferensi.</p>
          </div>
          <?php endif; ?>
          <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5"><label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="in">Check-in</label><input id="in" type="date" value="<?= h($inVal) ?>" class="glass-input w-full px-3 py-2.5 text-sm"></div>
            <div class="space-y-1.5"><label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="out">Check-out</label><input id="out" type="date" value="<?= h($outVal) ?>" class="glass-input w-full px-3 py-2.5 text-sm"></div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div class="space-y-1.5"><label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="tamu">Tamu</label><select id="tamu" class="glass-input w-full px-3 py-2.5 text-sm"><option value="1" <?= $dewasaVal==1?'selected':'' ?>>1 orang</option><option value="2" <?= $dewasaVal==2?'selected':'' ?>>2 orang</option><option value="3" <?= $dewasaVal==3?'selected':'' ?>>3 orang</option><option value="4" <?= $dewasaVal>=4?'selected':'' ?>>4 orang</option></select></div>
            <div class="space-y-1.5"><label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="extra">Extra Bed</label><select id="extra" class="glass-input w-full px-3 py-2.5 text-sm"><option value="0">Tidak</option><option value="1">Ya (+<?= h(rp($hargaExtra)) ?>/malam)</option></select></div>
          </div>
          <?php $selAvail = $selTipe ? ($tipeStats[$selTipe['id_tipe']]['tersedia'] ?? $avail) : $avail; ?>
          <div class="p-3 rounded-[2px] bg-white/5 border border-white/10 text-sm text-white/90 flex items-center justify-between"><span><?= $selAvail>0?'Kamar tersedia untuk dipesan':'Hubungi resepsionis untuk ketersediaan' ?></span><span class="text-[#7fa6ff] font-semibold"><?= $selAvail>0?($selAvail.' kamar'):'' ?></span></div>
          <button type="button" class="btn-solid-white w-full py-3 text-sm font-semibold" onclick="goStep(2)">Lanjut ke Data Tamu</button>
        </div>

        <div id="step2" class="step flex-col gap-4">
          <div><h3 class="text-lg font-semibold text-white text-crisp">Data Tamu</h3><p class="text-xs text-white/80 mt-1">Isi data untuk pemesanan (guest booking).</p></div>
          <div class="space-y-1.5"><label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="nama">Nama Lengkap</label><input id="nama" type="text" class="glass-input w-full px-3 py-2.5 text-sm" placeholder="Sesuai identitas"></div>
          <div class="space-y-1.5"><label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="nowa">Nomor WhatsApp</label><input id="nowa" type="tel" class="glass-input w-full px-3 py-2.5 text-sm" placeholder="08xxxxxxxxxx"></div>
          <div class="space-y-1.5"><label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="emailt">Email (opsional)</label><input id="emailt" type="email" class="glass-input w-full px-3 py-2.5 text-sm" placeholder="email@contoh.com"></div>
          <div class="space-y-1.5"><label class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold" for="catatan">Catatan (opsional)</label><textarea id="catatan" rows="2" class="glass-input w-full px-3 py-2.5 text-sm" placeholder="Permintaan khusus"></textarea></div>
          <div class="flex gap-2"><button type="button" class="btn-glass flex-1 py-3 text-sm font-medium" onclick="goStep(1)">Kembali</button><button type="button" class="btn-solid-white flex-[2] py-3 text-sm font-semibold" onclick="goStep(3)">Lanjut Pembayaran</button></div>
        </div>

        <div id="step3" class="step flex-col gap-4">
          <!-- VIEW A: pilih metode + ringkasan -->
          <div id="paySelectView" class="flex flex-col gap-4">
            <div><h3 class="text-lg font-semibold text-white text-crisp">Pilih Metode Pembayaran</h3><p class="text-xs text-white/80 mt-1">Pilih metode (sesuai sistem: Cash, Transfer, QRIS, E-Wallet). <strong>Bayar Cash diprioritaskan</strong>. Detail & instruksi pembayaran ditampilkan di halaman pembayaran aman setelah Anda melanjutkan.</p></div>

            <div class="flex flex-col gap-2" id="payMethods">
              <label class="pay-opt flex items-center gap-3 p-3 rounded-[2px] bg-white/10 border border-[#7fa6ff]/50 cursor-pointer" data-pay="Cash">
                <input type="radio" name="pay" value="Cash" checked class="accent-[#7fa6ff]">
                <div class="flex-1"><div class="flex items-center gap-2"><span class="text-sm font-semibold text-white">Bayar di Hotel (Cash)</span><span class="text-[10px] px-2 py-0.5 rounded bg-[#7fa6ff]/20 text-[#7fa6ff] font-semibold uppercase tracking-wider">Prioritas</span></div><div class="text-[11px] text-white/70">Tunai di resepsionis • konfirmasi via WhatsApp</div></div>
              </label>
              <label class="pay-opt flex items-center gap-3 p-3 rounded-[2px] bg-white/5 border border-white/10 cursor-pointer" data-pay="QRIS">
                <input type="radio" name="pay" value="QRIS" class="accent-[#7fa6ff]">
                <div><div class="text-sm font-semibold text-white">QRIS (Online)</div><div class="text-[11px] text-white/70">Pembayaran QR instan</div></div>
              </label>
              <label class="pay-opt flex items-center gap-3 p-3 rounded-[2px] bg-white/5 border border-white/10 cursor-pointer" data-pay="Transfer">
                <input type="radio" name="pay" value="Transfer" class="accent-[#7fa6ff]">
                <div><div class="text-sm font-semibold text-white">Transfer Bank / Virtual Account (Online)</div><div class="text-[11px] text-white/70">Transfer/VA sesuai instruksi</div></div>
              </label>
              <label class="pay-opt flex items-center gap-3 p-3 rounded-[2px] bg-white/5 border border-white/10 cursor-pointer" data-pay="E-Wallet">
                <input type="radio" name="pay" value="E-Wallet" class="accent-[#7fa6ff]">
                <div><div class="text-sm font-semibold text-white">E-Wallet (Online)</div><div class="text-[11px] text-white/70">Dompet digital sesuai ketersediaan</div></div>
              </label>
            </div>

            <div class="p-4 rounded-[2px] bg-white/5 border border-white/10 text-sm space-y-1.5">
              <div class="flex justify-between"><span class="text-white/80">Kamar</span><span class="text-white font-medium text-right"><?= h($kat['nama_kategori']) ?><?php if($selTipe): ?> (<?= h($selTipe['jenis_tempat_tidur']) ?>)<?php endif; ?></span></div>
              <div class="flex justify-between"><span class="text-white/80">Tarif/malam</span><span class="text-white font-medium"><?= h($hargaMin?rp($hargaMin):'-') ?></span></div>
              <div class="flex justify-between" id="sumExtraRow" style="display:none"><span class="text-white/80">Extra bed/malam</span><span class="text-white font-medium"><?= h(rp($hargaExtra)) ?></span></div>
              <div class="flex justify-between"><span class="text-white/80">Durasi</span><span class="text-white font-medium" id="sumNights">1 malam</span></div>
              <div class="border-t border-white/10 pt-2 mt-1 flex justify-between items-baseline"><span class="text-white font-semibold">Estimasi Total</span><span class="text-[#7fa6ff] text-lg font-bold" id="sumTotal"><?= h(rp($hargaMin)) ?></span></div>
              <div class="text-[11px] text-white/70 pt-1">Estimasi (tarif × malam + extra bed). DP <?= h($dpPersen) ?>%, batas bayar <?= h($batasBayar) ?> jam. Total & ketersediaan final dikonfirmasi resepsionis/sistem.</div>
            </div>

            <div class="flex gap-2">
              <button type="button" class="btn-glass flex-1 py-3 text-sm font-medium" onclick="goStep(2)">Ubah Data</button>
              <button type="button" class="btn-solid-white flex-[2] py-3 text-sm font-semibold inline-flex items-center justify-center gap-2" onclick="submitToPaymentPage()">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                Lanjut ke Pembayaran
              </button>
            </div>
            <p class="text-[11px] text-white/70">Detail pembayaran akan dibuka di tab baru. <strong>Cash (uji coba)</strong>: nomor pesanan dibuat otomatis. Online: ikuti instruksi & konfirmasi via WhatsApp.</p>
            <form id="payForm" method="post" action="<?= h(BASE_URL.'/pages/pembayaran.php') ?>" target="_blank" class="hidden">
              <input type="hidden" name="id_kategori" value="<?= h($kat['id_kategori']) ?>">
              <input type="hidden" name="id_tipe" id="pf_tipe" value="<?= h($selTipe ? $selTipe['id_tipe'] : '') ?>">
              <input type="hidden" name="checkin" id="pf_checkin">
              <input type="hidden" name="checkout" id="pf_checkout">
              <input type="hidden" name="tamu" id="pf_tamu">
              <input type="hidden" name="extra" id="pf_extra">
              <input type="hidden" name="nama" id="pf_nama">
              <input type="hidden" name="nowa" id="pf_nowa">
              <input type="hidden" name="email" id="pf_email">
              <input type="hidden" name="catatan" id="pf_catatan">
              <input type="hidden" name="pay" id="pf_pay">
              <input type="hidden" name="action" id="pf_action">
            </form>
          </div>

          <!-- VIEW B: halaman pembayaran aman + verifikasi -->
          <div id="paySecureView" class="hidden flex-col gap-4">
            <div class="flex items-center justify-between gap-2">
              <button type="button" class="btn-glass px-3 py-2 text-xs font-medium inline-flex items-center gap-1.5" onclick="backToPaySelect()"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 18l-6-6 6-6"/></svg> Ganti metode</button>
              <div class="flex items-center gap-1.5 text-[11px] text-emerald-300 font-medium"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> Pembayaran Aman</div>
            </div>

            <div class="p-4 rounded-[2px] bg-white/5 border border-white/10 flex flex-col gap-2">
              <div class="flex items-center justify-between gap-2"><div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Metode Dipilih</div><span id="secureMethodBadge" class="text-xs px-2.5 py-1 rounded bg-[#7fa6ff]/20 text-[#7fa6ff] font-semibold">Cash</span></div>
              <div class="text-sm text-white/90">Estimasi total: <strong class="text-[#7fa6ff]" id="secureTotal"><?= h(rp($hargaMin)) ?></strong> <span class="text-white/60">•</span> <span id="secureNights">1 malam</span></div>
              <div class="text-xs text-white/70">Tamu: <span id="secureGuest" class="text-white/90 font-medium">-</span></div>
            </div>

            <div id="verifyBox" class="p-4 rounded-[2px] bg-white/5 border border-white/10 flex flex-col gap-3">
              <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-full bg-emerald-500/15 text-emerald-300 flex items-center justify-center shrink-0"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V7l8-4z"/><path d="M9 12l2 2 4-4"/></svg></div>
                <div><div class="text-sm font-semibold text-white">Verifikasi & Keamanan</div><div class="text-xs text-white/75 mt-0.5">Untuk melindungi pemesanan Anda, pastikan data sudah benar sebelum melanjutkan ke instruksi pembayaran/konfirmasi.</div></div>
              </div>
              <div class="text-xs text-white/80 p-3 rounded bg-[#050d26]/30 border border-white/10 space-y-1">
                <div>• Nama & kontak sesuai data tamu (untuk verifikasi resepsionis).</div>
                <div>• Gunakan hanya kanal resmi hotel (WhatsApp/nomor tertera).</div>
                <div>• Simpan bukti pembayaran & jangan bagikan kode rahasia.</div>
              </div>
              <label class="flex items-start gap-2.5 cursor-pointer text-sm text-white/90"><input id="verifyCheck" type="checkbox" class="mt-0.5 accent-[#7fa6ff]"> <span>Saya menyatakan data pemesanan sudah benar dan siap melanjutkan ke pembayaran/konfirmasi secara aman.</span></label>
              <button type="button" class="btn-solid-white w-full py-3 text-sm font-semibold" onclick="verifyAndShowPay()">Verifikasi & Lanjutkan</button>
              <p id="verifyErr" class="hidden text-xs text-red-300">Mohon centang pernyataan verifikasi untuk melanjutkan.</p>
            </div>

            <div id="payDetailBox" class="hidden flex-col gap-3">
              <div class="flex items-center gap-2 p-3 rounded-[2px] bg-emerald-500/10 border border-emerald-400/25 text-emerald-200 text-xs font-medium"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg> Data terverifikasi. Lanjutkan sesuai metode pembayaran.</div>

              <!-- CASH detail -->
              <div id="payCashBox" class="hidden p-4 rounded-[2px] bg-[#7fa6ff]/10 border border-[#7fa6ff]/30 flex-col gap-3">
                <div class="flex items-start gap-3">
                  <div class="w-9 h-9 rounded-full bg-[#7fa6ff]/20 text-[#7fa6ff] flex items-center justify-center shrink-0"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 15l-1.1 4 4.1-1.1a9.9 9.9 0 1 0 5.5-17.9zm0 18.1a8.1 8.1 0 0 1-4.1-1.1l-.3-.2-2.4.6.6-2.3-.2-.3a8.1 8.1 0 1 1 6.4 3.3zm4.5-6.1c-.2-.1-1.4-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.6.1a6.6 6.6 0 0 1-1.9-1.2 7.4 7.4 0 0 1-1.4-1.7c-.1-.2 0-.4.1-.5l.4-.5c.1-.2.2-.3.3-.5s0-.4 0-.5-.6-1.5-.8-2-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.1 5.1 0 0 0 1.1 2.7 11.6 11.6 0 0 0 4.4 3.9 5 5 0 0 0 3 .9 2.6 2.6 0 0 0 1.7-1.2 2.1 2.1 0 0 0 .1-1.2c-.1-.1-.2-.1-.5-.2z"/></svg></div>
                  <div><div class="text-sm font-semibold text-white">Konfirmasi Bayar Cash via WhatsApp</div><div class="text-xs text-white/80 mt-0.5">Metode <strong>Bayar di Hotel (Cash)</strong> (prioritas). Lanjutkan ke WhatsApp untuk konfirmasi ketersediaan & reservasi ke resepsionis 24 jam.</div></div>
                </div>
                <button type="button" class="btn-solid-white w-full py-3 text-sm font-semibold inline-flex items-center justify-center gap-2" onclick="submitCashWA()"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 15l-1.1 4 4.1-1.1a9.9 9.9 0 1 0 5.5-17.9zm0 18.1a8.1 8.1 0 0 1-4.1-1.1l-.3-.2-2.4.6.6-2.3-.2-.3a8.1 8.1 0 1 1 6.4 3.3zm4.5-6.1c-.2-.1-1.4-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.6.1a6.6 6.6 0 0 1-1.9-1.2 7.4 7.4 0 0 1-1.4-1.7c-.1-.2 0-.4.1-.5l.4-.5c.1-.2.2-.3.3-.5s0-.4 0-.5-.6-1.5-.8-2-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.1 5.1 0 0 0 1.1 2.7 11.6 11.6 0 0 0 4.4 3.9 5 5 0 0 0 3 .9 2.6 2.6 0 0 0 1.7-1.2 2.1 2.1 0 0 0 .1-1.2c-.1-.1-.2-.1-.5-.2z"/></svg> Konfirmasi Cash via WhatsApp</button>
                <p class="text-[11px] text-white/70">Pembayaran cash dicatat/dikonfirmasi resepsionis (metode: Cash).</p>
              </div>

              <!-- ONLINE detail -->
              <div id="payOnlineBox" class="hidden flex-col gap-3">
                <div class="p-4 rounded-[2px] bg-white/5 border border-white/10">
                  <div class="flex items-center justify-between gap-2 mb-3">
                    <div><div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold">Instruksi Pembayaran Online</div><div class="text-sm text-white/90 mt-0.5">Metode tercatat di sistem: <span id="onlineMethodLabel" class="font-semibold text-white">QRIS</span></div></div>
                    <span class="text-[10px] px-2 py-1 rounded bg-amber-500/15 border border-amber-400/30 text-amber-200 font-semibold">Menunggu pembayaran</span>
                  </div>
                  <div class="flex gap-2 mb-3">
                    <button type="button" class="pay-tab flex-1 py-2 px-2 rounded-[2px] bg-white/15 border border-[#7fa6ff]/40 text-xs font-semibold" data-otab="qris" onclick="switchOnlineTab('qris')">QRIS</button>
                    <button type="button" class="pay-tab flex-1 py-2 px-2 rounded-[2px] bg-white/5 border border-white/10 text-xs font-medium text-white/80" data-otab="va" onclick="switchOnlineTab('va')">Transfer/VA</button>
                    <button type="button" class="pay-tab flex-1 py-2 px-2 rounded-[2px] bg-white/5 border border-white/10 text-xs font-medium text-white/80" data-otab="ewallet" onclick="switchOnlineTab('ewallet')">E-Wallet</button>
                  </div>

                  <div id="otab-qris" class="otab flex flex-col sm:flex-row gap-3 items-center">
                    <div class="bg-white p-3 rounded-[2px] shrink-0">
                      <svg class="w-36 h-36 text-[#0b1b45]" fill="currentColor" viewBox="0 0 200 200" aria-label="Contoh QRIS">
                        <rect height="48" rx="4" width="48" x="10" y="10"></rect><rect fill="white" height="32" width="32" x="18" y="18"></rect><rect height="20" width="20" x="24" y="24"></rect>
                        <rect height="48" rx="4" width="48" x="142" y="10"></rect><rect fill="white" height="32" width="32" x="150" y="18"></rect><rect height="20" width="20" x="156" y="24"></rect>
                        <rect height="48" rx="4" width="48" x="10" y="142"></rect><rect fill="white" height="32" width="32" x="18" y="150"></rect><rect height="20" width="20" x="24" y="156"></rect>
                        <rect height="10" width="28" x="65" y="45"></rect><rect height="20" rx="3" width="64" x="68" y="72"></rect><rect height="18" rx="2" width="30" x="85" y="98"></rect><rect height="16" width="24" x="150" y="100"></rect><rect height="28" width="18" x="90" y="140"></rect><rect height="15" width="45" x="140" y="160"></rect>
                        <circle cx="70" cy="24" r="5"></circle><circle cx="110" cy="24" r="5"></circle><circle cx="45" cy="76" r="4"></circle><circle cx="130" cy="104" r="4"></circle><circle cx="76" cy="180" r="5"></circle>
                      </svg>
                      <div class="text-[10px] text-center text-[#0b1b45] font-semibold mt-1">QRIS • <?= h($namaHotel) ?></div>
                    </div>
                    <div class="text-xs text-white/85 space-y-2">
                      <p class="font-medium text-white">Bayar via QRIS (metode: QRIS)</p>
                      <ol class="list-decimal list-inside space-y-1 text-white/80">
                        <li>Buka m-banking/e-wallet (GoPay, OVO, DANA, ShopeePay, dll).</li>
                        <li>Scan kode QR atau minta kode QR resmi ke resepsionis.</li>
                        <li>Bayar sesuai <strong class="text-[#7fa6ff]">estimasi total</strong> dan simpan bukti.</li>
                        <li>Kirim bukti & konfirmasi ke WhatsApp resepsionis.</li>
                      </ol>
                      <p class="text-[11px] text-white/70">Kode QR/nominal final & verifikasi diberikan oleh resepsionis.</p>
                    </div>
                  </div>

                  <div id="otab-va" class="otab hidden flex-col gap-2">
                    <p class="text-xs text-white/85">Pembayaran dicatat sebagai <strong>Transfer</strong>. Nomor rekening/Virtual Account final & nominal dikonfirmasi oleh resepsionis.</p>
                    <div class="p-3 rounded-[2px] bg-white/5 border border-white/10 flex items-center justify-between gap-2"><div><div class="text-[11px] uppercase tracking-[1px] text-[#7fa6ff] font-semibold">Virtual Account / Transfer</div><div class="text-sm text-white font-medium">BCA / Mandiri / BRI (sesuai instruksi)</div><div class="text-[11px] text-white/70">Minta nomor VA/rekening tujuan & berita transfer ke resepsionis</div></div><button type="button" class="btn-glass px-3 py-1.5 text-xs" onclick="copyHotelWA()">Salin No. WA</button></div>
                    <div class="text-[11px] text-white/70">Setelah transfer, kirim bukti pembayaran via WhatsApp untuk verifikasi & pencatatan.</div>
                  </div>

                  <div id="otab-ewallet" class="otab hidden flex-col gap-2">
                    <p class="text-xs text-white/85">Pembayaran dicatat sebagai <strong>E-Wallet</strong> (sesuai ketersediaan). Tujuan/QR & nominal final dikonfirmasi resepsionis, lalu kirim bukti.</p>
                    <div class="p-3 rounded-[2px] bg-white/5 border border-white/10 text-sm text-white/90">Contoh: GoPay / OVO / DANA / ShopeePay.</div>
                  </div>
                </div>

                <div class="p-3 rounded-[2px] bg-white/5 border border-white/10 text-[11px] text-white/75">Pemesanan web ini bersifat permintaan: <strong>belum otomatis tercatat</strong> sampai dikonfirmasi resepsionis. Simpan bukti bayar & kirim konfirmasi via WhatsApp.</div>
                <button type="button" class="btn-solid-white w-full py-3 text-sm font-semibold" onclick="submitOnlinePay()">Saya Sudah Melakukan Pembayaran — Konfirmasi via WhatsApp</button>
              </div>
            </div>

            <div id="bookMsg" class="hidden p-3 rounded-[2px] bg-white/10 border border-white/20 text-sm text-white"></div>
          </div>
        </div>
      </div>

      <div class="glass-panel p-4 text-sm text-white/90">
        <div class="text-[11px] uppercase tracking-[2px] text-[#7fa6ff] font-semibold mb-1">Bantuan Reservasi 24 Jam</div>
        <p>Hubungi resepsionis: <a class="hover:underline font-medium" href="<?= h($waLink) ?>" target="_blank" rel="noopener"><?= h($wa) ?></a><?php if($telp && $telp!==$wa): ?> • <?= h($telp) ?><?php endif; ?></p>
      </div>
    </div>
  </div>
</section>

<footer class="w-full max-w-[1120px] mx-auto px-4 pb-12" data-purpose="site-footer">
  <div class="glass-panel p-8 md:p-12">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 mb-10 pb-8 border-b border-white/15">
      <div class="space-y-4">
        <div class="select-none"><span class="text-base font-bold tracking-[3px] text-white text-crisp">NEW KENCANA</span><span class="block text-[10px] font-semibold tracking-[6px] text-[#7fa6ff] drop-shadow">HOTEL</span></div>
        <p class="text-xs text-white/90 leading-relaxed font-light text-crisp"><?= h($alamat) ?></p>
        <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-[2px] bg-white/10 border border-white/20 text-xs text-[#7fa6ff] font-medium"><span class="w-2 h-2 rounded-full bg-[#7fa6ff]"></span><span>Layanan Resepsionis & Check-In 24 Jam</span></div>
        <div class="flex items-center gap-3 pt-1">
          <a class="social-link" href="<?= h($igUrl) ?>" target="_blank" rel="noopener" aria-label="Instagram" title="Instagram"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7zm5 3.5A5.5 5.5 0 1 1 6.5 13 5.5 5.5 0 0 1 12 7.5zm0 2A3.5 3.5 0 1 0 15.5 13 3.5 3.5 0 0 0 12 9.5zM18 6.2a1 1 0 1 1-1 1 1 1 0 0 1 1-1z"/></svg></a>
          <a class="social-link" href="<?= h($tiktokUrl) ?>" target="_blank" rel="noopener" aria-label="TikTok" title="TikTok"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 3h2.2a5.7 5.7 0 0 0 3.8 3.6V9a8 8 0 0 1-4-1.2v6.7a5.5 5.5 0 1 1-5.5-5.5c.3 0 .7 0 1 .1v2.5a3 3 0 1 0 2 2.8V3h.5z"/></svg></a>
          <a class="social-link" href="<?= h($waLink) ?>" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 15l-1.1 4 4.1-1.1a9.9 9.9 0 1 0 5.5-17.9zm0 18.1a8.1 8.1 0 0 1-4.1-1.1l-.3-.2-2.4.6.6-2.3-.2-.3a8.1 8.1 0 1 1 6.4 3.3zm4.5-6.1c-.2-.1-1.4-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.6.1a6.6 6.6 0 0 1-1.9-1.2 7.4 7.4 0 0 1-1.4-1.7c-.1-.2 0-.4.1-.5l.4-.5c.1-.2.2-.3.3-.5s0-.4 0-.5-.6-1.5-.8-2-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.1 5.1 0 0 0 1.1 2.7 11.6 11.6 0 0 0 4.4 3.9 5 5 0 0 0 3 .9 2.6 2.6 0 0 0 1.7-1.2 2.1 2.1 0 0 0 .1-1.2c-.1-.1-.2-.1-.5-.2z"/></svg></a>
        </div>
      </div>
      <div class="space-y-3"><h4 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Navigasi Cepat</h4><ul class="space-y-2 text-xs text-white/90"><li><a class="hover:text-white transition-colors text-crisp" href="<?= h($home) ?>#hero-section">Beranda</a></li><li><a class="hover:text-white transition-colors text-crisp" href="<?= h(BASE_URL.'/pages/tentang.php') ?>">Tentang</a></li><li><a class="hover:text-white transition-colors text-crisp" href="<?= h($home) ?>#room-section">Kamar Hotel</a></li><li><a class="hover:text-white transition-colors text-crisp" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Syarat &amp; Ketentuan</a></li></ul></div>
      <div class="space-y-3"><h4 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Tipe Kamar</h4><ul class="space-y-2 text-xs text-white/90"><?php foreach($cats as $c): if(!$c['bisa_dipesan_online']) continue; ?><li><a class="hover:text-white transition-colors text-crisp <?= $c['id_kategori']===$idKat?'font-semibold text-[#7fa6ff]':'' ?>" href="<?= h(BASE_URL.'/pages/kamar.php?kategori='.urlencode($c['id_kategori'])) ?>"><?= h($c['nama_kategori']) ?></a></li><?php endforeach; ?></ul></div>
      <div class="space-y-3"><h4 class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Kontak Resmi</h4><div class="space-y-2 text-xs text-white/90 leading-relaxed"><p class="text-crisp flex flex-col"><span class="text-[#7fa6ff] font-semibold text-[11px]">WhatsApp</span> <span><?= h($wa) ?></span></p><p class="text-crisp flex flex-col"><span class="text-[#7fa6ff] font-semibold text-[11px]">Telepon</span> <span><?= h($telp) ?></span></p><?php if($email): ?><p class="text-crisp flex flex-col"><span class="text-[#7fa6ff] font-semibold text-[11px]">Email</span> <a class="hover:underline" href="mailto:<?= h($email) ?>"><?= h($email) ?></a></p><?php endif; ?></div></div>
    </div>
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-white/90 font-light">
      <p class="text-crisp">&copy; <?= date('Y') ?> <?= h($namaHotel) ?>. Hak Cipta Dilindungi.</p>
      <div class="flex items-center gap-4 text-[11px] text-white/75 text-crisp"><a class="hover:text-white transition-colors hover:underline" href="<?= h(BASE_URL.'/pages/syarat-ketentuan.php') ?>">Kebijakan & Ketentuan</a></div>
    </div>
    <div class="mt-6 pt-5 border-t border-white/15 flex flex-col items-center justify-center gap-2 text-center">
      <span class="text-[11px] uppercase font-semibold tracking-[3px] text-[#7fa6ff] drop-shadow">Mitra Resmi</span>
      <img src="<?= h(BASE_URL.'/assets/img/traveloka.png') ?>" alt="Traveloka" class="h-9 md:h-11 w-auto object-contain bg-white/90 rounded px-2.5 py-1.5" loading="lazy">
    </div>
  </div>
</footer>

<script>
function setMainImg(src){ var m=document.getElementById('mainImg'); if(!m) return; if(m.tagName==='IMG'){m.src=src;} else { var img=document.createElement('img'); img.id='mainImg'; img.src=src; img.alt='Foto kamar'; img.className='w-full h-full object-cover'; m.replaceWith(img);} }
(function(){
  var menuBtn=document.getElementById('menu-toggle-btn'), megaMenu=document.getElementById('open-mega-menu'), menuIcon=document.getElementById('menu-icon');
  function openMenu(){ if(!megaMenu) return; megaMenu.classList.remove('hidden'); requestAnimationFrame(function(){ megaMenu.classList.remove('opacity-0','-translate-y-2'); megaMenu.classList.add('opacity-100','translate-y-0'); }); if(menuBtn) menuBtn.setAttribute('aria-expanded','true'); if(menuIcon) menuIcon.innerHTML='<path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"></path>'; }
  function closeMenu(){ if(!megaMenu) return; megaMenu.classList.remove('opacity-100','translate-y-0'); megaMenu.classList.add('opacity-0','-translate-y-2'); if(menuBtn) menuBtn.setAttribute('aria-expanded','false'); if(menuIcon) menuIcon.innerHTML='<path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round" stroke-linejoin="round"></path>'; setTimeout(function(){ if(menuBtn && menuBtn.getAttribute('aria-expanded')==='false') megaMenu.classList.add('hidden'); },300); }
  if(menuBtn && megaMenu){ menuBtn.addEventListener('click',function(e){ e.stopPropagation(); var closed=megaMenu.classList.contains('hidden')||megaMenu.classList.contains('opacity-0'); closed?openMenu():closeMenu(); }); document.addEventListener('click',function(e){ if(!megaMenu.contains(e.target) && !menuBtn.contains(e.target) && !megaMenu.classList.contains('hidden')) closeMenu(); }); megaMenu.querySelectorAll('.menu-link').forEach(function(a){ a.addEventListener('click', closeMenu); }); }
  var tbtn=document.getElementById('themeToggleSite'), ticon=document.getElementById('themeIconSite');
  function setTheme(t){ document.body.classList.toggle('light', t==='light'); try{localStorage.setItem('nk_site_theme', t);}catch(e){} if(ticon){ ticon.innerHTML = (t==='light') ? '<path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>' : '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"/>'; } }
  var cur='dark'; try{cur=localStorage.getItem('nk_site_theme')||'dark';}catch(e){} setTheme(cur);
  if(tbtn) tbtn.addEventListener('click', function(){ setTheme(document.body.classList.contains('light')?'dark':'light'); });
})();
var basePrice = <?= (int)$hargaMin ?>, extraPrice = <?= (int)$hargaExtra ?>;
function nights(){ var a=document.getElementById('in').value, b=document.getElementById('out').value; if(!a||!b) return 1; var n=Math.round((new Date(b)-new Date(a))/86400000); return n>0?n:1; }
function fmt(n){ try{return 'Rp '+Number(n).toLocaleString('id-ID');}catch(e){return 'Rp '+n;} }
function updateSummary(){ var n=nights(), ex=(document.getElementById('extra')||{}).value==='1'; var total=(basePrice+(ex?extraPrice:0))*n; var sn=document.getElementById('sumNights'); if(sn) sn.textContent=n+' malam'; var st=document.getElementById('sumTotal'); if(st) st.textContent=fmt(total); var er=document.getElementById('sumExtraRow'); if(er) er.style.display=ex?'flex':'none'; }
function goStep(s){ [1,2,3].forEach(function(i){ var el=document.getElementById('step'+i), b=document.getElementById('b'+i); if(el){el.classList.toggle('active',i===s);} if(b){b.style.background=(i<=s)?'#7fa6ff':'rgba(255,255,255,.15)'; b.style.color=(i<=s)?'#0b1b45':'#fff';} }); var t=document.getElementById('stepTitle'); if(t) t.textContent=(s===1?'Jadwal':(s===2?'Data Tamu':'Pembayaran')); if(s===3){ updateSummary(); if(typeof resetPayFlow==='function') resetPayFlow(); if(typeof updatePayUI==='function') updatePayUI(); } }
['in','out','extra'].forEach(function(id){ var el=document.getElementById(id); if(el) el.addEventListener('change', updateSummary); }); updateSummary();
function getPay(){ var el=document.querySelector('input[name="pay"]:checked'); return el?el.value:'Cash'; }
function getTipeTxt(){ var s=document.getElementById('tipeSel'); return s ? s.options[s.selectedIndex].text.split(' — ')[0] : '<?= h($selTipe ? $selTipe['jenis_tempat_tidur'] : '') ?>'; }
function buildMsg(metode, prefix){
  var nama=(document.getElementById('nama')||{}).value||'', nowa=(document.getElementById('nowa')||{}).value||'', email=(document.getElementById('emailt')||{}).value||'', cat=(document.getElementById('catatan')||{}).value||'';
  var tipeTxt=getTipeTxt();
  var ex=((document.getElementById('extra')||{}).value==='1')?'Ya':'Tidak';
  var lines=[];
  lines.push('Halo <?= h($namaHotel) ?>, '+(prefix||'saya ingin melakukan pemesanan.'));
  lines.push('Kamar: <?= h($kat['nama_kategori']) ?>'+(tipeTxt?(' ('+tipeTxt+')'):''));
  lines.push('Nama: '+nama);
  lines.push('WhatsApp: '+nowa);
  if(email.trim()) lines.push('Email: '+email.trim());
  lines.push('Check-in: '+((document.getElementById('in')||{}).value||'-'));
  lines.push('Check-out: '+((document.getElementById('out')||{}).value||'-'));
  lines.push('Tamu: '+((document.getElementById('tamu')||{}).value||'-'));
  lines.push('Extra bed: '+ex);
  lines.push('Metode bayar: '+metode);
  lines.push('Estimasi total: '+((document.getElementById('sumTotal')||{}).textContent||'-'));
  if(cat.trim()) lines.push('Catatan: '+cat.trim());
  lines.push('Mohon konfirmasi ketersediaan dan langkah selanjutnya. Terima kasih.');
  return lines.join('\n');
}
function openWA(text){ window.open('https://wa.me/<?= h($waNum) ?>?text='+encodeURIComponent(text),'_blank'); }
function ensureGuest(){ var nama=(document.getElementById('nama')||{}).value||'', wa=(document.getElementById('nowa')||{}).value||''; if(!nama.trim()||!wa.trim()){ alert('Mohon isi Nama Lengkap dan Nomor WhatsApp pada langkah Data Tamu.'); goStep(2); return false; } return true; }
function submitCashWA(){
  if(!ensureGuest()) return;
  var msg=document.getElementById('bookMsg');
  if(msg){ msg.classList.remove('hidden'); msg.innerHTML='Permintaan pemesanan <strong><?= h($kat['nama_kategori']) ?></strong> dengan metode <strong>Cash (Bayar di Hotel)</strong> disiapkan. Silakan lanjut konfirmasi via WhatsApp agar tercatat/dikonfirmasi resepsionis.'; }
  openWA(buildMsg('Cash (Bayar di Hotel)', 'saya ingin konfirmasi pemesanan dengan pembayaran Cash (Bayar di Hotel).'));
}
function submitOnlinePay(){
  if(!ensureGuest()) return;
  var pay=getPay();
  if(pay==='Cash'){ submitCashWA(); return; }
  var msg=document.getElementById('bookMsg');
  if(msg){ msg.classList.remove('hidden'); msg.innerHTML='Konfirmasi pembayaran online <strong>'+pay+'</strong> untuk <strong><?= h($kat['nama_kategori']) ?></strong> disiapkan. Kirim bukti & detail ke WhatsApp agar pembayaran diverifikasi dan dicatat di sistem (metode: '+pay+').'; }
  openWA(buildMsg(pay+' (Online)', 'saya sudah/akan melakukan pembayaran online ('+pay+') dan ingin konfirmasi reservasi.'));
}
function updatePayUI(){
  var pay=getPay();
  document.querySelectorAll('.pay-opt').forEach(function(l){
    var active = (l.getAttribute('data-pay')===pay);
    l.style.borderColor = active ? 'rgba(127,166,255,.5)' : 'rgba(255,255,255,.1)';
    l.style.background = active ? 'rgba(127,166,255,.12)' : 'rgba(255,255,255,.05)';
  });
}
function resetPayFlow(){
  var sv=document.getElementById('paySelectView'), sec=document.getElementById('paySecureView');
  if(sv){ sv.classList.remove('hidden'); sv.classList.add('flex'); }
  if(sec){ sec.classList.add('hidden'); sec.classList.remove('flex'); }
  var vb=document.getElementById('verifyBox'), pd=document.getElementById('payDetailBox');
  if(vb){ vb.classList.remove('hidden'); }
  if(pd){ pd.classList.add('hidden'); pd.classList.remove('flex'); }
  var vc=document.getElementById('verifyCheck'); if(vc) vc.checked=false;
  var ve=document.getElementById('verifyErr'); if(ve) ve.classList.add('hidden');
  var bm=document.getElementById('bookMsg'); if(bm){ bm.classList.add('hidden'); bm.innerHTML=''; }
}
function submitToPaymentPage(){
  if(!ensureGuest()) return;
  var pay=getPay();
  var f=document.getElementById('payForm'); if(!f) return;
  var tipeSel=document.getElementById('tipeSel');
  document.getElementById('pf_tipe').value = tipeSel ? tipeSel.value : '<?= h($selTipe ? $selTipe['id_tipe'] : '') ?>';
  document.getElementById('pf_checkin').value = (document.getElementById('in')||{}).value||'';
  document.getElementById('pf_checkout').value = (document.getElementById('out')||{}).value||'';
  document.getElementById('pf_tamu').value = (document.getElementById('tamu')||{}).value||'1';
  document.getElementById('pf_extra').value = (document.getElementById('extra')||{}).value||'0';
  document.getElementById('pf_nama').value = (document.getElementById('nama')||{}).value||'';
  document.getElementById('pf_nowa').value = (document.getElementById('nowa')||{}).value||'';
  document.getElementById('pf_email').value = (document.getElementById('emailt')||{}).value||'';
  document.getElementById('pf_catatan').value = (document.getElementById('catatan')||{}).value||'';
  document.getElementById('pf_pay').value = pay;
  document.getElementById('pf_action').value = (pay==='Cash') ? 'create_cash' : '';
  f.submit();
}
function switchOnlineTab(tab){
  document.querySelectorAll('.otab').forEach(function(el){ el.classList.add('hidden'); el.classList.remove('flex'); });
  var a=document.getElementById('otab-'+tab); if(a){ a.classList.remove('hidden'); a.classList.add('flex'); }
  document.querySelectorAll('.pay-tab').forEach(function(b){
    var on=b.getAttribute('data-otab')===tab;
    b.style.background=on?'rgba(255,255,255,.18)':'rgba(255,255,255,.05)';
    b.style.borderColor=on?'rgba(127,166,255,.45)':'rgba(255,255,255,.1)';
    b.style.color=on?'#fff':'rgba(255,255,255,.8)';
  });
}
function copyHotelWA(){ var n='<?= h($wa) ?>'; if(navigator.clipboard){ navigator.clipboard.writeText(n).then(function(){ alert('Nomor WhatsApp resepsionis disalin: '+n); }); } else { prompt('Salin nomor WhatsApp resepsionis:', n); } }
document.querySelectorAll('input[name="pay"]').forEach(function(r){ r.addEventListener('change', updatePayUI); });
updatePayUI(); resetPayFlow();
</script>
</body>
</html>
