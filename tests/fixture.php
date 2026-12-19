<?php
if(PHP_SAPI!=='cli')exit;
$name=getenv('TEST_NAME');
$demo=getenv('SGM_DEMO')==='1';
$schema=($demo?'sgm_demo_':'sgm_').$name;
if(!preg_match('/^qa[a-f0-9]{12}$/D',$name)||
   getenv('SGM_DSN')!=="mysql:host=127.0.0.1;dbname=$schema;charset=utf8mb4")exit(1);
if($argv[1]==='init'){
 $db=new PDO('mysql:host=127.0.0.1;charset=utf8mb4',getenv('SGM_USER'),getenv('SGM_PASSWORD'));
 $db->exec("CREATE DATABASE `$schema` CHARACTER SET utf8mb4");
 exit;
}
require __DIR__.'/../src/db.php';
if(sql('SELECT DATABASE()')->fetchColumn()!==$schema)exit(1);
switch($argv[1]){
 case 'seed':
  for($i=1;$i<=12;$i++){
   sql("INSERT INTO dc(name,region,maps_url,lat,lon,verified) VALUES(?,'Simulasi','',-6.2,?,1)",['Uji '.$i,106.8+$i/100]);
  }
  sql("INSERT INTO dc(name,region,maps_url,lat,lon,verified) VALUES('Usulan','Simulasi','',-6.2,106.8,0),('Kosong','Simulasi','',NULL,NULL,0)");
  break;
 case 'expire':sql('UPDATE sgm_tokens SET expires=UNIX_TIMESTAMP()-1');break;
 case 'drop':$db->exec("DROP DATABASE `$schema`");break;
 default:exit(1);
}
