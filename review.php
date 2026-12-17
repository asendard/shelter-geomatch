<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/engine.php';
$source=fopen(__DIR__.'/master.csv','r');
fgetcsv($source);
$file=__DIR__."/storage/review.json"; $existing=is_file($file)?json_decode(file_get_contents($file),true):[]; $review=[];
while($r=fgetcsv($source,0,',','"','')){
 [$name,$region,$link]=$r;
 if(isset($review[$name]))throw new Exception('Duplikat');
 if(!empty($existing[$name]["point"])&&$existing[$name]["url"]===$link){$review[$name]=$existing[$name];continue;}
 $target=$link;
 if(preg_match('~^https://(?:maps\.app\.goo\.gl/|goo\.gl/maps/)[a-zA-Z0-9]+$~D',$link)){
  $ch=curl_init($link);
  curl_setopt_array($ch,[CURLOPT_NOBODY=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>14,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
  curl_exec($ch);
  $target=(string)curl_getinfo($ch,CURLINFO_REDIRECT_URL);
  usleep(500000);
 }
 $point=parsePoint($target);
 if(substr_count($target,'!3d')>1)$point=null;
 $label='';
 if(preg_match('~/maps/place/([^/]+)~',$target,$m))$label=mb_substr(urldecode($m[1]),0,120);
 $review[$name]=['url'=>$link,'point'=>$point,'label'=>$label,'checked'=>gmdate('Y-m-d')];
}
if(count($review)!==32)throw new Exception('Periksa jumlah master');
if(!is_dir(__DIR__.'/storage'))mkdir(__DIR__.'/storage',0700);
file_put_contents(__DIR__.'/storage/review.json',json_encode($review,JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT),LOCK_EX);
echo 'Pin eksplisit: '.count(array_filter(array_column($review,'point'))).' / '.count($review).'. Semua perlu verifikasi HR.'.PHP_EOL;

