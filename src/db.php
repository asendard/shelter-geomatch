<?php
ini_set('zend.exception_ignore_args','1');
$cfg=require dirname(__DIR__).'/config.php';
if (!$cfg['dsn'] || !$cfg['user']) throw new RuntimeException('Konfigurasi belum lengkap.');
$db=new PDO($cfg['dsn'],$cfg['user'],$cfg['password'],[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
 PDO::ATTR_EMULATE_PREPARES=>false,PDO::MYSQL_ATTR_MULTI_STATEMENTS=>false
]);
function sql($query,$args=[]){
 global $db;
 $s=$db->prepare($query);
 $s->execute($args);
 return $s;
}
