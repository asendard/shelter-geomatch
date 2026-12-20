<?php
function getJson(string $url,?array $body=null): array {
    $ch=curl_init($url);
    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>7, CURLOPT_CONNECTTIMEOUT=>3,
        CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,
        CURLOPT_USERAGENT=>'ShelterGeoMatch/1.0.1'
    ]);
    if($body!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_HTTPHEADER=>["Content-Type: application/json"],CURLOPT_POSTFIELDS=>json_encode($body,JSON_THROW_ON_ERROR)]);
    $body=curl_exec($ch);
    $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
    if($status!==200 || !is_string($body))throw new RuntimeException('Provider gagal.',is_string($body)?(int)$status:0);
    return json_decode($body,true,64,JSON_THROW_ON_ERROR);
}

function autocomplete(string $query,string $key,?callable $fetch=null):array {
    $url='https://api.geoapify.com/v1/geocode/autocomplete?'.http_build_query([
        'text'=>preg_match('/^pasar\s+rebo(?:,?\s+jakarta(?:\s+timur)?)?$/i',trim($query))?'Kecamatan Pasar Rebo, Jakarta Timur':$query,'filter'=>'countrycode:id','bias'=>'proximity:106.8456,-6.2088','limit'=>12,
        'lang'=>'id','format'=>'json','apiKey'=>$key
    ]);
    return suggestions(($fetch ?? 'getJson')($url),$query);
}

function geocodeError(int $code):array {
    return match($code){
        401,403=>[503,'Layanan lokasi belum dikonfigurasi. Gunakan koordinat.'],
        429=>[429,'Kuota layanan terbatas. Gunakan koordinat.'],
        default=>[502,'Layanan lokasi tidak tersedia. Gunakan koordinat.']
    };
}


function matrixTable(array $origin,array $targets,string $key,?callable $fetch=null):array{
 $body=[
  'mode'=>'motorcycle', 'traffic'=>'free_flow',
  'sources'=>[['location'=>[$origin[1],$origin[0]]]],
  'targets'=>array_map(fn($r)=>['location'=>[(float)$r['lon'],(float)$r['lat']]],$targets)
 ];
 $data=($fetch??'getJson')('https://api.geoapify.com/v1/routematrix?apiKey='.rawurlencode($key),$body);
 $cells=$data['sources_to_targets'][0]??[];
 if(count($cells)!==count($targets))throw new RuntimeException();
 $distances=$durations=[];
 foreach($cells as $i=>$cell){
  $index=$cell['target_index']??$i;
  if(($cell['source_index']??0)!==0||!is_int($index)||!isset($targets[$index])||isset($distances[$index])||!is_numeric($cell['distance']??null)||!is_numeric($cell['time']??null)
    ||$cell['distance']<0||$cell['time']<0)throw new RuntimeException();
  $distances[$index]=$cell['distance'];
  $durations[$index]=$cell['time'];
 }
 ksort($distances);ksort($durations);
 return ['code'=>'Ok','distances'=>[$distances],'durations'=>[$durations]];
}
