$ErrorActionPreference='Stop'
Set-Location (Join-Path $PSScriptRoot '..')
$env:NODE_PATH=(Resolve-Path storage/node_modules).Path
$env:TEST_NAME='qa'+[guid]::NewGuid().ToString('N').Substring(0,12)
$env:SGM_NEW_PASSWORD=[guid]::NewGuid().ToString('N')
$env:SGM_ENV='local'
$cred=Import-Clixml (Join-Path $env:LOCALAPPDATA 'ShelterGeoMatch\mysql.xml')
$env:SGM_USER=$cred.UserName
$env:SGM_PASSWORD=$cred.GetNetworkCredential().Password
Remove-Item Env:SGM_GEO_KEY,Env:SGM_SMTP_HOST,Env:OSRM_BASE_URL -ErrorAction SilentlyContinue
try {
 node tests/server.cjs
 if($LASTEXITCODE){throw 'QA gagal'}
} finally { Remove-Item Env:SGM_NEW_PASSWORD,Env:SGM_PASSWORD,Env:SGM_USER -ErrorAction SilentlyContinue }
