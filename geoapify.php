<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function respond(int $status, array $data): never { http_response_code($status); echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(405,['error'=>'Gunakan POST.']);
if (!isset($_SESSION['csrf']) || !is_string($_POST['csrf']??null) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) respond(403,['error'=>'Muat ulang halaman.']);
$q = $_POST['q'] ?? '';
if (!is_string($q)) respond(400,['error'=>'Alamat tidak valid.']);
$q=trim($q);
if (strlen($q)<3 || strlen($q)>200) respond(200,[]);
$key=getenv('GEOAPIFY_API_KEY');
if (!$key) respond(503,['error'=>'GEOAPIFY_API_KEY belum dikonfigurasi.']);
if (!function_exists('curl_init')) respond(503,['error'=>'Aktifkan ekstensi PHP cURL.']);
$now=microtime(true);
if ($now-($_SESSION['geo_last']??0)<0.5) respond(429,['error'=>'Tunggu sebentar, lalu coba lagi.']);
$_SESSION['geo_last']=$now;
session_write_close();
require_once __DIR__.'/engine.php';
$url='https://api.geoapify.com/v1/geocode/autocomplete?'.http_build_query(['text'=>$q,'filter'=>'countrycode:id','bias'=>'proximity:106.8456,-6.2088','lang'=>'id','limit'=>5,'format'=>'json','apiKey'=>$key]);
try {
  $data=getJson($url); $out=[];
  foreach($data['results']??[] as $r){
    $p=point($r['lat']??null,$r['lon']??null);
    if($p && is_string($r['formatted']??null)) $out[]=['address'=>$r['formatted'],'latitude'=>$p[0],'longitude'=>$p[1]];
  }
  respond(200,$out);
} catch(Throwable $e){respond(502,['error'=>'Geoapify tidak tersedia. Periksa koneksi, API key atau kuota.']);}
