<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/src/db.php';
require __DIR__.'/engine.php';
require __DIR__.'/src/import.php';
if(str_starts_with(sql('SELECT DATABASE()')->fetchColumn(),'sgm_demo'))throw new RuntimeException('Gunakan skema operasional.');
$rows=sql('SELECT * FROM dc WHERE client_id=1 ORDER BY id')->fetchAll();
$storage=__DIR__.'/storage/';
$drafts=json_decode(file_get_contents($storage.'review.json'),true,512,JSON_THROW_ON_ERROR);
$csv=fopen(__DIR__.'/master.csv','r');
$source=[];
fgetcsv($csv,0,',','"','');
while($r=fgetcsv($csv,0,',','"',''))$source[$r[0]][]=$r;
fclose($csv);
$report=$index=$issues=[];
foreach($rows as $r){
 $id=$r['id'];$name=$r['name'];$url=$r['maps_url'];
 $ref=$source[$name]??[];
 $draft=$drafts[$name]??[];
 $issues[$id]=[];
 if(count($ref)!==1||$ref[0][1]!==$r['region']||$ref[0][2]!==$url)$issues[$id][]='Master berbeda';
 if($draft&&($draft['url']??null)!==$url)$issues[$id][]='Tautan usulan berbeda';
 $proposal=($draft['url']??null)===$url?($draft['point']??[]):[];
 $points=[];
 foreach(['DB'=>[$r['lat'],$r['lon']],'Usulan'=>$proposal,'CSV'=>array_slice($ref[0]??[],3,2)] as $key=>$pair){
  [$a,$b]=array_pad($pair,2,null);
  if((string)$a===''&&(string)$b==='')continue;
  $p=point($a,$b);
  if(!inIndonesia($p))$issues[$id][]=$key.(inIndonesia(point($b,$a))?' tertukar':' tidak valid');
  else $points[$key]=$p;
 }
 $p=$points['DB']??$points['Usulan']??null;
 if(!$p)$issues[$id][]='Pin belum tersedia';
 foreach($points as $q)if($p&&km($p,$q)>.001){$issues[$id][]='Koordinat sumber berbeda';break;}
 if($r['verified']&&!officialPin($r))$issues[$id][]='Status perlu diperiksa';
 foreach(['nama'=>mb_strtolower(trim($name)),'tautan'=>trim($url),'pin'=>$p?sprintf('%.6f,%.6f',...$p):''] as $key=>$v){
  if($v!=='')$index[$key][$v][]=$id;
 }
 $report[$id]=[$id,$name,$r['region'],$url,$r['lat'],$r['lon'],$proposal[0]??'',$proposal[1]??'',officialPin($r)?'Resmi':'Perlu verifikasi HR'];
}
foreach($index as $key=>$values)foreach($values as $ids)if(count($ids)>1)foreach($ids as $id)$issues[$id][]='Duplikat '.$key.' ID '.implode(',',$ids);
$out=fopen($storage.'dc-validation-report.csv','w');
fwrite($out,"\xEF\xBB\xBF");
fputcsv($out,['ID','Nama','Wilayah','Maps','Lintang DB','Bujur DB','Lintang usulan','Bujur usulan','Status','Temuan'],',','"','');
foreach($report as $id=>$row){
 $row[]=implode(' | ',$issues[$id]);
 foreach($row as $i=>$v)if(!is_numeric($v))$row[$i]=safeCell($v);
 fputcsv($out,$row,',','"','');
}
fclose($out);
echo count($rows).' DB / '.count($source).' sumber / '.count(array_diff(array_keys($source),array_column($rows,'name')))." nama hilang\n";
print_r(array_count_values(array_merge(...array_values($issues))));
