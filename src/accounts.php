<?php
const ROLES=['hr_staff'=>'Recruiter','hr_lead'=>'HR Lead','it_admin'=>'Administrator IT'];

function accountName(string $name):string {
    $name=strtolower(trim($name));
    if (!preg_match('/^[a-z0-9_.-]{3,64}$/D',$name)) {
        throw new DomainException('Gunakan 3–64 huruf, angka, titik, garis bawah atau tanda hubung.');
    }
    return $name;
}
function passwordDigest(string $password):string {
    if (strlen($password)<12 || strlen($password)>72 || str_contains($password,"\0")) {
        throw new DomainException('Gunakan kata sandi sepanjang 12–72 byte.');
    }
    return password_hash($password,PASSWORD_DEFAULT);
}
function invite(string $name,string $role):void {
    if(!isset(ROLES[$role]))throw new DomainException('Pilih peran yang tersedia.');
    $name=accountName($name);
    if(sql('SELECT id FROM sgm_users WHERE username=?',[$name])->fetchColumn()){
        throw new DomainException('Akun sudah terdaftar.');
    }
    sql("INSERT INTO sgm_users(username,digest,role,active,pending) VALUES(?,'!',?,0,1)",[$name,$role]);
}
function issueCode(int $id,bool $activation):string {
    $code=bin2hex(random_bytes(32));
    sql('DELETE FROM sgm_tokens WHERE user_id=?',[$id]);
    sql('INSERT INTO sgm_tokens(user_id,token_hash,purpose,expires) VALUES(?,?,?,?)',
        [$id,hash('sha256',$code),$activation?'activate':'reset',time()+900]);
    return $code;
}
function replacePassword(int $id,string $password):void {
    sql('UPDATE sgm_users SET digest=?,pending=0,active=1,session_version=session_version+1 WHERE id=?',
        [passwordDigest($password),$id]);
    sql('DELETE FROM sgm_tokens WHERE user_id=?',[$id]);
    sql("DELETE FROM sgm_limits WHERE bucket=(SELECT SHA2(CONCAT('account',LOWER(username)),256) FROM sgm_users WHERE id=?)",[$id]);
}
function redeem(string $code,string $password):void {
    global $db;
    $hash=hash('sha256',trim($code));
    $db->beginTransaction();
    $id=sql('SELECT user_id FROM sgm_tokens WHERE token_hash=?',[$hash])->fetchColumn();
    $account=sql('SELECT * FROM sgm_users WHERE id=? FOR UPDATE',[$id])->fetch();
    $purpose=sql('SELECT purpose FROM sgm_tokens WHERE user_id=? AND token_hash=? AND expires>? FOR UPDATE',[$id,$hash,time()])->fetchColumn();
    if(!$account || !$purpose || ($purpose==='activate'?!$account['pending']:!$account['active'])
        || (getenv('SGM_DEMO')==='1' && $account['role']!=='it_admin')){
        throw new DomainException('Kode tidak valid atau sudah kedaluwarsa. Hubungi IT.');
    }
    replacePassword($id,$password);
    audit($purpose,null,$id);
    $db->commit();
}
function smtpReady():bool {
    return getenv('SGM_SMTP_HOST') && getenv('SGM_SMTP_USER') && getenv('SGM_SMTP_PASSWORD') &&
        filter_var(getenv('SGM_SMTP_FROM'),FILTER_VALIDATE_EMAIL);
}
function sendRecovery(string $email,string $code):void {
    require_once dirname(__DIR__).'/vendor/autoload.php';
    $mail=new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host=getenv('SGM_SMTP_HOST');
    $mail->Port=(int)(getenv('SGM_SMTP_PORT')?:587);
    $mail->SMTPSecure=$mail->Port===465?'ssl':'tls';
    $mail->SMTPAuth=true;
    $mail->Username=getenv('SGM_SMTP_USER');
    $mail->Password=getenv('SGM_SMTP_PASSWORD');
    $mail->Timeout=8;
    $mail->setFrom(getenv('SGM_SMTP_FROM'),'Shelter GeoMatch');
    $mail->addAddress($email);
    $mail->Subject='Pemulihan akun Shelter GeoMatch';
    $mail->Body="Masukkan kode ini di halaman pemulihan Shelter GeoMatch. Berlaku 15 menit untuk satu penggunaan.\n\n".$code;
    $mail->send();
}
function requestReset(string $name):void {
    global $ip,$db;
    if(!limitHit('forgot-ip'.$ip,10,900)||!limitHit('forgot-user'.$name,3,900))return;
    $db->beginTransaction();
    $row=sql('SELECT * FROM sgm_users WHERE BINARY LOWER(username)=? AND active=1 AND pending=0 FOR UPDATE',[$name])->fetch();
    $send=$row && $row['email'] && smtpReady() && (getenv('SGM_DEMO')!=='1'||$row['role']==='it_admin');
    if($send)$code=issueCode($row['id'],false);
    audit('recovery_request',null,$row['id']??null);
    $db->commit();
    if($send){
        try {sendRecovery($row['email'],$code);}
        catch(Throwable){audit('mail_failed',null,$row['id']);}
    }
}
