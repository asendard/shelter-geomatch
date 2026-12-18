<?php
require_once __DIR__.'/import.php';
$tab=$_GET['tab']??'search';
$results=[];
$pin=null;
$notice='';
if($tab==='bulk'&&!$bulk)stop(403,'Akses ditolak.');
if($tab==='template'&&$bulk){
 header('Content-Type: text/csv');
 header('Content-Disposition: attachment; filename="geomatch.csv"');
 readfile(dirname(__DIR__).'/template.csv');exit;
}
if($action==='export'){
 $payload=post('payload');
 if(!hash_equals(hash_hmac('sha256',$payload,$_SESSION['sign']??random_bytes(32)),post('sig')))stop(403,'Hasil tidak valid.');
 audit('export');
 header('Content-Type: text/csv; charset=utf-8');
 header('Content-Disposition: attachment; filename="rekomendasi.csv"');
 $f=fopen('php://output','w');
 foreach(json_decode(base64_decode($payload),true) as $row)fputcsv($f,$row,',','"','');
 exit;
}
function masterRows(){return sql('SELECT * FROM dc ORDER BY name')->fetchAll();}
$rows=masterRows();
try{
 if($action==='save'){
  $tab='master';
  $id=(int)post('id');
  $old=array_column($rows,null,'id')[$id]??null;
  if(!$old)throw new DomainException('Lokasi tidak ditemukan.');
  $p=point(post('lat'),post('lon'));
  if(!$p && (post('lat')!==''||post('lon')!==''||$old['lat']!==null)||$p&&!inIndonesia($p))throw new DomainException('Periksa kedua koordinat pin Indonesia.');
  $changed=$p!=point($old['lat'],$old['lon']);
  $review=$changed&&$old['verified'];
  $verify=!$review&&post('verified')==='on';
  $note=post('note');
  if($verify&&(!$p||!$note||mb_strlen($note)>250))throw new DomainException('Isi pin dan sumber bukti verifikasi.');
  $db->beginTransaction();
  $s=sql('UPDATE dc SET lat=?,lon=?,is_active=?,verified=?,needs_review=?,verified_by=?,verified_at=IF(?,UTC_TIMESTAMP(),NULL),verification_note=?,revision=revision+1 WHERE id=? AND revision=?',[
   $p[0]??null,$p[1]??null,(int)(post('active')==='on'),(int)$verify,(int)($review||(!$verify&&$old['needs_review'])),$verify?$user['id']:null,(int)$verify,$note,$id,post('revision')]);
  if(!$s->rowCount()){$db->rollBack();throw new DomainException('Data berubah. Muat ulang sebelum menyimpan.');}
  audit($verify?'verify':'update',$id);
  $db->commit();
  $rows=masterRows();
  $notice=$old['name'].($review?' perlu diverifikasi ulang karena pin berubah.':' berhasil disimpan.');
 }
 if(in_array($action,['preview','search'])){
  $tab='search';
  $value=post('coordinates')?:post('location');
  $pin=parsePoint($value);
  if(!$pin)throw new DomainException(preg_match('~goo\.gl/~i',$value)?'Tautan pendek belum didukung. Buka Maps lalu salin koordinat pin.':'Pilih saran atau masukkan pin Indonesia yang valid. Pusat kamera @ tidak berlaku.');
  if($action==='search'){
   if(!isset($_SESSION['pin'])||$_SESSION['pin']!==$pin)throw new DomainException('Periksa pin terlebih dahulu.');
   if($cfg['routing']&&!limitHit('route'.$ip,20,60))$cfg['routing']='';
   $results[]=['label'=>'Rekomendasi terdekat','data'=>rankDC($pin,$rows,$cfg)];
  }else{
   $_SESSION['pin']=$pin;
   $_SESSION['pin_meta']=match(post('source')){
    'adjusted'=>[locationType('adjusted'),null],
    'local'=>[locationType('local'),null],
    default=>$_SESSION['quality'][pinText($pin)]??[locationType(post('coordinates')?'area':'manual'),null]
   };
  }
 }
 if($action==='bulk'){
  $tab='bulk';
  if(!limitHit('upload'.$ip,10,60))stop(429,'Tunggu satu menit.');
  foreach(readUpload($_FILES['file']??[]) as $i=>$r){
   $code=trim((string)($r[0]??''));
   $item=['line'=>$i+2,'label'=>mb_substr($code,0,64)];
   if(count($r)!==2||!preg_match('/^[a-z0-9][a-z0-9._-]{0,63}$/iD',$code))$item['error']='Gunakan dua kolom dan kode anonim alfanumerik.';
   elseif(!($p=parsePoint((string)$r[1])))$item['error']='Perlu ditinjau. Salin koordinat pin Indonesia atau cari secara individual.';
   else{
    $item['point']=$p;
    $item['data']=rankDC($p,$rows,['routing'=>'']);
   }
   $results[]=$item;
  }
  audit('import');
 }
}catch(DomainException $e){$error=$e->getMessage();}
$coverage=rankDC([0,0],$rows,['routing'=>'']);
$tiles=getenv('SGM_TILES')==='1';

