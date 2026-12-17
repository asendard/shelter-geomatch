<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/../src/db.php';
if(!str_starts_with(sql('SELECT DATABASE()')->fetchColumn(),'sgm_demo_qa'))exit(1);
require __DIR__.'/../src/credits.php';
function limitHit($key,$max,$duration){return true;}
$db->beginTransaction();
$cfg['budget']=5;
if(!reserveCredits(1)||!reserveCredits(3)||reserveCredits(2)||!reserveCredits(1)||reserveCredits(1))throw new Exception('Budget');
$db->rollBack();
echo "Budget PASS\n";
