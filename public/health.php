<?php
define('API',true);
require __DIR__.'/../src/auth.php';
if($role!=='it_admin')stop(403,'Akses ditolak.');
header('Content-Type: application/json');
if(!sql('SELECT COUNT(*) FROM sgm_migrations WHERE version=1')->fetchColumn())stop(503,'Migrasi belum siap.');
$used=sql('SELECT hits FROM sgm_limits WHERE bucket=?',[hash('sha256','day'.date('Ymd'))])->fetchColumn();
echo json_encode(['status'=>'ok','version'=>'0.3.0','autocomplete'=>(bool)getenv('GEOAPIFY_API_KEY'),
 'remaining'=>max(0,$cfg['budget']-(int)$used),'routing'=>(bool)$cfg['routing']]);
