<?php
define('API',true);
require '../src/auth.php';
require '../engine.php';
header('Content-Type: application/json');
if($_SERVER['REQUEST_METHOD']!=='POST')stop(405,'Gunakan POST.');
$q=post('q');
if(mb_strlen($q)<3||mb_strlen($q)>200||preg_match('~https?://|^[-+\d., ]+$~i',$q))stop(400,'Gunakan nama daerah atau patokan umum.');
$key=getenv('GEOAPIFY_API_KEY');
if(!$key)stop(503,'Pencarian alamat belum dikonfigurasi. Gunakan koordinat pin.');
$breaker=hash('sha256','geo-errors');
if(sql('SELECT hits FROM sgm_limits WHERE bucket=? AND expires>UNIX_TIMESTAMP()',[$breaker])->fetchColumn()>=3)stop(503,'Layanan dijeda. Gunakan koordinat atau coba lagi nanti.');
if(!limitHit('geo'.$ip,30,60)||!limitHit('global',4,1)||!limitHit('day'.date('Ymd'),$cfg['budget'],86400))stop(429,'Batas pencarian tercapai. Gunakan koordinat pin.');
session_write_close();
$url='https://api.geoapify.com/v1/geocode/autocomplete?'.http_build_query(['text'=>$q,'filter'=>'countrycode:id','bias'=>'proximity:106.8456,-6.2088','lang'=>'id','limit'=>5,'format'=>'json','apiKey'=>$key]);
try{
 $out=suggestions(getJson($url));
 sql('DELETE FROM sgm_limits WHERE bucket=?',[$breaker]);
 echo json_encode($out,JSON_THROW_ON_ERROR);
}catch(Throwable $e){
 $code=$e->getCode();
 limitHit('geo-errors',3,60);
 if(in_array($code,[401,403,429]))sql('UPDATE sgm_limits SET hits=3,expires=UNIX_TIMESTAMP()+300 WHERE bucket=?',[$breaker]);
 audit('provider_'.(int)$code);
 stop(502,match($code){401,403=>'Layanan lokasi belum dikonfigurasi.',429=>'Kuota layanan terbatas. Gunakan koordinat.',default=>'Layanan lokasi tidak tersedia. Gunakan koordinat.'});
}
