<?php
// One database per demo. All Geoapify requests share this daily ceiling.
function reserveCredits(int $credits):bool{
 global $db,$cfg;
 if($credits<1||$credits>$cfg['budget']||!limitHit('global',2,1))return false;
 $key=hash('sha256','day'.date('Ymd'));
 sql('INSERT IGNORE INTO sgm_limits(bucket,hits,expires) VALUES(?,0,?)',[$key,time()+86400]);
 return sql('UPDATE sgm_limits SET hits=hits+? WHERE bucket=? AND hits<=?',[$credits,$key,$cfg['budget']-$credits])->rowCount()===1;
}
function useMatrix(array $origin,array $targets):array{
 $key=getenv('SGM_GEO_KEY');
 if(!$key||getenv('SGM_DEMO')!=='1'||max(array_column($targets,'straight'))>60)throw new RuntimeException('range',422);
 // One source, no avoid options. Reserve 3 credits per nearby pair, including two 500 km increments.
 $reserve=3*count($targets);
 if(!reserveCredits($reserve))throw new RuntimeException('budget',429);
 $table=matrixTable($origin,$targets,$key);
 $actual=0;
 foreach($table['distances'][0] as $meters)$actual+=1+(int)floor($meters/500000);
 sql('UPDATE sgm_limits SET hits=hits+? WHERE bucket=?',[$actual-$reserve,hash('sha256','day'.date('Ymd'))]);
 return $table;
}
