$ErrorActionPreference='Stop'
Set-Location (Join-Path $PSScriptRoot '..')
if ($env:SGM_DSN -notmatch '^mysql:host=127\.0\.0\.1;dbname=sgm_demo_qa[a-z0-9]+;charset=utf8mb4$' -or $env:SGM_DEMO -ne '1') { throw 'Gunakan skema demo QA kosong sesuai README.' }
$env:NODE_PATH=(Resolve-Path storage/node_modules).Path
$env:TEST_NAME='qa'+[guid]::NewGuid().ToString('N').Substring(0,6)
$env:SGM_NEW_PASSWORD=[guid]::NewGuid().ToString('N')
try {
 foreach($role in 'hr_lead','hr_staff','it_admin'){
  php setup.php user "$env:TEST_NAME$role" $role
  if($LASTEXITCODE){throw 'User QA gagal'}
 }
 php tests/budget.php
 if($LASTEXITCODE){throw "Budget gagal"}
 php tests/xlsx.php
 node tests/server.cjs
 if($LASTEXITCODE){throw 'UI gagal'}
} finally { Remove-Item Env:SGM_NEW_PASSWORD -ErrorAction SilentlyContinue }


