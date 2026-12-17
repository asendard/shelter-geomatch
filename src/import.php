<?php
function readUpload($u){
 if(($u['error']??1)!==0 || !is_uploaded_file($u['tmp_name']) || $u['size']>5000000)throw new DomainException('Pilih berkas maksimal 5 MB.');
 $path=$u['tmp_name'];
 $ext=strtolower(pathinfo($u['name'],PATHINFO_EXTENSION));
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
 $rows=[];
 if($ext==='csv'&&in_array($mime,['text/plain','text/csv','application/csv'])){
  $text=file_get_contents($path);
  if(str_contains($text,'<?')||str_contains($text,"\0")||!mb_check_encoding($text,'UTF-8'))throw new DomainException('Gunakan CSV UTF-8 tanpa skrip.');
  $f=fopen($path,'r');
  while(($r=fgetcsv($f,0,',','"',''))!==false && count($rows)<102)$rows[]=$r;
  fclose($f);
 }elseif($ext==='xlsx'&&in_array($mime,['application/zip','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])){
  try{
   require_once dirname(__DIR__).'/vendor/autoload.php';
   $zip=new ZipArchive();
   if($zip->open($path)!==true||$zip->numFiles>250)throw new Exception();
   $size=0;
   for($i=0;$i<$zip->numFiles;$i++)if(($size+=$zip->statIndex($i)['size'])>10000000)throw new Exception();
   $zip->close();
   $reader=new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
   $info=$reader->listWorksheetInfo($path)[0];
   if($info['totalRows']>101||$info['totalColumns']>2)throw new Exception();
   $reader->setLoadSheetsOnly([$info['worksheetName']])->setReadDataOnly(true);
   $sheet=$reader->load($path)->getSheet(0);
   if($sheet->getHighestRow()>101||$sheet->getHighestColumn()!=='B')throw new Exception();
   $rows=$sheet->toArray(null,false,false);
  }catch(Throwable){throw new DomainException('XLSX tidak valid. Gunakan dua kolom, maksimal 100 kandidat.');}
 }else throw new DomainException('Format tidak cocok. Gunakan CSV atau XLSX sesuai templat.');
 if(array_map(fn($v)=>strtolower(trim((string)$v,"\xEF\xBB\xBF \t\r\n")),array_shift($rows)??[])!==['kode','lokasi']||!$rows||count($rows)>100)throw new DomainException('Gunakan header kode,lokasi dengan 1–100 baris.');
 return $rows;
}
function safeCell($v){
 return preg_match('/^[\s\x00]*[=+@\-\t\r\n]/u',(string)$v)?"'".$v:$v;
}
function exportRows($results){
 $out=[['Baris','Kode','Titik','Status','Metode','DC 1','Km 1','DC 2','Km 2','DC 3','Km 3','WIB']];
 foreach($results as $r){
  $d=$r['data']??[];
  $row=[$r['line'],$r['label'],implode(',',$r['point']??[]),$r['error']??(empty($d['rows'])?'Kosong':'OK'),isset($d['method'])?($d['method']!=='haversine'?'jalan':'garis_lurus'):''];
  for($i=0;$i<3;$i++){
   $dc=$d['rows'][$i]??[];
   $row[]=$dc['name']??'';
   $row[]=$dc['road']??$dc['straight']??'';
  }
  $row[]=date('Y-m-d H:i:s');
  $out[]=array_map('safeCell',$row);
 }
 return $out;
}

