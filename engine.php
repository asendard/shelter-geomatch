<?php
function point($a,$b): ?array { if(!is_numeric($a)||!is_numeric($b))return null; $a=(float)$a;$b=(float)$b;return is_finite($a)&&is_finite($b)&&$a>=-90&&$a<=90&&$b>=-180&&$b<=180?[$a,$b]:null; }
function inIndonesia(?array $p):bool {
 return $p && $p[0]>=-11.5 && $p[0]<=6.5 && $p[1]>=94.5 && $p[1]<=141.5;
}
function parsePoint(string $s):?array {
 $s=trim($s);
 $n='(-?\d+(?:\.\d+)?)';
 if(strlen($s)>1500)return null;
 if(!preg_match('~^'.$n.'\s*,\s*'.$n.'$~D',$s,$m)){
  if(!preg_match('~^https?://(?:(?:www\.)?google\.(?:com|co\.id)/maps[/?]|maps\.google\.(?:com|co\.id)/)~i',$s))return null;
  $s=rawurldecode($s);
  if(!preg_match('~!3d'.$n.'!4d'.$n.'(?=[!/?&#]|$)~',$s,$m)
   && !preg_match('~[?&](?:q|query|ll)='.$n.',\s*'.$n.'(?:[&#]|$)~',$s,$m))return null;
 }
 $p=point($m[1],$m[2]);
 return inIndonesia($p)?$p:null;
}

function km(array $a,array $b): float { $x=deg2rad($b[0]-$a[0]);$y=deg2rad($b[1]-$a[1]);$h=sin($x/2)**2+cos(deg2rad($a[0]))*cos(deg2rad($b[0]))*sin($y/2)**2;return 12742.0176*asin(sqrt(min(1,max(0,$h)))); }
function getJson(string $url): array { $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>4,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_USERAGENT=>'ShelterGeoMatch/0.3.0']);$s=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);if($code!==200||!is_string($s))throw new RuntimeException('Layanan lokasi tidak tersedia.',(int)$code);return json_decode($s,true,512,JSON_THROW_ON_ERROR); }
function rankDC(array $p,array $rows,array $cfg):array {
 $active=array_filter($rows,fn($r)=>($r['is_active']??1)==1);
 $all=[];
 foreach($active as $r){
  $q=point($r['lat'],$r['lon']);
  if(!$q || !$r['verified'] || !empty($r['needs_review']) || (isset($r['is_active'])&&!inIndonesia($q)))continue;
  $r['straight']=km($p,$q);
  $r['road']=$r['minutes']=null;
  $all[]=$r;
 }
 $sort=fn($field)=>fn($a,$b)=>($a[$field]<=>$b[$field]) ?: (($a['id']??0)<=>($b['id']??0));
 usort($all,$sort('straight'));
 $method='haversine';
 $warning='Jarak jalan tidak tersedia. Urutan berdasarkan jarak garis lurus.';
 if($all && $cfg['routing']){
  try{
   $coords=implode(';',array_map(fn($q)=>$q[1].','.$q[0],array_merge([$p],array_map(fn($r)=>[$r['lat'],$r['lon']],$all))));
   $url=$cfg['routing'].'/table/v1/driving/'.$coords.'?sources=0&destinations='.implode(';',range(1,count($all))).'&annotations=distance,duration';
   $data=($cfg['fetch']??'getJson')($url);
   if(($data['code']??'')!=='Ok')throw new RuntimeException();
   $routed=[];
   foreach($all as $i=>$r){
    $m=$data['distances'][0][$i]??null;
    $t=$data['durations'][0][$i]??null;
    foreach([$m,$t] as $v)if(!is_numeric($v)||!is_finite((float)$v)||$v<0)throw new RuntimeException();
    $r['road']=$m/1000;
    $r['minutes']=$t/60;
    $routed[]=$r;
   }
   usort($routed,$sort('road'));
   $all=$routed;
   $method='osrm';
   $warning='Urutan berdasarkan jarak jalan. Estimasi waktu tanpa lalu lintas langsung.';
  }catch(Throwable){$warning='Rute gagal atau tidak lengkap. Hanya jarak garis lurus yang digunakan.';}
 }
 return ['method'=>$method,'warning'=>$warning,'rows'=>array_slice($all,0,3),'coverage'=>count($all),'total'=>count($active)];
}
function suggestions(array $data):array{
 if(!is_array($data['results']??null))throw new RuntimeException();
 $out=[];
 foreach($data['results'] as $r){
  $p=point($r['lat']??null,$r['lon']??null);
  if(inIndonesia($p)&&is_string($r['formatted']??null))$out[]=['address'=>$r['formatted'],'latitude'=>$p[0],'longitude'=>$p[1]];
 }
 return array_slice($out,0,5);
}

