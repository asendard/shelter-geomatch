<?php
ini_set('display_errors','0');
date_default_timezone_set('Asia/Jakarta');
function stop($code,$msg):never{
 http_response_code($code);
 if(defined('API')){header('Content-Type: application/json');exit(json_encode(['error'=>$msg]));}
 exit($msg);
}
set_exception_handler(function(Throwable $e){
 error_log('SGM '.get_class($e).' '.(int)$e->getCode());
 stop(503,'Layanan belum siap. Periksa konfigurasi dan migrasi bersama IT.');
});
$https=isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
if(!$https && !in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1'])) stop(403,'Gunakan HTTPS.');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
header('Referrer-Policy: strict-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(self)');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
ini_set('session.use_strict_mode','1');
require __DIR__.'/db.php';
require __DIR__.'/credits.php';
session_name('sgm'.substr(hash('sha256',$cfg['dsn']),0,12));
session_start(['cookie_secure'=>$https,'cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_only_cookies'=>1]);
header('Cache-Control: no-store');
if((getenv('SGM_DEMO')==='1')!==str_starts_with(sql('SELECT DATABASE()')->fetchColumn(),'sgm_demo')) stop(503,'Periksa mode database.');
function post($key){return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function audit($event,$id=null){sql('INSERT INTO sgm_audit(actor,event,dc_id) VALUES(?,?,?)',[$_SESSION['uid']??null,$event,$id]);}
function limitHit($key,$max,$seconds){
 $k=hash('sha256',$key);
 sql('INSERT INTO sgm_limits VALUES(?,1,?) ON DUPLICATE KEY UPDATE hits=IF(expires<=UNIX_TIMESTAMP(),1,hits+1),expires=IF(expires<=UNIX_TIMESTAMP(),VALUES(expires),expires)',[$k,time()+$seconds]);
 return sql('SELECT hits FROM sgm_limits WHERE bucket=?',[$k])->fetchColumn()<=$max;
}
function redirectHome(){header('Location: /',true,303);exit;}
if(time()-($_SESSION['seen']??time())>1800) $_SESSION=[];
$_SESSION['seen']=time();
$csrf=$_SESSION['csrf']??=bin2hex(random_bytes(32));
$user=sql('SELECT id,role FROM sgm_users WHERE id=? AND active=1',[$_SESSION['uid']??0])->fetch();
$action=post('action');
$ip=$_SERVER['REMOTE_ADDR'];
if(!$user && (defined('API') || ($_SERVER['REQUEST_METHOD']==='POST' && $action!=='login'))) stop(401,'Masuk kembali.');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($csrf,post('csrf')) || ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')==='cross-site') stop(403,'Muat ulang halaman.');
 if(!$user){
  $name=strtolower(post('username'));
  if(!limitHit('login'.$ip,15,600)||!limitHit('account'.$name,5,600)) stop(429,'Coba lagi dalam 10 menit.');
  $u=sql('SELECT * FROM sgm_users WHERE BINARY username=? AND active=1',[$name])->fetch();
  if($u && is_string($_POST['password']??null) && password_verify($_POST['password'],$u['digest'])){
   sql('UPDATE sgm_limits SET hits=GREATEST(0,hits-1) WHERE bucket=?',[hash('sha256','login'.$ip)]);
   session_regenerate_id(true);
   $_SESSION=['uid'=>$u['id'],'seen'=>time()];
   sql('DELETE FROM sgm_limits WHERE bucket=?',[hash('sha256','account'.$name)]);
   if(password_needs_rehash($u['digest'],PASSWORD_DEFAULT)) sql('UPDATE sgm_users SET digest=? WHERE id=?',[password_hash($_POST['password'],PASSWORD_DEFAULT),$u['id']]);
   audit('login');redirectHome();
  }
  audit('login_failed');$error='Nama pengguna atau kata sandi salah.';
 }elseif($action==='logout'){$_SESSION=[];session_destroy();redirectHome();}
}
$role=$user['role']??'';
$edit=in_array($role,['it_admin','hr_lead'],true);
$bulk=in_array($role,['hr_staff','hr_lead'],true);
if(($action==='save'&&!$edit)||($action==='bulk'&&!$bulk)||($action==='export'&&$role!=='hr_lead')) stop(403,'Akses ditolak.');




