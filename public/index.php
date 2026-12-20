<?php
require __DIR__.'/../src/auth.php';
require __DIR__.'/../engine.php';
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function field($key,$val){echo '<input type="hidden" name="'.e($key).'" value="'.e($val).'">';}
function token($action){global $csrf,$clientId;if(isset($clientId))field('client',$clientId);field('csrf',$csrf);field('action',$action);}
function maps($url,$label='Buka Google Maps'){
 if(preg_match('~^https://(?:maps\.app\.goo\.gl|goo\.gl|maps\.google\.com|www\.google\.com)/~i',$url))
 echo '<a target="_blank" rel="noopener noreferrer" href="'.e($url).'">'.e($label).' ↗</a>';
}
if($user){
 if($tab==='admin')require __DIR__.'/../src/admin.php';
 elseif($tab!=='account'){
    if(!in_array($tab,['search','master','bulk','template'],true))stop(404,'Halaman tidak ditemukan.');
    require __DIR__.'/../src/workspace.php';
 }
}
$clientParam=isset($client)&&$client['active']?'&amp;client='.$clientId:'';
?>
<!doctype html>
<html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><meta name="description" content="Shelter GeoMatch • Rekomendasi lokasi penempatan kerja">
<title>Shelter GeoMatch · Ruang HR</title>
<link rel="icon" href="pin.svg"><link rel="stylesheet" href="leaflet.css"><link rel="stylesheet" href="style.css?v=101">
<script defer src="leaflet.js"></script><script defer src="autocomplete.js?v=101"></script></head>
<body class="<?=$user?'app':'login'?>">
<aside><div class="brand"><img width="34" src="pin.svg" alt="">Shelter <b>GeoMatch</b></div>
<p lang="en">Find the right place for the right people.</p>
<?php if($user):?>
<nav><?php foreach(['search'=>'Cari lokasi','bulk'=>'Impor','master'=>'Master DC/CP'] as $k=>$v):if($k==='bulk'&&!$bulk)continue;?>
<a href="?tab=<?=$k.$clientParam?>" <?=$tab===$k?'aria-current="page"':''?>><svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?=match($k){'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0M15 15l6 6','bulk'=>'M12 16V3m-6 6 6-6 6 6M3 15v6h18v-6',default=>'M3 21V9l9-6 9 6v12H3M9 21v-8h6v8'}?>"/></svg><?=$v?></a>
<?php endforeach;?>
<?php if($admin):?><a href="?tab=admin" <?=$tab==='admin'?'aria-current="page"':''?>>Administrasi</a><?php endif;?>
<a href="?tab=account" <?=$tab==='account'?'aria-current="page"':''?>>Akun</a>
<?php if(getenv("SGM_DEMO")==="1"):?><a class="portal" href="candidate.php">Simulasi kandidat</a><?php endif;?></nav>
<form method="post"><?php token('logout')?><button class="ghost">Keluar</button></form>
<?php endif;?></aside>
<main>
<header><b><?=getenv('SGM_DEMO')==='1'?'SIMULASI IT':'OPERASIONAL'?></b><span><?=$user?e(ROLES[$role]):'Shelter GeoMatch'?> · v1.0.1</span></header>
<?php if($notice):?><p role="status"><?=e($notice)?></p><?php endif;?>
<?php if($error):?><p role="alert" class="error"><?=e($error)?></p><?php endif;?>
<?php if(!$user||$tab==='account'):require __DIR__.'/../src/password-view.php';
elseif($tab==='admin'):require __DIR__.'/../src/admin-view.php';
else:?>
<h1><?=match($tab){'master'=>'Master DC/CP','bulk'=>'Impor kandidat',default=>'Cari lokasi penempatan'}?></h1>
<form method="get" class="client"><?php field('tab',$tab)?>
<label>Klien<select name="client"><?php foreach($available as $c):?>
<option value="<?=$c['id']?>" <?=$c['id']==$clientId?'selected':''?>><?=e($c['name'])?><?=$c['active']?'':' · Nonaktif'?></option>
<?php endforeach;?></select></label>
<?php if(count($available)>1):?><button>Pilih klien</button><?php endif;?></form>
<div class="coverage"><strong><?=count($groups['official'])?> dari <?=$groups['total']?> lokasi aktif terverifikasi</strong>
<?php if($groups['preview']):?> · <?=count($groups['preview'])?> pin usulan untuk tinjauan internal<?php endif;?>
<?php if($groups['missing']):?> · <?=count($groups['missing'])?> tanpa pin valid dikecualikan<?php endif;?></div>
<?php if($tab==='master'):require __DIR__.'/../src/master.php';
elseif($tab==='bulk'):?>
<section><h2>Unggah CSV atau XLSX</h2>
<p>Gunakan kode anonim dan koordinat pin. Maksimal 100 baris, 5 MB. Impor menggunakan jarak garis lurus saja.</p>
<a href="?tab=template<?=$clientParam?>">Unduh templat CSV ↓</a>
<form method="post" enctype="multipart/form-data"><?php token('bulk')?>
<label>Berkas kandidat<input name="file" type="file" accept=".csv,.xlsx" required></label>
<button>Proses berkas</button></form></section>
<?php if($results&&$role==='hr_lead'):?>
<form method="post"><?php token('export');
$payload=base64_encode(json_encode(exportRows($results),JSON_INVALID_UTF8_SUBSTITUTE));
field('payload',$payload);field('sig',hash_hmac('sha256',$clientId.'|'.$payload,$_SESSION['sign']??=random_bytes(32)));?>
<button>Ekspor hasil CSV ↓</button></form>
<?php endif;
else:require __DIR__.'/../src/search-view.php';
endif;
require __DIR__.'/../src/results-view.php';
endif;?>
</main></body></html>
