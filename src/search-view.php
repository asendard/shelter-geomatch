<div class="split search"><section>
<form method="post" id="search"><?php token('search')?>
<label for="addressInput">Domisili kandidat</label>
<input id="addressInput" name="location" maxlength="1500" required autocomplete="off" placeholder="Ketik wilayah atau patokan" aria-controls="addressSuggestions" aria-describedby="hint" value="<?=e(post('location'))?>">
<input type="hidden" name="source" id="locationSource" value="<?=e(post('source'))?>">
<input type="hidden" id="selectedCoordinates" name="coordinates" value="<?=$pin?e(pinText($pin)):''?>">
<div id="addressSuggestions" aria-live="polite"></div>
<div id="selectedLocation" role="status"></div>
<small id="hint">Ketik minimal 3 huruf, lalu pilih saran. Bisa juga tempel koordinat atau tautan pin Google Maps.</small>
<div class="options">
<label>Jumlah hasil<select name="count"><?php foreach(['1','3','5','10','all'] as $n):?>
<option value="<?=$n?>" <?=$n===$count?'selected':''?>><?=$n==='all'?'Semua':$n?></option>
<?php endforeach;?></select></label>
<label>Jarak maks. (km)<input type="number" min="0.01" step="any" max="5000" name="radius" value="<?=e($radius)?>" placeholder="Tanpa batas"></label>
</div>
<label>Urutkan menurut<select name="sort">
<?php foreach(['road'=>'Jarak motor terdekat','minutes'=>'Waktu motor tercepat','straight'=>'Jarak garis lurus'] as $value=>$label):?>
<option value="<?=$value?>" <?=$order===$value?'selected':''?>><?=$label?></option>
<?php endforeach;?></select></label>
<label id="minuteFilter" <?=$order==='minutes'?'':'hidden'?>>Waktu maks. (menit)
<input type="number" min="1" max="10080" name="max_minutes" value="<?=e($maxMinutes)?>" placeholder="Tanpa batas"></label>
<small>Batas km mengikuti jarak jalan untuk motor dan jarak garis lurus untuk pilihan lainnya.</small>
<button id="preview">Cari rekomendasi →</button>
</form>
<small>Gunakan patokan umum. Teks dan titik rute dapat dikirim ke Geoapify. Hindari data pribadi.</small>
<small><a href="https://www.geoapify.com/" rel="noreferrer" target="_blank">Powered by Geoapify</a> · <a href="https://www.geonames.org/">GeoNames CC BY 4.0</a> · <a href="https://www.openstreetmap.org/copyright" rel="noreferrer" target="_blank">© OpenStreetMap contributors</a></small>
</section>
<?php if($pin):?>
<section id="review">
<?php [$kind,$score]=$meta;
$official=$results[0]['data']['rows']??[];
$shown=$official?:($results[0]['data']['preview']??[]);?>
<h2><?=e(post('location')?:'Titik domisili')?></h2>
<small id="quality"><?=e($kind)?><?=$score!==null?' · Kecocokan '.number_format($score,2,',','').' dari 1':''?>. Geser pin D atau ketuk peta untuk menyesuaikan.</small>
<div id="map" data-edit="1" data-tiles="<?=(int)$tiles?>" data-pin="<?=e(json_encode($pin))?>" data-sites="<?=e(json_encode(array_map(fn($d)=>[(float)$d['lat'],(float)$d['lon']],$shown)))?>"></div>
<small id="mapInfo"><?=$tiles?'OpenStreetMap':'Diagram posisi relatif'?><?=$shown?($official?' · Lokasi resmi':' · Pin usulan'):''?></small>
<small id="pinDisplay"><span><?=e(pinText($pin))?></span> · <?php maps('https://www.google.com/maps/search/?api=1&query='.pinText($pin),'Cek pin')?></small>
</section>
<?php else:?>
<section id="review"><h2>Cari DC/CP terdekat</h2>
<ol><li>Pilih patokan di dekat domisili.</li><li>Bandingkan jarak dan waktu perjalanan.</li><li>Bagikan hanya hasil terverifikasi.</li></ol>
<small>Jika lokasi masih berupa wilayah, geser pin ke titik yang sesuai.</small></section>
<?php endif;?></div>
