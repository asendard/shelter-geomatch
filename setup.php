<?php
if(PHP_SAPI!=='cli') exit;
ini_set('zend.exception_ignore_args','1');
if(getenv('SGM_ENV')==='production'&&(getenv('SGM_DEMO')==='1'||in_array($argv[1]??'',['init-local','seed-local','demo'],true))){
 throw new RuntimeException('Mode lokal dilarang di produksi.');
}
if(($argv[1]??'')==='init-local'){
 $cfg=require __DIR__.'/config.php';
 $db=new PDO('mysql:host=127.0.0.1;charset=utf8mb4',$cfg['user'],$cfg['password']);
 $db->exec(getenv('SGM_DEMO')==='1'
  ? 'CREATE DATABASE IF NOT EXISTS sgm_demo_local CHARACTER SET utf8mb4'
  : 'CREATE DATABASE IF NOT EXISTS sgm_operational CHARACTER SET utf8mb4');
 exit;
}
require __DIR__.'/src/db.php';
require __DIR__.'/src/accounts.php';
if((getenv('SGM_DEMO')==='1')!==str_starts_with(sql('SELECT DATABASE()')->fetchColumn(),'sgm_demo')){
    throw new RuntimeException('Mode tidak cocok dengan database.');
}
$op=$argv[1]??'';
if($op==='check'){
 foreach(['curl','mbstring','openssl','zip','fileinfo','pdo_mysql','gd','xml','dom','simplexml','xmlreader','xmlwriter','iconv','ctype'] as $ext)if(!extension_loaded($ext))throw new Exception($ext);
 require_once __DIR__.'/vendor/autoload.php';
 if(!class_exists(PhpOffice\PhpSpreadsheet\Spreadsheet::class)||!class_exists(PHPMailer\PHPMailer\PHPMailer::class))throw new Exception('Perbarui dependensi sesuai composer.lock.');
 if(!sql('SELECT COUNT(*) FROM sgm_migrations WHERE version=2')->fetchColumn())throw new RuntimeException('Jalankan migrasi terlebih dahulu.');
 echo 'MySQL OK. Lokasi: '.sql('SELECT COUNT(*) FROM dc')->fetchColumn().'. Akun aktif: '.sql('SELECT COUNT(*) FROM sgm_users WHERE active=1')->fetchColumn().PHP_EOL;
 exit;
}
if($op==='seed-local'){
 if(sql('SELECT COUNT(*) FROM dc')->fetchColumn())exit;
 $op=getenv('SGM_DEMO')==='1'?'demo':'master';
}
if($op==='migrate'){
 $db->exec(file_get_contents(__DIR__.'/schema.sql'));
 foreach(explode(';',file_get_contents(__DIR__.'/migrations/001.sql')) as $q){
  if(!trim($q)) continue;
  if(str_contains($q,'ALTER TABLE') && sql('SELECT COUNT(*) FROM sgm_migrations WHERE version=1')->fetchColumn()) break;
  $db->exec($q);
 }
 require __DIR__.'/migrations/002.php';
}elseif($op==='invite-team'){
 if(getenv('SGM_DEMO')==='1')exit(1);
 $team=trim((string)getenv('SGM_INVITE_TEAM'));
 if($team==='')throw new RuntimeException('Isi SGM_INVITE_TEAM dengan nama pengguna yang disetujui.');
 foreach(array_map('accountName',explode(',',$team)) as $name){
    if(!sql('SELECT id FROM sgm_users WHERE username=?',[$name])->fetchColumn()){
        invite($name,'hr_staff');
        sql("INSERT INTO sgm_audit(event,target_user) VALUES('invite',LAST_INSERT_ID())");
    }
 }
}elseif($op==='user'||$op==='admin'){
 $name=accountName($argv[2]??'');
 $role=$op==='admin'?'it_admin':($argv[3]??'');
 if(!isset(ROLES[$role]))throw new DomainException('Peran salah.');
 if(sql('SELECT COUNT(*) FROM sgm_users WHERE username=?',[$name])->fetchColumn()){
     throw new DomainException('Nama telah dipakai. Gunakan pemulihan akun.');
 }
 $digest=passwordDigest((string)getenv('SGM_NEW_PASSWORD'));
 sql('INSERT INTO sgm_users(username,digest,role) VALUES(?,?,?)',[$name,$digest,$role]);
 sql("INSERT INTO sgm_audit(event,target_user) VALUES('cli_create',LAST_INSERT_ID())");
}elseif(in_array($op,['demo','master'],true)){
 $demo=$op==='demo';
 if($demo !== (getenv('SGM_DEMO')==='1') || $demo !== str_starts_with(sql('SELECT DATABASE()')->fetchColumn(),'sgm_demo') || sql('SELECT COUNT(*) FROM dc')->fetchColumn()) throw new RuntimeException('Periksa mode dan gunakan tabel kosong.');
 $db->beginTransaction();
 $path=__DIR__.($demo?'/tests/demo.csv':'/master.csv');
 if(!is_file($path))throw new RuntimeException('Berkas master privat belum tersedia.');
 $f=fopen($path,'r');
 if(fgetcsv($f,0,',','"','')!==($demo?['name','region','maps_url','lat','lon','verified']:['name','region','maps_url','lat','lon']))throw new RuntimeException('Header master tidak sesuai.');
 require_once __DIR__.'/engine.php';
 while($r=fgetcsv($f,0,',','"','')){
  if(count($r)!==($demo?6:5)||!trim($r[0])||!trim($r[1])||
     (($r[3]!==''||$r[4]!=='')&&!inIndonesia(point($r[3],$r[4]))))throw new RuntimeException('Periksa baris dan koordinat master.');
  sql('INSERT INTO dc(name,region,maps_url,lat,lon,verified) VALUES(?,?,?,?,?,?)',[$r[0],$r[1],$r[2],$r[3]===''?null:$r[3],$r[4]===''?null:$r[4],$demo?(int)$r[5]:0]);
 }
 $db->commit();
}else throw new InvalidArgumentException('migrate | admin nama | invite-team | user nama peran | demo | master');
echo "OK\n";
