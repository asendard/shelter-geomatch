<?php
function distanceKm($distance):string{
    return $distance>0 && $distance<0.05?'<0,1 km':number_format($distance,1,',','.').' km';
}
function directionUrl($dc):string {
    return 'https://www.google.com/maps/dir/?api=1&destination='.$dc['lat'].','.$dc['lon'];
}
foreach($results as $result):?>
<article class="result">
<?php if(isset($result['line'])):?><h2>Baris <?=$result['line']?> · <?=e($result['label'])?></h2><?php endif;?>
<?php if(isset($result['error'])):?><p class="error"><?=e($result['error'])?></p>
<?php else:
$d=$result['data'];
$straight=$d['method']==='haversine';
$mode=$d['method']==='geoapify'?'motor':'mobil';
if(!$d['rows']&&!$d['preview']):?>
<p class="method"><?=e($d['warning'])?></p>
<p><?=($radius!==''||$maxMinutes!=='')&&$pin?'Tidak ada lokasi dalam radius atau batas waktu ini. Perbesar atau kosongkan batas.':'Belum ada lokasi aktif dengan pin '.($pin?'valid':'terverifikasi').'. Periksa master bersama HR.'?></p>
<?php else:?>
<p class="method"><?=e($d['warning'])?></p>
<?php foreach(['rows'=>'Rekomendasi resmi','preview'=>'Perkiraan — belum terverifikasi'] as $key=>$title):
if(!$d[$key])continue;
$draft=$key==='preview';$message=[];?>
<h2><?=$title?></h2>
<?php if($draft):?><small>Hanya untuk peninjauan internal. HR perlu memeriksa pin sebelum penempatan.</small><?php endif;?>
<div class="cards <?=$key?>">
<?php foreach($d[$key] as $i=>$dc):
$distance=distanceKm($dc['road']??$dc['straight']);
$eta=$straight?'':ceil($dc['minutes']).' menit';
$basis=$straight?'garis lurus':'jalan '.$mode;
if(!$draft)$message[]=($i+1).'. '.$dc['name'].' · '.$dc['region'].' · '.$distance.' '.$basis.
    ($straight?'':' · estimasi '.$eta)."\n".directionUrl($dc);?>
<section>
<small><?=$draft?'Belum terverifikasi':'✓ Terverifikasi'?> · <?=e($dc['region'])?></small>
<h3><?=$i+1?>. <?=e($dc['name'])?></h3>
<b class="distance"><?=e($distance)?></b> <?=$basis?>
<small class="label"><?=e($dc['closeness'])?><?=$straight?' · garis lurus':''?></small>
<?php if($straight):?><small><?=$order==='straight'||!$pin?'Tanpa estimasi rute':'Jarak jalan dan waktu tidak tersedia'?></small>
<?php else:?><b>Estimasi <?=$eta?></b> · <?=e(distanceKm($dc['straight']))?> garis lurus<?php endif;?>
<div><?php maps(directionUrl($dc),'Navigasi Maps')?></div>
</section><?php endforeach;?></div>
<?php if(!$draft&&$pin):?>
<div id="copy"><label>Nama kandidat (opsional, hanya untuk pesan)<input id="recipient" autocomplete="off" maxlength="80"></label>
<button type="button" id="whatsapp">Salin pesan WhatsApp</button>
<textarea id="waText" readonly hidden aria-label="Pesan untuk disalin"><?=e('Pilihan lokasi '.$client['name'].($straight?' berdasarkan jarak garis lurus':' berdasarkan estimasi perjalanan tanpa lalu lintas langsung')."\n".implode("\n\n",$message))?></textarea>
<small id="copyStatus" role="status"></small></div>
<?php endif;endforeach;endif;endif;?></article>
<?php endforeach;?>
