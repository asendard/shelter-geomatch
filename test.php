<?php
require __DIR__.'/engine.php';function check($v){if(!$v)throw new Exception('FAIL');}
check(parsePoint('https://maps.google.com/?q=-6.244417,106.780457')===[-6.244417,106.780457]);check(parsePoint('https://maps.app.goo.gl/test')===null);check(point(91,0)===null);check(abs(km([0,0],[0,1])-111.195)<.01);$r=rankDC([0,0],[['verified'=>1,'lat'=>0,'lon'=>1],['verified'=>0,'lat'=>0,'lon'=>0],['verified'=>1,'lat'=>0,'lon'=>0.1]],['routing'=>'']);check(count($r['rows'])===2&&$r['rows'][0]['lon']===0.1);echo "5 checks PASS\n";
