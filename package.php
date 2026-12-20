<?php
// Build from a clean composer install --no-dev using the locked production packages.
if(PHP_SAPI!=='cli')exit;
chdir(__DIR__);
$packages=json_decode(file_get_contents('vendor/composer/installed.json'),true,512,JSON_THROW_ON_ERROR);
$locked=json_decode(file_get_contents('composer.lock'),true,512,JSON_THROW_ON_ERROR);
$expected=array_column($locked['packages'],'version','name');
$actual=array_column($packages['packages'],'version','name');
ksort($expected);ksort($actual);
if($actual!==$expected)throw new RuntimeException('Dependensi berbeda dari composer.lock.');
$files=['composer.json','composer.lock','.env.example','setup.php','config.php','engine.php',
 'schema.sql','migrations/001.sql','migrations/002.php','template.csv',
 'docs/DEPLOY.md','docs/ADMIN-GUIDE.md','docs/HR-GUIDE.md','docs/BACKUP-RESTORE.md',
 'docs/RELEASE-REPORT.md','docs/TEST-REPORT.md','docs/ASSETS.md'];
foreach(['index.php','health.php','geoapify.php','pin.svg','autocomplete.js','style.css','jakarta.json',
 'leaflet-LICENSE.txt','leaflet.css','leaflet.js'] as $name)$files[]='public/'.$name;
foreach(['accounts','admin-view','admin','auth','credits','db','import','master','password-view',
 'provider','results-view','search-view','workspace'] as $name)$files[]='src/'.$name.'.php';
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator('vendor',FilesystemIterator::SKIP_DOTS)) as $entry){
 $path=str_replace('\\','/',$entry->getPathname());
 if($entry->isLink()||preg_match('~/(?:\.|tests?/|samples?/|examples?/|docs?/|build/|benchmarks?/)~i',$path))continue;
 if(preg_match('~^vendor/(?:autoload.php|composer/[^/]+)$~',$path)||
   preg_match('~/(?:src|language)/|/(?:LICENSE[^/]*|COPYING[^/]*|composer\.json)$~i',$path))$files[]=$path;
}
if(trim(file_get_contents('template.csv'))!=='kode,lokasi')throw new RuntimeException('Templat berisi data.');
if(!is_dir('dist'))mkdir('dist',0700);
$dest='dist/shelter-geomatch-v1.0.1.zip';
$zip=new ZipArchive();
if($zip->open($dest,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('ZIP');
sort($files);
foreach($files as $path){
 if(!is_file($path)||is_link($path)||!$zip->addFile($path,$path))throw new RuntimeException($path);
}
if(!$zip->close())throw new RuntimeException('Penulisan ZIP gagal.');
file_put_contents($dest.'.sha256',hash_file('sha256',$dest).'  '.basename($dest).PHP_EOL);
echo count($files)." files packaged\n";
