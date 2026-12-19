<section>
<?php if($edit):?>
<details class="new-site"><summary>Tambah lokasi untuk <?=e($client['name'])?></summary>
<form method="post"><?php token('create')?>
<label>Nama DC/CP<input name="name" maxlength="150" required></label>
<label>Wilayah<input name="region" maxlength="80" required></label>
<label>Tautan Google Maps asli<input name="url" type="url" maxlength="500" required></label>
<button>Tambah tanpa verifikasi</button></form></details>
<?php endif;?>
<?php if($drafts):?><p>Pin dari tautan asli hanya usulan. Gunakan filter Belum diverifikasi untuk meninjau daftar. Cocokkan nama tempat dan bukti HR sebelum menyimpan. Pin tersimpan tidak diganti otomatis.</p><?php endif;?>

<label>Cari nama atau wilayah<input id="filter" type="search"></label>
<label>Status<select id="state"><option value="">Semua</option><option value="pending">Belum diverifikasi</option><option value="ok">Terverifikasi</option><option value="off">Nonaktif</option></select></label>
<?php foreach($rows as $r):$valid=officialPin($r);?>
<details data-status="<?=$r['is_active']?($valid?'ok':'pending'):'off'?>">
<summary><?=e($r['name'].' · '.$r['region'])?> — <?=$r['is_active']?'':'Nonaktif · '?><?=$valid?'✓ Terverifikasi':($r['needs_review']?'Perlu ditinjau':'Belum diverifikasi')?></summary>
<?php maps($r['maps_url'],'Periksa sumber pin')?>
<?php
$draft=$drafts[$r['name']]??null;
$proposal=($draft['url']??null)===$r['maps_url']?($draft['point']??null):null;
if(is_array($proposal) && inIndonesia(point($proposal[0]??null,$proposal[1]??null)) && !$valid):?>
<p>Pin usulan · <?=e($draft['checked'])?><br><?=e($draft['label']?:'Nama tempat belum diketahui')?> · <?=e($draft['source']??'Pin eksplisit dari tautan asli')?><br>
<?=e(implode(', ',$proposal))?> · <?php maps('https://www.google.com/maps/search/?api=1&query='.implode(',',$proposal),'Tinjau pin')?></p>
<?php if($edit):?><button type="button" class="apply-pin" data-pin="<?=e(json_encode($proposal))?>">Salin pin ke formulir</button><?php endif;?>
<?php elseif(!$valid&&!$r['lat']):?><p>Perlu pin manual dari sumber HR.</p><?php endif;?>
<form method="post"><?php token('save');field('id',$r['id']);field('revision',$r['revision']);?>
<fieldset <?=$edit?'':'disabled'?>>
<div class="split"><?php foreach(['lat'=>'Lintang','lon'=>'Bujur'] as $key=>$label):?>
<label><?=$label?><input name="<?=$key?>" type="number" step="any" value="<?=e($r[$key])?>"></label><?php endforeach;?></div>
<a class="preview-pin" hidden target="_blank" rel="noopener noreferrer">Pratinjau pin di Maps ↗</a><label>Sumber dan bukti verifikasi HR<input name="note" maxlength="250" value="<?=e($r['verification_note'])?>"></label>
<label><input type="checkbox" name="active" <?=$r['is_active']?'checked':''?>> Aktif</label>
<label><input type="checkbox" name="verified" <?=$valid?'checked':''?>> Pin sudah diperiksa dengan bukti HR</label>
<?php if($edit):?><button>Simpan perubahan</button><?php endif;?></fieldset></form></details>
<?php endforeach;?></section>
