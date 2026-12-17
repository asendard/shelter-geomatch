param([switch]$Setup,[switch]$NewUser,[switch]$ConfigureApi,[switch]$ConfigureDb,
      [switch]$Operational,[switch]$Check,[ValidateRange(1024,65535)][int]$Port=8030)
$ErrorActionPreference='Stop'
Set-Location $PSScriptRoot
[Console]::OutputEncoding=[Text.UTF8Encoding]::new($false)
$homeDir=Join-Path $env:LOCALAPPDATA 'ShelterGeoMatch'
New-Item -ItemType Directory -Force -Path $homeDir | Out-Null
$api=Join-Path $homeDir 'geo-v4.dpapi'
$dbPath=Join-Path $homeDir 'mysql.xml'
Remove-Item Env:GEOAPIFY_API_KEY,Env:SGM_GEO_KEY -ErrorAction SilentlyContinue
if($ConfigureApi){
 $key=Read-Host 'Masukkan kunci Geoapify BARU setelah mencabut kunci lama' -AsSecureString
 if($key.Length -lt 12){throw 'Kunci terlalu pendek.'}
 ConvertFrom-SecureString $key | Set-Content -Encoding ascii $api
 Write-Host 'Kunci dilindungi DPAPI. Mulai ulang server lokal.'
 return
}
if($Setup){
 composer install --no-interaction --no-plugins --no-scripts
 if($LASTEXITCODE){throw 'Instalasi Composer gagal'}
}
if($ConfigureDb -or (!(Test-Path $dbPath) -and !$env:SGM_USER)){
 $name=Read-Host 'Pengguna MySQL lokal'
 $pass=Read-Host 'Sandi MySQL lokal (Enter bila kosong)' -AsSecureString
 [pscredential]::new($name,$pass) | Export-Clixml -Path $dbPath
}
if(Test-Path $dbPath){
 $cred=Import-Clixml $dbPath
 $env:SGM_USER=$cred.UserName
 $env:SGM_PASSWORD=$cred.GetNetworkCredential().Password
}
$schema=if($Operational){'sgm_operational'}else{'sgm_demo_local'}
$env:SGM_DEMO=if($Operational){'0'}else{'1'}
$env:SGM_DSN="mysql:host=127.0.0.1;dbname=$schema;charset=utf8mb4"
$env:SGM_TILES=if($Operational){'0'}else{'1'}
if($Operational){Remove-Item Env:OSRM_BASE_URL -ErrorAction SilentlyContinue}
$ini=(& php -r 'echo php_ini_loaded_file();' 2>$null | Select-Object -Last 1)
if($ini -and (Test-Path $ini) -and @(Select-String -Path $ini -Pattern '^\s*extension\s*=\s*"?(php_)?openssl(\.dll)?\b').Count -gt 1){
 Write-Warning "OpenSSL dimuat dua kali di $ini. PHP global tidak diubah."
}
try{
 if($Setup){
  foreach($op in 'init-local','migrate','seed-local'){
   php -d display_errors=0 setup.php $op
   if($LASTEXITCODE){throw "Tahap $op gagal. Periksa MySQL dan hak akun."}
  }
 }
 php -d display_errors=0 setup.php check
 if($LASTEXITCODE){throw 'Periksa MySQL, -ConfigureDb, dependensi, atau jalankan -Setup untuk skema baru.'}
 if($NewUser -or $Setup){
  $name=Read-Host 'Nama pengguna HR baru (Enter untuk memakai akun yang ada)'
  if($name){
   $secret=Read-Host 'Kata sandi HR baru (12-72 byte)' -AsSecureString
   $env:SGM_NEW_PASSWORD=[System.Net.NetworkCredential]::new('',$secret).Password
   php -d display_errors=0 setup.php user $name hr_lead
   if($LASTEXITCODE){throw 'Pembuatan akun gagal. Periksa nama unik dan sandi.'}
   Remove-Item Env:SGM_NEW_PASSWORD
  }
 }
 if((Test-Path $api) -and !$Operational){
  $env:SGM_GEO_KEY=[Net.NetworkCredential]::new('',(ConvertTo-SecureString (Get-Content -Raw $api).Trim())).Password
  Write-Host 'Geoapify dikonfigurasi untuk pengujian patokan umum.'
 }else{Write-Host 'Mode wilayah lokal. Gunakan -ConfigureApi untuk saran Geoapify pada demo.'}
 if($Check){return}
 Write-Host "Buka http://127.0.0.1:$Port/ ($schema). Hentikan dengan Ctrl+C."
 php -d display_errors=0 -d upload_max_filesize=5M -d post_max_size=6M -S "127.0.0.1:$Port" -t public
 if($LASTEXITCODE){throw 'Periksa apakah port masih digunakan oleh server lama.'}
}finally{
 Remove-Item Env:SGM_NEW_PASSWORD,Env:SGM_GEO_KEY,Env:SGM_PASSWORD,Env:SGM_USER -ErrorAction SilentlyContinue
}
