<?php
require dirname(__DIR__).'/engine.php';
$fetch=function($url){
 parse_str(parse_url($url,PHP_URL_QUERY),$params);
 if($params['filter']!=='countrycode:id'||$params['bias']!=='proximity:106.8456,-6.2088'||$params['text']!=='Patokan & taman')throw new Exception('Parameter');
 return ['results'=>[['lat'=>-6.2,'lon'=>106.8,'formatted'=>'Simulasi']]];
};
if(autocomplete('Patokan & taman','',$fetch)[0]['address']!=='Simulasi')throw new Exception();
foreach([401=>503,403=>503,429=>429,0=>502,500=>502] as $code=>$status){
 try{
  autocomplete('Simulasi','',fn()=>throw new RuntimeException('test',$code));
  throw new Exception('Kegagalan tidak terdeteksi');
 }catch(RuntimeException $e){
  if(geocodeError($e->getCode())[0]!==$status)throw new Exception('Status salah');
 }
}
try{
 autocomplete('Simulasi','',fn()=>json_decode('{',true,64,JSON_THROW_ON_ERROR));
 throw new Exception('JSON rusak diterima');
}catch(JsonException){}
if(autocomplete('Simulasi','',fn()=>['results'=>[]])!==[])throw new Exception();
echo "8 provider checks PASS\n";
