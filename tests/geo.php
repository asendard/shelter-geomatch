<?php
require __DIR__.'/../engine.php';
require __DIR__.'/../src/import.php';
$n=0;
function expect($v){global $n;$n++;if(!$v)throw new Exception("FAIL $n");}
$a=[-6.2,106.8];$b=[-6.1,106.8];
expect(km($a,$a)==0 && km($a,$b)===km($b,$a));
expect(abs(km([0,0],[1,0])-111.195)<.01);
foreach(['-6.2,106.8','https://google.com/maps/?ll=-6.2,106.8','https://www.google.com/maps/place/x/data=!3d-6.2!4d106.8','https://maps.google.com/?query=-6.2%2C106.8'] as $s)expect(parsePoint($s)===$a);
foreach(['91,180','0,0','-6,182','nan','https://google.com/maps/@-6.2,106.8,15z','https://maps.app.goo.gl/abc','https://other.test/?q=-6.2,106.8'] as $s)expect(parsePoint($s)===null);
$rows=[];
foreach([6,4,3,5,1,2] as $id)$rows[]=['id'=>$id,'lat'=>$id<=2?-6.2:-6.1,'lon'=>106.8,'is_active'=>$id!==1,'verified'=>$id!==2];
$cfg=['routing'=>''];
expect(rankDC($a,[],$cfg)['rows']===[]);
expect(count(rankDC($a,array_slice($rows,0,2),$cfg)['rows'])===2);
$r=rankDC($a,$rows,$cfg);
expect(array_column($r['rows'],'id')===[3,4,5]&&$r['coverage']===4&&$r['total']===5);
foreach([fn()=>throw new Exception(),fn()=>['code'=>'Ok','distances'=>[[1]],'durations'=>[[2]]]] as $f){
 $r=rankDC($a,$rows,['routing'=>'mock','fetch'=>$f]);
 expect($r['method']==='haversine'&&$r['rows'][0]['road']===null);
}
$r=rankDC($a,$rows,['routing'=>'mock','fetch'=>fn()=>['code'=>'Ok','distances'=>[[5000,3000,2000,1000]],'durations'=>[[600,400,300,120]]]]);
expect(array_column($r['rows'],'id')===[6,5,4]&&$r['rows'][0]['minutes']==2);
expect(count(suggestions(['results'=>[['formatted'=>'Simulasi','lat'=>-6.2,'lon'=>106.8],['lat'=>0,'lon'=>0,'formatted'=>'x']]]))===1);
try{suggestions([]);expect(false);}catch(RuntimeException){expect(true);}
foreach(['=1','+1','-1','@f',"\t=1","\r=1"] as $s)expect(safeCell($s)[0]==="'");
echo "$n PASS\n";
