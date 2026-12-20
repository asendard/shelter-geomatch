<?php
function point($a,$b): ?array { if(!is_numeric($a)||!is_numeric($b))return null; $a=(float)$a;$b=(float)$b;return is_finite($a)&&is_finite($b)&&$a>=-90&&$a<=90&&$b>=-180&&$b<=180?[$a,$b]:null; }
function inIndonesia(?array $p):bool {
 return $p && $p[0]>=-11.5 && $p[0]<=6.5 && $p[1]>=94.5 && $p[1]<=141.5;
}
function pinText(array $p):string { return implode(",",array_map(fn($v)=>json_encode($v,JSON_THROW_ON_ERROR),$p)); }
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
require_once __DIR__.'/src/provider.php';

function officialPin(array $row):bool {
    return (int)($row['is_active']??1)===1 && (int)($row['verified']??0)===1
        && empty($row['needs_review']) && inIndonesia(point($row['lat']??null,$row['lon']??null));
}

function locationGroups(array $rows,array $drafts=[]):array {
    $groups=['official'=>[], 'preview'=>[], 'missing'=>[], 'total'=>0];
    foreach($rows as $row){
        if((int)($row['is_active']??1)!==1)continue;
        $groups['total']++;
        if(officialPin($row)){
            $groups['official'][]=$row;
            continue;
        }
        $pin=point($row['lat']??null,$row['lon']??null);
        if(!inIndonesia($pin)){
            $draft=$drafts[$row['name']??'']??null;
            if(($row['maps_url']??'')!=='' && ($draft['url']??null)===$row['maps_url']){
                $pin=point($draft['point'][0]??null,$draft['point'][1]??null);
            }
        }
        if(!inIndonesia($pin)){
            $groups['missing'][]=$row;
            continue;
        }
        [$row['lat'],$row['lon']]=$pin;
        $row['provisional']=true;
        $groups['preview'][]=$row;
    }
    return $groups;
}

function proximity(float $distance,array $limits=[]):string {
    $defaults=[3,5,8,12,20];
    if(count($limits)!==5)$limits=$defaults;
    foreach($limits as $i=>$v){
        if(!is_numeric($v)||!is_finite((float)$v)||$v<=($limits[$i-1]??0)){
            $limits=$defaults;
            break;
        }
    }
    $labels=['Sangat dekat','Dekat','Cukup dekat','Cukup jauh','Jauh'];
    foreach($limits as $i=>$bound)if($distance<=$bound)return $labels[$i];
    return 'Sangat jauh';
}

// Batch exports and simulation always take the verified-only path.
function rankDC(array $p,array $rows,array $cfg):array {
    return rankGroups($p,locationGroups($rows),$cfg,false);
}

function rankGroups(array $p,array $groups,array $cfg,bool $includePreview):array {
 $all=$groups['official'];
 if($includePreview)$all=array_merge($all,$groups['preview']);
 foreach($all as &$r){
  $r['straight']=km($p,[$r['lat'],$r['lon']]);
  $r['road']=$r['minutes']=null;
 }
 unset($r);
 $sort=fn($field)=>fn($a,$b)=>($a[$field]<=>$b[$field]) ?: (($a['id']??0)<=>($b['id']??0));
 usort($all,$sort('straight'));
 $method='haversine';
 $warning='Jarak jalan tidak tersedia. Urutan berdasarkan jarak garis lurus.';
 $requested=$cfg['sort']??'road';
 if($requested==='straight')$warning='Urutan dan batas jarak berdasarkan garis lurus. Rute tidak diminta.';
 elseif($all && $cfg['routing']){
  try{
   if($cfg["routing"]==="geoapify")$data=useMatrix($p,$all);else{
   $coords=implode(';',array_map(fn($q)=>$q[1].','.$q[0],array_merge([$p],array_map(fn($r)=>[$r['lat'],$r['lon']],$all))));
   $url=$cfg['routing'].'/table/v1/driving/'.$coords.'?sources=0&destinations='.implode(';',range(1,count($all))).'&annotations=distance,duration';
   $data=($cfg['fetch']??'getJson')($url);
   }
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
   usort($routed,$sort($requested==='minutes'?'minutes':'road'));
   $all=$routed;
   $method=$cfg["routing"]==="geoapify"?"geoapify":"osrm";
   $profile=$method==='geoapify'?'motor':'mobil';
   $basis=$requested==='minutes'?'waktu tercepat':'jarak jalan';
   $warning="Urutan berdasarkan $basis ($profile) untuk seluruh lokasi layak. Estimasi waktu tanpa lalu lintas langsung.";
  }catch(Throwable $e){
   $reason=match($e->getCode()){
    429=>'Batas permintaan atau anggaran rute tercapai.',
    401,403=>'Penyedia menolak akses rute.',
    422=>'Rute di luar cakupan penyedia.',
    default=>'Rute gagal atau tidak lengkap.'
   };
   $warning=$reason.' Hanya jarak garis lurus yang digunakan.';}
 }
 // Split only after routing the entire set. A partial matrix invalidates the whole ranking.
 $limit=$cfg['recommendations']??3;
 $radius=$cfg['radius']??null;
 $straight=$method==='haversine';
 $minutes=$requested==='minutes'?($cfg['max_minutes']??null):null;
 if($straight&&$requested!=='straight'){
    if($radius)$warning.=' Batas km memakai garis lurus.';
    if($minutes)$warning.=' Batas menit tidak dapat diperiksa dan tidak diterapkan.';
 }
 $result=['sort'=>$straight?'straight':$requested,'method'=>$method,'warning'=>$warning,'rows'=>[],'preview'=>[],
          'coverage'=>count($groups['official']),'total'=>$groups['total']];
 foreach($all as $r){
    if(is_numeric($radius)&&$radius>0&&($r['road']??$r['straight'])>(float)$radius)continue;
    if(!$straight&&$minutes&&$r['minutes']>(float)$minutes)continue;
    $key=empty($r['provisional'])?'rows':'preview';
    if($limit!=='all' && count($result[$key])>=max(1,min(10,(int)$limit)))continue;
    $r['closeness']=proximity($r['road']??$r['straight'],$cfg['thresholds']??[]);
    $result[$key][]=$r;
 }
 return $result;
}
function locationType(string $type):string{
 return match($type){
  'building'=>'Bangunan','street'=>'Jalan','amenity'=>'Tempat umum','manual'=>'Pin manual',
  'adjusted'=>'Pin disesuaikan di peta','local'=>'Perkiraan wilayah GeoNames',
  default=>'Wilayah atau lokasi umum (perkiraan)'
 };
}
function confidence($v):?float{
 return is_numeric($v)&&$v>=0&&$v<=1?(float)$v:null;
}
function suggestions(array $data,string $query=''):array{
 if(!is_array($data['results']??null))throw new RuntimeException();
 $out=[];
 foreach($data['results'] as $r){
  $p=point($r['lat']??null,$r['lon']??null);
  if(!inIndonesia($p)||!is_string($r['formatted']??null))continue;
  $address=$r['formatted'];
  foreach(['name','district','city','county','state'] as $field){
   $part=$r[$field]??'';
   if($part && stripos($address,$part)===false)$address=$part.', '.$address;
  }
  $out[]=['address'=>$address,'latitude'=>$p[0],'longitude'=>$p[1],
    'type'=>locationType($r['result_type']??''),
    'confidence'=>confidence($r['rank']['confidence']??null)];
 }
 // Retain provider order within each geographic preference. Never filter out other regions.
 $priority=static function($place)use($query){
    $address=$place['address'];
    $area=$place['type']===locationType('area');
    if($area && preg_match('/^pasar\s+rebo(?:,?\s+jakarta(?:\s+timur)?)?$/i',trim($query))
        && preg_match('/Jakarta Timur|East Jakarta/i',$address) && stripos($address,'Pasar Rebo')!==false)return -1;
    $exact=$query!==''&&preg_match('/(?:^|,\s*)(?:Kecamatan\s+)?'.preg_quote(trim($query),'/').'(?:,|$)/iu',$address);
    $region=preg_match('/Jakarta/i',$address)?0:(preg_match('/Bogor|Depok|Tangerang|Bekasi/i',$address)?4:8);
    return $region+($area&&$exact?0:($exact?1:2));
 };
 usort($out,fn($a,$b)=>$priority($a)<=>$priority($b));
 return array_slice($out,0,6);
}
