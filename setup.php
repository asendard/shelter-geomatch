<?php
if(PHP_SAPI!=='cli') exit;
if(($argv[1]??'')==='init-local'){
 $cfg=require __DIR__.'/config.php';
 $db=new PDO('mysql:host=127.0.0.1;charset=utf8mb4',$cfg['user'],$cfg['password']);
 $db->exec(getenv('SGM_DEMO')==='1'
  ? 'CREATE DATABASE IF NOT EXISTS sgm_demo_local CHARACTER SET utf8mb4'
  : 'CREATE DATABASE IF NOT EXISTS sgm_operational CHARACTER SET utf8mb4');
 exit;
}
require __DIR__.'/src/db.php';
$op=$argv[1]??'';
if($op==='check'){
 foreach(['curl','mbstring','openssl','zip','fileinfo'] as $ext)if(!extension_loaded($ext))throw new Exception($ext);
 if(!file_exists(__DIR__.'/vendor/autoload.php'))throw new Exception('Composer');
 if(!sql('SELECT COUNT(*) FROM sgm_migrations WHERE version=1')->fetchColumn())exit(1);
 echo 'MySQL OK. Lokasi: '.sql('SELECT COUNT(*) FROM dc')->fetchColumn().'. Akun aktif: '.sql('SELECT COUNT(*) FROM sgm_users WHERE active=1')->fetchColumn().PHP_EOL;
 exit;
}
if($op==='seed-local'){
 if(sql('SELECT COUNT(*) FROM dc')->fetchColumn())exit;
 $op=getenv('SGM_DEMO')==='1'?'demo':'master';
}
if($op==='migrate'){
 $db->exec(trim(implode('',array_slice(file(__DIR__.'/schema.sql'),2))));
 foreach(explode(';',file_get_contents(__DIR__.'/migrations/001.sql')) as $q){
  if(!trim($q)) continue;
  if(str_contains($q,'ALTER TABLE') && sql('SELECT COUNT(*) FROM sgm_migrations WHERE version=1')->fetchColumn()) break;
  $db->exec($q);
 }
}elseif($op==='user'){
 $pass=getenv('SGM_NEW_PASSWORD');
 if(!preg_match('/^[a-z0-9_.-]{3,64}$/iD',$argv[2]??'') || !in_array($argv[3]??'',['hr_staff','hr_lead','it_admin'],true) || strlen($pass)<12 || strlen($pass)>72) throw new InvalidArgumentException("Periksa nama, peran dan sandi 12–72 byte.");
 sql('INSERT INTO sgm_users(username,digest,role) VALUES(?,?,?)',[strtolower($argv[2]),password_hash($pass,PASSWORD_DEFAULT),$argv[3]]);
}elseif(in_array($op,['demo','master'],true)){
 $demo=$op==='demo';
 if($demo !== (getenv('SGM_DEMO')==='1') || $demo !== str_starts_with(sql('SELECT DATABASE()')->fetchColumn(),'sgm_demo') || sql('SELECT COUNT(*) FROM dc')->fetchColumn()) exit("Periksa mode dan gunakan tabel kosong.\n");
 $db->beginTransaction();
 $f=fopen(__DIR__.($demo?'/tests/demo.csv':'/master.csv'),'r');
 fgetcsv($f);
 while($r=fgetcsv($f,0,',','"','')){
  sql('INSERT INTO dc(name,region,maps_url,lat,lon,verified) VALUES(?,?,?,?,?,?)',[$r[0],$r[1],$r[2],$r[3]===''?null:$r[3],$r[4]===''?null:$r[4],$demo?(int)$r[5]:0]);
 }
 $db->commit();
}else exit("migrate | user nama peran | demo | master\n");
echo "OK\n";




