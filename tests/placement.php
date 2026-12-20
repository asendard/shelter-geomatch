<?php
require __DIR__.'/../engine.php';
$n=0;
function verify($v){global $n;if(!$v)throw new Exception('FAIL '.($n+1));$n++;}
$labels=['Sangat dekat','Dekat','Cukup dekat','Cukup jauh','Jauh','Sangat jauh'];
foreach([3,5,8,12,20] as $i=>$limit){
 verify(proximity($limit)===$labels[$i]);
 verify(proximity($limit+.00001)===$labels[$i+1]);
}
verify(proximity(0)===$labels[0]&&proximity(3,[1,2,3,4,5])===$labels[2]);
verify(proximity(3,[2,0,5,6,7])===$labels[0]);
$base=['lat'=>-6.2,'lon'=>106.8,'verified'=>1,'name'=>'Uji','is_active'=>1,'maps_url'=>'url'];
$rows=[['id'=>1]+$base,['id'=>2,'needs_review'=>1]+$base,['id'=>3,'lat'=>null,'verified'=>0]+$base,
 ['id'=>4,'is_active'=>0]+$base,['id'=>5,'lat'=>0,'lon'=>0,'maps_url'=>'other']+$base];
$groups=locationGroups($rows,['Uji'=>['url'=>'url','point'=>[-6.21,106.82]]]);
verify(count($groups['official'])===1&&count($groups['preview'])===2&&count($groups['missing'])===1&&$groups['total']===4);
$origin=[-6.2,106.8];
verify(rankDC($origin,array_slice($rows,1),['routing'=>''])['rows']===[]);
verify(rankGroups($origin,$groups,['routing'=>'','radius'=>.1],true)['preview'][0]['id']===2);
$targets=[$base,$base];
$cell=['source_index'=>0,'target_index'=>0,'distance'=>1500,'time'=>120];
$other=['target_index'=>1,'distance'=>2200]+$cell;
$fetch=fn($cells)=>fn()=>['sources_to_targets'=>[$cells]];
verify(matrixTable($origin,$targets,'',$fetch([$other,$cell]))['distances'][0]===[1500,2200]);
foreach([[$cell,$cell],[$cell,['source_index'=>1]+$other],[$cell,['time'=>null]+$other]] as $bad){
 try{matrixTable($origin,$targets,'',$fetch($bad));verify(false);}catch(RuntimeException){verify(true);}
}
$rank=rankGroups($origin,$groups,['routing'=>'mock','fetch'=>fn()=>['code'=>'Ok','distances'=>[[4000,1000,500]],'durations'=>[[600,120,60]]]],true);
verify($rank['rows'][0]['road']==4&&$rank['preview'][0]['id']===3&&$rank['preview'][0]['minutes']==1);
$sites=[];
foreach([1,2,3] as $i)$sites[]=['id'=>$i,'lon'=>106.8+.01*$i]+$base;
$config=['routing'=>'mock','fetch'=>fn()=>['code'=>'Ok','distances'=>[[6000,4000,5000]],'durations'=>[[60,180,120]]]];
$ids=fn($filters)=>array_column(rankDC($origin,$sites,$filters+$config)['rows'],'id');
verify($ids([])===[2,3,1]);
verify($ids(['sort'=>'minutes'])===[1,3,2]);
verify($ids(['sort'=>'straight','radius'=>2])===[1]);
verify($ids(['radius'=>4])===[2]);
verify($ids(['sort'=>'minutes','radius'=>5,'max_minutes'=>2,'recommendations'=>1])===[3]);
verify($ids(['sort'=>'minutes','max_minutes'=>.5])===[]);
$fallback=rankDC($origin,$sites,['routing'=>'','sort'=>'minutes','max_minutes'=>1,'radius'=>2]);
verify(array_column($fallback['rows'],'id')===[1]&&str_contains($fallback['warning'],'tidak diterapkan'));
echo "$n placement PASS\n";
