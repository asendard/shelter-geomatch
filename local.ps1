param([switch]$Setup,[switch]$NewUser,[int]$Port=8030)
$ErrorActionPreference='Stop'
Set-Location $PSScriptRoot
$env:SGM_DEMO='1'
$env:SGM_DSN='mysql:host=127.0.0.1;dbname=sgm_demo_local;charset=utf8mb4'
if(!$env:SGM_USER){
 $env:SGM_USER=Read-Host 'Pengguna MySQL lokal'
 $secret=Read-Host 'Sandi MySQL (Enter bila kosong)' -AsSecureString
 $env:SGM_PASSWORD=[System.Net.NetworkCredential]::new('',$secret).Password
}
if($Setup){
 composer install --no-interaction --no-plugins --no-scripts
 if($LASTEXITCODE){throw 'Instalasi Composer gagal'}
 php setup.php init-local
 if($LASTEXITCODE){throw 'Pembuatan database lokal gagal'}
 php setup.php migrate
 if($LASTEXITCODE){throw 'Migrasi gagal'}
 php setup.php demo
 if($LASTEXITCODE){throw 'Seed simulasi gagal'}
}
if($NewUser -or $Setup){
 $name=Read-Host 'Nama pengguna HR baru (huruf kecil dan angka, 3–64 karakter)'
 $secret=Read-Host 'Buat kata sandi HR (12–72 byte)' -AsSecureString
 $env:SGM_NEW_PASSWORD=[System.Net.NetworkCredential]::new('',$secret).Password
 try {
  php setup.php user $name hr_lead
  if($LASTEXITCODE){throw 'Gagal membuat akun. Ulangi dengan -NewUser dan nama unik.'}
 } finally { Remove-Item Env:SGM_NEW_PASSWORD -ErrorAction SilentlyContinue }
}
Write-Host "Buka http://127.0.0.1:$Port/ lalu gunakan pin sintetis -6.2,106.8"
php -d display_errors=0 -d upload_max_filesize=5M -d post_max_size=6M -S "127.0.0.1:$Port" -t public
