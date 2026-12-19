param([switch]$Setup,[switch]$CreateAdmin,[switch]$InviteTeam,[switch]$Migrate,[switch]$ConfigureApi,[switch]$ConfigureDb,
      [switch]$Operational,[switch]$Demo,[switch]$PublicLandmarks,[switch]$Check,[switch]$NoBrowser,
      [ValidateRange(1024,65535)][int]$Port=8031)
if($Demo -and $Operational){throw 'Pilih satu mode.'}
if($Demo -and !$PSBoundParameters.ContainsKey('Port')){$Port=8030}
if((!$Demo -and $Port -eq 8030) -or ($Demo -and $Port -eq 8031)){throw 'Port 8031 untuk operasional dan 8030 untuk demo.'}
$ErrorActionPreference='Stop'
$homeDir=Join-Path $env:LOCALAPPDATA 'ShelterGeoMatch'
New-Item -ItemType Directory -Force -Path $homeDir | Out-Null
$api=Join-Path $homeDir 'geo-v4.dpapi'
$dbPath=Join-Path $homeDir 'mysql.xml'
$schema=if($Demo){'sgm_demo_local'}else{'sgm_operational'}
$url="http://127.0.0.1:$Port/"
$phpExe=(Get-Command php.exe -CommandType Application -ErrorAction Stop | Select-Object -First 1).Source

# Pass secrets only in the child's environment. Never export them to the shell or browser.
function Start-GeoMatchPhp {
 param([Diagnostics.Process]$Process,[string]$Command,[switch]$Server,[Security.SecureString]$AdminSecret)
 $info=$Process.StartInfo
 $info.FileName=$phpExe
 $info.WorkingDirectory=$PSScriptRoot
 $info.UseShellExecute=$false
 $info.Arguments="-d display_errors=0 $Command"
 $info.RedirectStandardOutput=!$Server
 $info.RedirectStandardInput=$true
 $variables=$info.EnvironmentVariables
 try{
  foreach($key in 'GEOAPIFY_API_KEY','SGM_GEO_KEY','SGM_NEW_PASSWORD'){$variables.Remove($key)}
  if(!$Demo){$variables.Remove('OSRM_BASE_URL')}
  $variables['SGM_DSN']="mysql:host=127.0.0.1;dbname=$schema;charset=utf8mb4"
  $variables['SGM_DEMO']=if($Demo){'1'}else{'0'}
  $variables['SGM_TILES']='1'
  $variables['SGM_ENV']='local'
  if($dbCredential){
   $variables['SGM_USER']=$dbCredential.UserName
   $variables['SGM_PASSWORD']=$dbCredential.GetNetworkCredential().Password
  }
  if($AdminSecret){$variables['SGM_NEW_PASSWORD']=[Net.NetworkCredential]::new('',$AdminSecret).Password}
  if($Server -and $apiSecret){$variables['SGM_GEO_KEY']=[Net.NetworkCredential]::new('',$apiSecret).Password}
  if(!$Process.Start()){throw 'PHP tidak dapat dijalankan.'}
 }finally{
  # Windows copied this environment at process creation. Discard the launcher's copy now.
  $variables.Clear()
 }
}

function Invoke-GeoMatchPhp {
 param([string]$Command,[Security.SecureString]$AdminSecret)
 $process=[Diagnostics.Process]::new()
 try{
  Start-GeoMatchPhp -Process $process -Command $Command -AdminSecret $AdminSecret
  $output=$process.StandardOutput.ReadToEnd()
  $process.WaitForExit()
  if($process.ExitCode -ne 0){throw "PHP gagal (exit $($process.ExitCode)). Periksa pesan PHP di atas."}
  if($output){$output.TrimEnd()}
 }finally{$process.Dispose()}
}

function Test-GeoMatchLogin {
 # Do not follow redirects or send this local readiness request through a proxy.
 $request=[Net.HttpWebRequest]::Create($url)
 $request.Proxy=$null
 $request.AllowAutoRedirect=$false
 $request.KeepAlive=$false
 $request.Timeout=1500
 $request.ReadWriteTimeout=1500
 $response=$reader=$null
 try{
  $response=$request.GetResponse()
  $reader=[IO.StreamReader]::new($response.GetResponseStream())
  $html=$reader.ReadToEnd()
  return [int]$response.StatusCode -eq 200 -and $html.Contains('Shelter GeoMatch') -and
         $html.Contains('name="username"') -and $html.Contains('name="csrf"')
 }catch [Net.WebException]{
  if($_.Exception.Response){
   $response=$_.Exception.Response
   throw "Aplikasi mengembalikan HTTP $([int]$response.StatusCode). Periksa MySQL dan konfigurasi lokal."
  }
  return $false
 }finally{
  if($reader){$reader.Dispose()}
  if($response){$response.Dispose()}
 }
}

function Invoke-GeoMatchServer {
 $listeners=[Net.NetworkInformation.IPGlobalProperties]::GetIPGlobalProperties().GetActiveTcpListeners()
 if($listeners | Where-Object {$_.Port -eq $Port -and $_.Address.ToString() -in '127.0.0.1','0.0.0.0'}){
  throw "Port $Port sudah dipakai. Hentikan server lama dengan Ctrl+C di terminalnya, lalu jalankan kembali."
 }
 $openBrowser=!$NoBrowser
 foreach($attempt in 1..2){
  $server=[Diagnostics.Process]::new()
  try{
   Start-GeoMatchPhp -Process $server -Server -Command "-d upload_max_filesize=5M -d post_max_size=6M -S 127.0.0.1:$Port -t public"
   $timer=[Diagnostics.Stopwatch]::StartNew()
   while(!$server.WaitForExit(150)){
    if(Test-GeoMatchLogin){
     if($server.WaitForExit(350)){break}
     Write-Host "Siap (HTTP 200): $url ($schema). Biarkan terminal ini terbuka. Hentikan dengan Ctrl+C."
     if($openBrowser){
      $openBrowser=$false
      try{Start-Process -FilePath $url}
      catch{Write-Warning "Browser tidak terbuka. Buka $url secara manual."}
     }
     # Poll the owned process so PowerShell can deliver Ctrl+C and run finally.
     while(!$server.WaitForExit(250)){}
     break
    }
    if($timer.Elapsed.TotalSeconds -gt 15){throw "Halaman masuk belum siap di $url Periksa log PHP."}
   }
   # Retry one immediate clean exit. Never mask a real PHP error or loop on failure.
   if($server.ExitCode -ne 0 -or $attempt -eq 2 -or $timer.Elapsed.TotalSeconds -gt 5){
    throw "Server PHP berhenti (exit $($server.ExitCode)). Periksa log PHP dan port $Port."
   }
   Write-Warning 'PHP berhenti terlalu cepat dengan kode 0. Mencoba sekali lagi.'
   Start-Sleep -Milliseconds 400
  }finally{
   try{
    if($server.StartInfo.FileName -and !$server.HasExited){
     $server.Kill()
     $server.WaitForExit()
    }
   }catch [InvalidOperationException]{
    # No running process if launch failed or PHP already shut down.
   }finally{$server.Dispose()}
  }
 }
}

$dbCredential=$apiSecret=$null
try{
 if($ConfigureApi){
  $apiSecret=Read-Host 'Masukkan kunci Geoapify BARU setelah mencabut kunci lama' -AsSecureString
  if($apiSecret.Length -lt 12){throw 'Kunci terlalu pendek.'}
  ConvertFrom-SecureString $apiSecret | Set-Content -Encoding ascii -LiteralPath $api
  Write-Host 'Kunci dilindungi DPAPI. Mulai ulang server lokal.'
  return
 }
 if($Setup -and !(Test-Path -LiteralPath (Join-Path $PSScriptRoot 'vendor/autoload.php'))){
  Push-Location -LiteralPath $PSScriptRoot
  try{
   composer install --no-interaction --no-plugins --no-scripts
   if($LASTEXITCODE){throw 'Instalasi Composer gagal'}
  }finally{Pop-Location}
 }
 if($ConfigureDb -or (!(Test-Path -LiteralPath $dbPath) -and !$env:SGM_USER)){
  $name=Read-Host 'Pengguna MySQL lokal'
  $dbCredential=[pscredential]::new($name,(Read-Host 'Sandi MySQL lokal (Enter bila kosong)' -AsSecureString))
  $dbCredential | Export-Clixml -LiteralPath $dbPath
 }elseif(Test-Path -LiteralPath $dbPath){
  $dbCredential=Import-Clixml -LiteralPath $dbPath
 }
 $ini=Invoke-GeoMatchPhp '-r "echo php_ini_loaded_file();"'
 if($ini -and (Test-Path -LiteralPath $ini)){
  $duplicate=@(Select-String -LiteralPath $ini -Pattern '^\s*extension\s*=\s*"?(php_)?openssl(\.dll)?\b')
  if($duplicate.Count -gt 1){Write-Warning "OpenSSL dimuat ganda di $ini (baris $($duplicate.LineNumber -join ', ')). PHP global tidak diubah."}
 }
 if($Setup){
  foreach($op in 'init-local','migrate','seed-local'){Invoke-GeoMatchPhp "setup.php $op"}
 }
 if($Migrate -and !$Setup){Invoke-GeoMatchPhp 'setup.php migrate'}
 Invoke-GeoMatchPhp 'setup.php check'
 if($InviteTeam){Invoke-GeoMatchPhp 'setup.php invite-team'}
 if($CreateAdmin){
  $name=Read-Host 'Nama unik administrator IT yang sudah disahkan'
  if($name -notmatch '^[a-zA-Z0-9_.-]{3,64}$'){throw 'Periksa nama pengguna.'}
  $secret=Read-Host 'Kata sandi pribadi administrator (12-72 byte)' -AsSecureString
  try{Invoke-GeoMatchPhp "setup.php admin $name" -AdminSecret $secret}
  finally{$secret.Dispose()}
 }
 if(Test-Path -LiteralPath $api){
  $apiSecret=ConvertTo-SecureString (Get-Content -Raw -LiteralPath $api).Trim()
  Write-Host 'Geoapify dikonfigurasi untuk patokan umum.'
 }else{Write-Host 'Mode wilayah lokal. Gunakan -ConfigureApi untuk saran Geoapify.'}
 if(!$Check){Invoke-GeoMatchServer}
}finally{
 if($apiSecret){$apiSecret.Dispose()}
 if($dbCredential){$dbCredential.Password.Dispose()}
}
