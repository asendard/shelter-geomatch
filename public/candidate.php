<?php
require __DIR__.'/../src/auth.php';
require __DIR__.'/../engine.php';
if(!$user||getenv('SGM_DEMO')!=='1')stop(403,'Simulasi hanya tersedia di ruang demo.');
function esc($v){return htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$pin=null;
$done=false;
if($action==='check'){
 $pin=parsePoint(post('coordinates')?:post('location'));
 if(!$pin)$error='Pilih saran wilayah atau masukkan pin Indonesia yang valid.';
 $_SESSION['candidate_pin']=$pin;
}
if($action==='simulate'){
 $pin=$_SESSION['candidate_pin']??null;
 unset($_SESSION['candidate_pin']);
 if(!$pin||post('pin')!==pinText($pin))$error='Periksa ulang lokasi sebelum melanjutkan.';
 else{
  $match=rankDC($pin,sql('SELECT * FROM dc WHERE client_id=1')->fetchAll(),['routing'=>'']);
  $done=true;
 }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Simulasi kandidat · Shelter GeoMatch</title>
<link rel="stylesheet" href="style.css?v=100"><script defer src="autocomplete.js?v=100"></script>
</head><body class="candidate"><main>
<header><b>Shelter GeoMatch</b><a href="/">Ruang HR</a></header>
<strong class="demo">Simulasi kandidat</strong>
<?php if($error):?><p role="alert" class="error"><?=esc($error)?></p><?php endif;?>
<section>
<?php if($done):?>
<h1>Simulasi selesai</h1>
<p><?=count($match['rows'])?> pilihan lokasi kerja simulasi ditemukan. Tidak ada lamaran yang dikirim atau disimpan.</p>
<a href="candidate.php">Ulangi simulasi</a>
<?php elseif($pin&&!$error):?>
<h1>Lokasinya sudah sesuai?</h1>
<p><?=esc(post('location'))?></p>
<p>Titik perkiraan <?=esc(implode(', ',$pin))?></p>
<form method="post"><input type="hidden" name="csrf" value="<?=$csrf?>">
<input type="hidden" name="pin" value="<?=esc(pinText($pin))?>">
<button name="action" value="simulate">Ya, kirim simulasi</button></form>
<a href="candidate.php">Ubah lokasi</a>
<?php else:?>
<h1>Di mana kamu tinggal?</h1>
<p>Gunakan nama wilayah contoh. Jangan isi nama, nomor telepon atau alamat rumah.</p>
<form method="post">
<input type="hidden" name="csrf" value="<?=$csrf?>">
<input type="hidden" name="action" value="check">
<label for="addressInput">Nama wilayah atau patokan</label>
<input id="addressInput" name="location" autocomplete="off" required maxlength="200" placeholder="Contoh: Tebet">
<input type="hidden" id="selectedCoordinates" name="coordinates">
<div id="addressSuggestions" aria-live="polite"></div>
<div id="selectedLocation" role="status"></div>
<small>Ketik 3 huruf lalu pilih wilayah. Kamu juga bisa menempel koordinat pin dari Maps.</small>
<button id="preview">Periksa lokasi</button>
<button type="button" id="gps">Gunakan GPS untuk contoh wilayah</button>
<small>GPS hanya mencari wilayah terdekat di perangkatmu. Titik GPS tidak dikirim. Jika izin ditolak, ketik wilayah.</small>
</form>
<small>Data wilayah dari <a href="https://www.geonames.org/">GeoNames</a> · CC BY 4.0</small>
<?php endif;?></section></main></body></html>
