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
// Log a location and severity only. Do not log input or provider URLs.
if(getenv('SGM_ENV')==='production'){
 set_error_handler(static function(int $level,string $message,string $file,int $line):bool{
  if(error_reporting() & $level)error_log('SGM PHP '.$level.' '.basename($file).' '.$line);
  return true;
 });
}
$https=isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off';
$production=getenv('SGM_ENV')==='production';
if($production && getenv('SGM_DEMO')==='1')stop(403,'Mode ini tidak tersedia.');
if(!$https && ($production || !in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1'],true))) stop(403,'Gunakan HTTPS.');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https://tile.openstreetmap.org; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
header('Referrer-Policy: strict-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(self)');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
ini_set('session.use_strict_mode','1');
require __DIR__.'/db.php';
require_once __DIR__.'/accounts.php';
require __DIR__.'/credits.php';
session_name('sgm'.substr(hash('sha256',$cfg['dsn']),0,12));
session_start(['cookie_secure'=>$https,'cookie_httponly'=>true,'cookie_samesite'=>'Strict','use_only_cookies'=>1]);
header('Cache-Control: no-store');
if((getenv('SGM_DEMO')==='1')!==str_starts_with(sql('SELECT DATABASE()')->fetchColumn(),'sgm_demo')) stop(503,'Periksa mode database.');
function post($key){return is_string($_POST[$key]??null)?trim($_POST[$key]):'';}
function audit($event,$id=null,$target=null,$client=null):void {
 sql('INSERT INTO sgm_audit(actor,event,dc_id,target_user,client_id) VALUES(?,?,?,?,?)',
    [$_SESSION['uid']??null,$event,$id,$target,$client]);
}
function limitHit($key,$max,$seconds){
 $k=hash('sha256',$key);
 sql('INSERT INTO sgm_limits VALUES(?,1,?) ON DUPLICATE KEY UPDATE hits=IF(expires<=UNIX_TIMESTAMP(),1,hits+1),expires=IF(expires<=UNIX_TIMESTAMP(),VALUES(expires),expires)',[$k,time()+$seconds]);
 return sql('SELECT hits FROM sgm_limits WHERE bucket=?',[$k])->fetchColumn()<=$max;
}
function redirectHome():never{
    header('Location: /',true,303);
    exit;
}
function endSession():void {
    $_SESSION=[];
    session_regenerate_id(true);
}
function passwordInput(string $field):string{
    $v=$_POST[$field]??'';
    return is_string($v)?$v:'';
}
function failLimit(string $name,int $max,int $window=600):void {
    if(!limitHit($name,$max,$window))stop(429,'Terlalu banyak percobaan. Coba lagi nanti.');
}
function canUseMode(array $row):bool{
    return isset(ROLES[$row['role']]) && (getenv('SGM_DEMO')!=='1' || $row['role']==='it_admin');
}

if(time()-($_SESSION['seen']??time())>1800)endSession();
$user=false;
if(isset($_SESSION['uid'],$_SESSION['version'])){
    $user=sql('SELECT id,username,role,session_version FROM sgm_users
        WHERE id=? AND active=1 AND pending=0 AND session_version=?',
        [$_SESSION['uid'],$_SESSION['version']])->fetch();
    if(!$user||!canUseMode($user)){
        endSession();
        $user=false;
    }
}
$_SESSION['seen']=time();
$csrf=$_SESSION['csrf']??=bin2hex(random_bytes(32));
$action=post('action');
$ip=$_SERVER['REMOTE_ADDR'];
$error=$notice='';
$tab=is_string($_GET['tab']??null)?$_GET['tab']:'search';
$role=$user['role']??'';
$admin=$role==='it_admin';
$edit=$admin||$role==='hr_lead';
$bulk=$role==='hr_lead';
$isPost=$_SERVER['REQUEST_METHOD']==='POST';
if(!$user && (defined('API') || ($isPost&&!in_array($action,['login','forgot','redeem'],true))))stop(401,'Masuk kembali.');
if($isPost){
    if(!hash_equals($csrf,post('csrf')) || ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')==='cross-site')stop(403,'Muat ulang halaman.');
    if(!defined('API')){
        try {
            if(!$user){
                $name=mb_strtolower(post('username'),'UTF-8');
                if($action==='forgot'){
                    $tab='forgot';
                    requestReset($name);
                    $notice='Jika akun memenuhi syarat, petunjuk akan dikirim melalui email terdaftar. Jika belum menerima kode, hubungi IT untuk verifikasi identitas.';
                }elseif($action==='redeem'){
                    $tab='activate';
                    failLimit('redeem'.$ip,10,900);
                    redeem(post('code'),passwordInput('new_password'));
                    endSession();
                    redirectHome();
                }else{
                    failLimit('login'.$ip,15);
                    failLimit('account'.$name,5);
                    $u=sql('SELECT * FROM sgm_users WHERE BINARY LOWER(username)=? AND active=1 AND pending=0',[$name])->fetch();
                    $password=passwordInput('password');
                    if($u && canUseMode($u) && password_verify($password,$u['digest'])){
                        sql('UPDATE sgm_limits SET hits=GREATEST(0,hits-1) WHERE bucket=?',[hash('sha256','login'.$ip)]);
                        sql('DELETE FROM sgm_limits WHERE bucket=?',[hash('sha256','account'.$name)]);
                        if(password_needs_rehash($u['digest'],PASSWORD_DEFAULT)){
                            sql('UPDATE sgm_users SET digest=? WHERE id=? AND session_version=?',
                                [password_hash($password,PASSWORD_DEFAULT),$u['id'],$u['session_version']]);
                        }
                        session_regenerate_id(true);
                        $_SESSION=['uid'=>$u['id'],'version'=>$u['session_version'],'seen'=>time()];
                        audit('login');
                        redirectHome();
                    }
                    audit('login_failed');
                    $error='Nama pengguna atau kata sandi salah. Periksa akun untuk mode ini atau gunakan pemulihan.';
                }
            }elseif($action==='logout'){
                $_SESSION=[];
                session_destroy();
                redirectHome();
            }elseif($action==='change'){
                $tab='account';
                failLimit('change'.$user['id'],6);
                $db->beginTransaction();
                $digest=sql('SELECT digest FROM sgm_users WHERE id=? AND session_version=? AND active=1 FOR UPDATE',
                    [$user['id'],$user['session_version']])->fetchColumn();
                if(!$digest||!password_verify(passwordInput('current'),$digest))throw new DomainException('Sandi saat ini salah.');
                if(password_verify(passwordInput('new_password'),$digest))throw new DomainException('Gunakan sandi yang berbeda.');
                replacePassword($user['id'],passwordInput('new_password'));
                audit('password_change');
                $db->commit();
                endSession();
                redirectHome();
            }
        }catch(DomainException $e){
            if($db->inTransaction())$db->rollBack();
            $error=$e->getMessage();
        }
    }
}
if($user && (($tab==='admin'&&!$admin)|| (str_starts_with($action,'admin_')&&!$admin)
    ||(in_array($action,['save','create'],true)&&!$edit)|| (in_array($action,['bulk','export'],true)&&!$bulk)
    ||(in_array($tab,['bulk','template'],true)&&!$bulk)))stop(403,'Akses ditolak.');
