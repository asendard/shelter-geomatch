<?php
function roleOptions($selected='hr_staff'){?>
<label>Peran<select name="role"><?php foreach(ROLES as $key=>$label):?>
<option value="<?=$key?>" <?=$key===$selected?'selected':''?>><?=$label?></option>
<?php endforeach;?></select></label><?php }
?>
<h1>Administrasi</h1>
<?php if($issued):?><section><b>Kode privat sekali pakai</b><p id="issued"><?=e($issued)?></p><a href="?tab=admin">Tutup kode</a></section><?php endif;?>
<div class="split">
<section><h2>Pengguna</h2>
<details><summary>Undang pengguna</summary>
<form method="post"><?php token('admin_invite')?>
<label>Nama pengguna<input name="name" pattern="[A-Za-z0-9_.\-]{3,64}" required></label>
<?php roleOptions()?>
<button>Siapkan undangan</button></form></details>
<?php foreach($accounts as $a):?>
<details data-user="<?=e($a['username'])?>"><summary><?=e($a['username'].' · '.ROLES[$a['role']])?> · <?=$a['pending']?'Menunggu aktivasi':($a['active']?'Aktif':'Nonaktif')?></summary>
<?php if($a['id']===$user['id']):?><a href="?tab=account">Ubah kata sandi saya</a>
<?php else:?>
<form method="post"><?php token('admin_update');field('id',$a['id']);roleOptions($a['role'])?>
<label>Email terverifikasi (opsional)<input type="email" name="email" maxlength="254" value="<?=e($a['email'])?>"></label>
<?php if(!$a['pending']):?><label><input type="checkbox" name="active" <?=$a['active']?'checked':''?>> Aktif</label><?php endif;?>
<label><input type="checkbox" name="confirmed" required> Identitas, email dan peran sudah diperiksa</label>
<button>Simpan dan cabut sesi lama</button></form>
<?php if($a['pending']||$a['active']):?>
<form method="post"><?php token('admin_code');field('id',$a['id'])?>
<label><input type="checkbox" name="confirmed" required> Identitas pemilik dan hak akses sudah disahkan</label>
<button>Buat kode <?=$a['pending']?'aktivasi':'pemulihan'?></button></form>
<?php endif;endif;?></details>
<?php endforeach;?></section>
<section><h2>Klien</h2>
<?php foreach($clients as $c):?>
<details><summary><?=e($c['name'])?> · <?=$c['active']?'Aktif':'Nonaktif'?></summary>
<a href="?tab=master&amp;client=<?=$c['id']?>">Kelola master</a>
<form method="post"><?php token('admin_client');field('id',$c['id'])?>
<label>Nama klien<input name="name" required value="<?=e($c['name'])?>" maxlength="100"></label>
<label><input type="checkbox" name="active" <?=$c['active']?'checked':''?>> Aktif untuk HR</label>
<button>Simpan klien</button></form></details>
<?php endforeach;?>
<p><a href="health.php">Periksa sistem dan sisa anggaran API</a></p></section>
</div>
<section><h2>Riwayat akses dan perubahan</h2><small>60 kejadian terbaru</small>
<?php foreach($events as $event):?>
<p><?=e($event['created_at'].' · '.($event['username']??'Sistem').' · '.$event['event'])?>
<?php foreach(['target_user'=>'pengguna','client_id'=>'klien','dc_id'=>'lokasi'] as $field=>$label)if($event[$field])echo ' · '.$label.' #'.(int)$event[$field];?></p>
<?php endforeach;?></section>
