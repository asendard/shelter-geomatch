param([switch]$Setup,[switch]$CreateAdmin,[switch]$InviteTeam,[switch]$Migrate,[switch]$ConfigureApi,[switch]$ConfigureDb,
      [switch]$Operational,[switch]$Demo,[switch]$PublicLandmarks,[switch]$Check,[ValidateRange(1024,65535)][int]$Port=8031)
if($Demo -and $Operational){throw 'Pilih satu mode.'}
if($Demo){$Operational=$false;if(!$PSBoundParameters.ContainsKey('Port')){$Port=8030}}
else{$Operational=$true}
if(($Operational -and $Port -eq 8030) -or ($Demo -and $Port -eq 8031)){throw 'Port 8031 untuk operasional dan 8030 untuk demo.'}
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
if($Setup -and !(Test-Path 'vendor/autoload.php')){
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
$env:SGM_TILES='1'
$env:SGM_ENV='local'
if($Operational){Remove-Item Env:OSRM_BASE_URL -ErrorAction SilentlyContinue}
$phpExe=(Get-Command php.exe -CommandType Application -ErrorAction Stop | Select-Object -First 1).Source
function Invoke-GeoMatchPhp {
 # Windows PowerShell 5.1 can turn native stderr into terminating NativeCommandError.
 # Keep stderr visible and use the process exit code for failure.
 $ErrorActionPreference='Continue'
 $PSNativeCommandUseErrorActionPreference=$false
 $global:LASTEXITCODE=$null
 & $phpExe -d display_errors=0 @args
 if($null -eq $LASTEXITCODE){throw 'PHP tidak dapat dijalankan.'}
 if($LASTEXITCODE -ne 0){throw "PHP gagal (exit $LASTEXITCODE). Periksa pesan PHP di atas."}
}
try{
 $ini=Invoke-GeoMatchPhp -r 'echo php_ini_loaded_file();'
if($ini -and (Test-Path $ini) -and @(Select-String -Path $ini -Pattern '^\s*extension\s*=\s*"?(php_)?openssl(\.dll)?\b').Count -gt 1){
 Write-Warning "OpenSSL dimuat dua kali di $ini. PHP global tidak diubah."
}
 if($Setup){
  foreach($op in 'init-local','migrate','seed-local'){
   Invoke-GeoMatchPhp setup.php $op
  }
 }
 if($Migrate -and !$Setup){Invoke-GeoMatchPhp setup.php migrate}
 Invoke-GeoMatchPhp setup.php check
 if($InviteTeam){Invoke-GeoMatchPhp setup.php invite-team}
 if($CreateAdmin){
  $name=Read-Host 'Nama unik administrator IT yang sudah disahkan'
  if($name -notmatch '^[a-zA-Z0-9_.-]{3,64}$'){throw 'Periksa nama pengguna.'}
  $secret=Read-Host 'Kata sandi pribadi administrator (12-72 byte)' -AsSecureString
  $env:SGM_NEW_PASSWORD=[System.Net.NetworkCredential]::new('',$secret).Password
  Invoke-GeoMatchPhp setup.php admin $name
  Remove-Item Env:SGM_NEW_PASSWORD
 }
 if(Test-Path $api){
  $env:SGM_GEO_KEY=[Net.NetworkCredential]::new('',(ConvertTo-SecureString (Get-Content -Raw $api).Trim())).Password
  Write-Host 'Geoapify dikonfigurasi untuk patokan umum.'
 }else{Write-Host 'Mode wilayah lokal. Gunakan -ConfigureApi untuk saran Geoapify.'}
 if($Check){return}
 Write-Host "Buka http://127.0.0.1:$Port/ ($schema). Hentikan dengan Ctrl+C."
 Invoke-GeoMatchPhp -d upload_max_filesize=5M -d post_max_size=6M -S "127.0.0.1:$Port" -t public
}finally{
 Remove-Item Env:SGM_NEW_PASSWORD,Env:SGM_GEO_KEY,Env:SGM_PASSWORD,Env:SGM_USER -ErrorAction SilentlyContinue
}
