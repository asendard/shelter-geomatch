<?php
require_once __DIR__.'/import.php';
$results=[];
$pin=null;
$clients=sql('SELECT * FROM sgm_clients ORDER BY active DESC,id')->fetchAll();
$canStage=$admin && $tab==='master' && (!$isPost||in_array($action,['save','create'],true));
$available=array_values(array_filter($clients,fn($c)=>$c['active']||$canStage));
$clientId=filter_var($_GET['client']??($available[0]['id']??0),FILTER_VALIDATE_INT);
$client=array_column($available,null,'id')[$clientId]??null;
if(!$client)stop(403,'Klien tidak tersedia.');
if($isPost && post('client')!==(string)$clientId)stop(403,'Klien berubah. Muat ulang halaman.');
$reviewFile=__DIR__.'/../storage/review.json';
$drafts=($clientId===1&&getenv('SGM_DEMO')!=='1'&&is_file($reviewFile))?
    (json_decode(file_get_contents($reviewFile),true)?:[]):[];
$count=post('count')===''?'3':post('count');
$radius=post('radius');
$order=post('sort')?:'road';
$maxMinutes=$order==='minutes'?post('max_minutes'):'';
if($tab==='template'&&$bulk){
 header('Content-Type: text/csv');
 header('Content-Disposition: attachment; filename="geomatch.csv"');
 readfile(dirname(__DIR__).'/template.csv');exit;
}
if($action==='export'){
 $payload=post('payload');
 if(!hash_equals(hash_hmac('sha256',$clientId.'|'.$payload,$_SESSION['sign']??random_bytes(32)),post('sig')))stop(403,'Hasil tidak valid.');
 audit('export',null,null,$clientId);
 header('Content-Type: text/csv; charset=utf-8');
 header('Content-Disposition: attachment; filename="rekomendasi.csv"');
 $f=fopen('php://output','w');
 foreach(json_decode(base64_decode($payload),true) as $row)fputcsv($f,$row,',','"','');
 exit;
}
function masterRows($clientId){return sql('SELECT * FROM dc WHERE client_id=? ORDER BY name',[$clientId])->fetchAll();}
$rows=masterRows($clientId);
try{
 if($action==='create'){
  $tab='master';
  $name=post('name');$region=post('region');$url=post('url');
  if(!$name||mb_strlen($name)>150||!$region||mb_strlen($region)>80||strlen($url)>500||
    !preg_match('~^https://(?:maps\.app\.goo\.gl|goo\.gl|maps\.google\.com|www\.google\.com)/~i',$url))
    throw new DomainException('Periksa nama, wilayah dan tautan Google Maps.');
  if(sql('SELECT id FROM dc WHERE name=? AND client_id=?',[$name,$clientId])->fetchColumn())throw new DomainException('Nama lokasi sudah digunakan.');
  $db->beginTransaction();
  sql('INSERT INTO dc(client_id,name,region,maps_url) VALUES(?,?,?,?)',[$clientId,$name,$region,$url]);
  audit('create',(int)$db->lastInsertId(),null,$clientId);
  $db->commit();
  $rows=masterRows($clientId);
  $notice='Lokasi ditambahkan. Lengkapi dan verifikasi pin di bawah.';
 }
 if($action==='save'){
  if(!ctype_digit(post('id'))||!ctype_digit(post('revision')))throw new DomainException('Muat ulang data lokasi.');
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
  if(mb_strlen($note)>250||($verify&&(!$p||!$note)))throw new DomainException('Isi pin dan sumber bukti verifikasi.');
  $db->beginTransaction();
  $s=sql('UPDATE dc SET lat=?,lon=?,is_active=?,verified=?,needs_review=?,verified_by=?,verified_at=IF(?,UTC_TIMESTAMP(),NULL),verification_note=?,revision=revision+1 WHERE id=? AND revision=? AND client_id=?',[
   $p[0]??null,$p[1]??null,(int)(post('active')==='on'),(int)$verify,(int)($review||(!$verify&&$old['needs_review'])),$verify?$user['id']:null,(int)$verify,$note,$id,post('revision'),$clientId]);
  if(!$s->rowCount()){$db->rollBack();throw new DomainException('Data berubah. Muat ulang sebelum menyimpan.');}
  audit($verify?'verify':'update',$id,null,$clientId);
  $db->commit();
  $rows=masterRows($clientId);
  $notice=$old['name'].($review?' perlu diverifikasi ulang karena pin berubah.':' berhasil disimpan.');
 }
 $groups=locationGroups($rows,$drafts);
 if($action==='search'){
  $tab='search';
  $value=post('coordinates')?:post('location');
  $pin=parsePoint($value);
  if(!$pin)throw new DomainException(preg_match('~goo\.gl/~i',$value)?'Buka tautan pendek di Maps lalu salin koordinat pin.':'Pilih saran atau masukkan pin Indonesia yang valid. Salin koordinat pin, bukan pusat tampilan peta.');
  $meta=match(post('source')){
    'adjusted'=>[locationType('adjusted'),null],
    'local'=>[locationType('local'),null],
    'geo'=>$_SESSION['quality'][hash('sha256',pinText($pin))]??[locationType('area'),null],
    default=>[locationType('manual'),null]
  };
  if(!in_array($count,['1','3','5','10','all'],true)||($radius!==''&&(!is_numeric($radius)||$radius<=0||$radius>5000)))
    throw new DomainException('Periksa jumlah dan radius. Radius harus lebih dari 0 hingga 5.000 km.');
  if($cfg['routing']&&!limitHit('route'.$ip,20,60))$cfg['routing']='';
  $cfg['recommendations']=$count;
  if(!in_array($order,['road','minutes','straight'],true)||($maxMinutes!==''&&(!is_numeric($maxMinutes)||$maxMinutes<=0||$maxMinutes>10080)))
    throw new DomainException('Pilih urutan dan batas waktu yang valid (maksimal 10.080 menit).');
  $cfg['sort']=$order;
  $cfg['max_minutes']=$maxMinutes;
  $cfg['radius']=$radius;
  $results[]=['label'=>'Rekomendasi resmi','data'=>rankGroups($pin,$groups,$cfg,true)];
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
  audit('import',null,null,$clientId);
 }
}catch(DomainException $e){
 if($db->inTransaction())$db->rollBack();
 $error=$e->getMessage();
}
$groups??=locationGroups($rows,$drafts);
$tiles=getenv('SGM_TILES')==='1';
