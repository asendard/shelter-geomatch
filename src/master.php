<section>
<label>Cari nama atau wilayah<input id="filter" type="search"></label>
<label>Status<select id="state"><option value="">Semua</option><option value="pending">Belum diverifikasi</option><option value="ok">Terverifikasi</option><option value="off">Nonaktif</option></select></label>
<?php foreach($rows as $r):?>
<details data-status="<?=$r['is_active']?($r['verified']?'ok':'pending'):'off'?>">
<summary><?=e($r['name'].' · '.$r['region'])?> — <?=$r['is_active']?'':'Nonaktif · '?><?=$r['verified']?'✓ Terverifikasi':($r['needs_review']?'Perlu ditinjau':'Belum diverifikasi')?></summary>
<?php maps($r['maps_url'],'Periksa sumber pin')?>
<form method="post"><?php token('save');field('id',$r['id']);field('revision',$r['revision']);?>
<fieldset <?=$edit?'':'disabled'?>>
<div class="split"><?php foreach(['lat'=>'Lintang','lon'=>'Bujur'] as $key=>$label):?>
<label><?=$label?><input name="<?=$key?>" type="number" step="any" value="<?=e($r[$key])?>"></label><?php endforeach;?></div>
<label>Bukti verifikasi<input name="note" maxlength="250" value="<?=e($r['verification_note'])?>"></label>
<label><input type="checkbox" name="active" <?=$r['is_active']?'checked':''?>> Aktif</label>
<label><input type="checkbox" name="verified" <?=$r['verified']?'checked':''?>> Pin sudah diperiksa dengan bukti HR</label>
<?php if($edit):?><button>Simpan perubahan</button><?php endif;?></fieldset></form></details>
<?php endforeach;?></section>
