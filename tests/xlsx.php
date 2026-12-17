<?php
require dirname(__DIR__).'/vendor/autoload.php';
$book=new PhpOffice\PhpSpreadsheet\Spreadsheet();
$book->getActiveSheet()->fromArray([['kode','lokasi'],['DEMO-1','-6.2,106.8']]);
(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('storage/test.xlsx');
