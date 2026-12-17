<?php
function getJson(string $url): array {
    $ch=curl_init($url);
    curl_setopt_array($ch,[
        CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>4, CURLOPT_CONNECTTIMEOUT=>3,
        CURLOPT_FOLLOWLOCATION=>false, CURLOPT_PROTOCOLS=>CURLPROTO_HTTP|CURLPROTO_HTTPS,
        CURLOPT_USERAGENT=>'ShelterGeoMatch/0.4.0'
    ]);
    $body=curl_exec($ch);
    $status=curl_getinfo($ch,CURLINFO_HTTP_CODE);
    if($status!==200 || !is_string($body))throw new RuntimeException('Provider gagal.',(int)$status);
    return json_decode($body,true,64,JSON_THROW_ON_ERROR);
}

function autocomplete(string $query,string $key,?callable $fetch=null):array {
    $url='https://api.geoapify.com/v1/geocode/autocomplete?'.http_build_query([
        'text'=>$query,'filter'=>'countrycode:id','bias'=>'proximity:106.8456,-6.2088',
        'lang'=>'id','limit'=>5,'format'=>'json','apiKey'=>$key
    ]);
    return suggestions(($fetch ?? 'getJson')($url));
}

function geocodeError(int $code):array {
    return match($code){
        401,403=>[503,'Layanan lokasi belum dikonfigurasi. Gunakan koordinat.'],
        429=>[429,'Kuota layanan terbatas. Gunakan koordinat.'],
        default=>[502,'Layanan lokasi tidak tersedia. Gunakan koordinat.']
    };
}


