<?php
// One database per environment. All Geoapify requests share this daily ceiling.
function reserveCredits(int $credits):bool{
 global $cfg;
 if($credits<1||$credits>$cfg['budget']||!limitHit('global',2,1))return false;
 $key=hash('sha256','day'.date('Ymd'));
 sql('INSERT IGNORE INTO sgm_limits(bucket,hits,expires) VALUES(?,0,?)',[$key,time()+86400]);
 return sql('UPDATE sgm_limits SET hits=hits+? WHERE bucket=? AND hits<=?',[$credits,$key,$cfg['budget']-$credits])->rowCount()===1;
}
function useMatrix(array $origin,array $targets):array{
 $key=getenv('SGM_GEO_KEY');
 if(!$key||!$targets||count($targets)>100)throw new RuntimeException('range',422);
 $cacheKey=hash('sha256',json_encode([$origin,array_map(fn($r)=>[$r['lat'],$r['lon']],$targets)],JSON_THROW_ON_ERROR));
 $cached=$_SESSION['matrix']??null;
 if($cached && $cached['key']===$cacheKey && $cached['expires']>time())return $cached['table'];
 $day=hash('sha256','day'.date('Ymd'));
 // One source without avoid options. Allow a 500 km detour even for nearby pairs.
 // Keep the reservation on failure. Settle successful requests against returned meters.
 $reserve=0;
 foreach($targets as $target)$reserve+=2+(int)floor(2*$target['straight']/500);
 if(!reserveCredits($reserve))throw new RuntimeException('budget',429);
 $table=matrixTable($origin,$targets,$key);
 $actual=0;
 foreach($table['distances'][0] as $meters)$actual+=1+(int)floor($meters/500000);
 sql('UPDATE sgm_limits SET hits=hits+? WHERE bucket=?',[$actual-$reserve,$day]);
 $_SESSION['matrix']=['key'=>$cacheKey,'table'=>$table,'expires'=>time()+300];
 return $table;
}
