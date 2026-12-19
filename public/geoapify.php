<?php
define('API',true);
require __DIR__.'/../src/auth.php';
require __DIR__.'/../engine.php';
header('Content-Type: application/json');
if($_SERVER['REQUEST_METHOD']!=='POST')stop(405,'Gunakan POST.');
$q=post('q');
if(mb_strlen($q)<3||mb_strlen($q)>200||preg_match('~https?://|^[-+\d., ]+$~i',$q))stop(400,'Gunakan nama daerah atau patokan umum.');
$key=getenv('SGM_GEO_KEY');
if(!$key)stop(503,'Geoapify belum aktif.');
$breaker=hash('sha256','geo-errors');
if(sql('SELECT hits FROM sgm_limits WHERE bucket=? AND expires>UNIX_TIMESTAMP()',[$breaker])->fetchColumn()>=3)stop(503,'Layanan dijeda. Gunakan koordinat atau coba lagi nanti.');
if(!limitHit('geo'.$ip,30,60)||!reserveCredits(1))stop(429,'Batas pencarian tercapai. Gunakan koordinat pin.');
try{
 $out=autocomplete($q,$key);
 sql('DELETE FROM sgm_limits WHERE bucket=?',[$breaker]);
 $_SESSION['quality']=array_slice($_SESSION['quality']??[],-40,null,true);
 foreach($out as $place){
  $_SESSION['quality'][hash('sha256',pinText([$place['latitude'],$place['longitude']]))]=[$place['type'],$place['confidence']];
 }
 echo json_encode($out,JSON_THROW_ON_ERROR);
}catch(Throwable $e){
 $code=$e->getCode();
 limitHit('geo-errors',3,60);
 if(in_array($code,[401,403,429]))sql('UPDATE sgm_limits SET hits=3,expires=UNIX_TIMESTAMP()+300 WHERE bucket=?',[$breaker]);
 audit('provider_'.(int)$code);
 stop(...geocodeError($code));
}
