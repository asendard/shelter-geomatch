<?php
require __DIR__.'/../src/auth.php';
require __DIR__.'/../engine.php';
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function field($key,$val){echo '<input type="hidden" name="'.e($key).'" value="'.e($val).'">';}
function token($action){global $csrf;field('csrf',$csrf);field('action',$action);}
function maps($url,$label='Buka Google Maps'){
 if(preg_match('~^https://(?:maps\.app\.goo\.gl|goo\.gl|maps\.google\.com|www\.google\.com)/~i',$url))
 echo '<a target="_blank" rel="noopener noreferrer" href="'.e($url).'">'.e($label).' ↗</a>';
}
if($user)require __DIR__.'/../src/workspace.php';
?>
<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="description" content="Shelter GeoMatch • Rekomendasi lokasi penempatan kerja">
<title>Shelter GeoMatch · Ruang HR</title>
<link rel="icon" href="pin.svg"><link rel="stylesheet" href="leaflet.css"><link rel="stylesheet" href="style.css?v=040">
<script defer src="leaflet.js"></script><script defer src="autocomplete.js?v=027c"></script></head>
<body class="<?=$user?'app':'login'?>">
<aside><div class="brand"><img width="34" src="pin.svg" alt="">Shelter <b>GeoMatch</b></div>
<p lang="en">Find the right place for the right people.</p>
<?php if($user):?>
<nav><?php foreach(['search'=>'Cari lokasi','bulk'=>'Impor','master'=>'Master DC/CP'] as $k=>$v):if($k==='bulk'&&!$bulk)continue;?>
<a href="?tab=<?=$k?>" <?=$tab===$k?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?=match($k){'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6','bulk'=>'M12 16V3m-6 6 6-6 6 6M3 15v6h18v-6',default=>'M3 21V9l9-6 9 6v12H3M9 21v-8h6v8'}?>"/></svg><?=$v?></a>
<?php endforeach;if(getenv("SGM_DEMO")==="1"):?><a class="portal" href="candidate.php">Simulasi kandidat</a><?php endif;?></nav>
<form method="post"><?php token('logout')?><button class="ghost">Keluar</button></form>
<?php endif;?></aside>
<main>
<header><b>RUANG HR</b><span>Beta privat · v0.4.0 RC</span></header>
<?php if($error):?><p role="alert" class="error"><?=e($error)?></p><?php endif;?>
<?php if(!$user):?>
<h1>Masuk ke ruang HR</h1>
<form method="post"><?php token('login')?>
<label>Nama pengguna<input name="username" autocomplete="username" required></label>
<label>Kata sandi<input name="password" type="password" autocomplete="current-password" required></label>
<button>Masuk →</button></form>
<?php else:?>
<?php if(getenv('SGM_DEMO')==='1'):?><strong class="demo">Simulasi · Data sintetis</strong><?php endif;?>
<h1><?=match($tab){'master'=>'Master DC/CP','bulk'=>'Impor kandidat',default=>'Cari lokasi penempatan'}?></h1>
<div class="coverage"><strong><?=$coverage['coverage']?> dari <?=$coverage['total']?> lokasi aktif terverifikasi</strong>
<?php if(!$coverage['total']||$coverage['coverage']<$coverage['total']):?> · Data belum lengkap. Hasil dapat berubah setelah verifikasi.<?php endif;?></div>
<?php if($notice):?><p role="status"><?=e($notice)?></p><?php endif;?>
<?php if($tab==='master'):require __DIR__.'/../src/master.php';
elseif($tab==='bulk'):?>
<section><h2>Unggah CSV atau XLSX</h2>
<p>Gunakan kode anonim dan koordinat pin. Maksimal 100 baris, 5 MB. Impor menggunakan jarak garis lurus saja.</p>
<a href="?tab=template">Unduh templat CSV ↓</a>
<form method="post" enctype="multipart/form-data"><?php token('bulk')?>
<label>Berkas kandidat<input name="file" type="file" accept=".csv,.xlsx" required></label>
<button>Proses berkas</button></form></section>
<?php if($results&&$role==='hr_lead'):?>
<form method="post"><?php token('export');
$payload=base64_encode(json_encode(exportRows($results),JSON_INVALID_UTF8_SUBSTITUTE));
field('payload',$payload);field('sig',hash_hmac('sha256',$payload,$_SESSION['sign']??=random_bytes(32)));?>
<button>Ekspor hasil CSV ↓</button></form>
<?php endif;else:?>
<div class="split"><section>
<h2>Domisili kandidat</h2>
<p>Khusus patokan umum. Jika aktif, Geoapify menerima teks pencarian. Hindari alamat rumah lengkap.</p>
<form method="post"><?php token('preview')?>
<label for="addressInput">Alamat, koordinat atau tautan Maps</label>
<input id="addressInput" name="location" maxlength="1500" required autocomplete="off" placeholder="Misalnya Cengkareng" aria-describedby="hint" value="<?=e(post('location'))?>">
<input type="hidden" name="source" id="locationSource"><input type="hidden" id="selectedCoordinates" name="coordinates" value="<?=$pin?e(pinText($pin)):''?>">
<div id="addressSuggestions" aria-live="polite"></div>
<div id="selectedLocation" role="status"></div>
<small id="hint">Ketik minimal 3 karakter lalu pilih saran. Untuk input manual, salin pin dalam format lintang, bujur.</small>
<button id="preview">Periksa lokasi →</button></form>
<small><a href="https://www.geoapify.com/" rel="noreferrer" target="_blank">Powered by Geoapify</a> · <a href="https://www.geonames.org/">GeoNames CC BY 4.0</a> · <a href="https://www.openstreetmap.org/copyright" rel="noreferrer" target="_blank">© OpenStreetMap contributors</a></small>
</section>
<section id="review"><h2><?=$pin?'Tinjau titik domisili':'Cara memilih lokasi'?></h2>
<?php if($pin):?>
<?php [$kind,$score]=$_SESSION['pin_meta']??[locationType('area'),null];?>
<p id="quality"><strong><?=e($kind)?></strong>
<?php if($score!==null):?> · Skor kecocokan Geoapify <?=number_format($score,2,',','')?> dari 1<?php endif;?>
<br><?=str_contains($kind,'ilayah')?'Ini titik perkiraan wilayah. Perjelas dengan nama jalan atau sesuaikan pin.':'Periksa posisi pin. Skor kecocokan tidak menunjukkan akurasi GPS.'?></p>
<?php if(!$results&&$tiles):?><small>Geser pin D atau klik peta untuk mengubah titik, lalu periksa dan konfirmasi.</small><?php endif;?>
<div id="map" data-edit="<?=!$results&&$tiles?1:0?>" data-tiles="<?=(int)$tiles?>" data-pin="<?=e(json_encode($pin))?>" data-sites="<?=e(json_encode(array_map(fn($d)=>[(float)$d['lat'],(float)$d['lon']],$results[0]['data']['rows']??[])))?>"></div>
<small id="mapInfo"><?=$tiles?'Peta jalan · OpenStreetMap':'Diagram posisi relatif · Peta jalan dinonaktifkan'?></small>
<p id="pinDisplay"><span><?=e(implode(', ',$pin))?></span> · <?php maps('https://www.google.com/maps/search/?api=1&query='.pinText($pin),'Cek pin')?></p>
<?php if(!$results):?><form method="post" id="confirmPin"><?php token('search');field('coordinates',pinText($pin));field('location',post('location'));?>
<input type="hidden" name="source" value=""><button>Konfirmasi dan cari</button></form><?php endif;?>
<?php else:?>
<ol><li>Pilih patokan di dekat domisili.</li><li>Periksa titik dan konfirmasi lokasi.</li><li>Bandingkan hingga tiga DC/CP terdekat.</li></ol>
<small>Keputusan penempatan tetap pada HR dan kandidat.</small>
<?php endif;?></section></div>
<?php endif;?>
<?php foreach($results as $result):?>
<article><h2><?=isset($result['line'])?'Baris '.$result['line'].' · ':''?><?=e($result['label'])?></h2>
<?php if(isset($result['error'])):?><p class="error"><?=e($result['error'])?></p>
<?php else:$d=$result['data'];if(!$d['rows']):?><p>Belum ada lokasi terverifikasi yang aktif dengan pin valid. Periksa master bersama HR.</p>
<?php else:?><p><?=e($d['warning'])?> · <?=$d['coverage']?> lokasi dibandingkan.</p><div class="cards">
<?php foreach($d['rows'] as $i=>$dc):?>
<section><small>✓ Terverifikasi · <?=e($dc['region'])?></small><h3><?=$i+1?>. <?=e($dc['name'])?></h3>
Jarak garis lurus <b><?=number_format($dc['straight'],1,',','.')?> km</b><br>
Estimasi jarak jalan <b><?=$dc['road']===null?'tidak tersedia':number_format($dc['road'],1,',','.').' km'?></b>
<?php if($dc['minutes']!==null):?><br>Estimasi waktu tanpa lalu lintas langsung <?=round($dc['minutes'])?> menit<?php endif;?>
<p><?php maps('https://www.google.com/maps/dir/?api=1&destination='.$dc['lat'].','.$dc['lon'],'Navigasi ke lokasi')?></p>
</section><?php endforeach;?></div><?php endif;endif;?></article>
<?php endforeach;endif;?>
</main></body></html>



