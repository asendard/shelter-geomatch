$ErrorActionPreference='Stop'
$before=@(Get-ChildItem Env: | Where-Object Name -like 'SGM_*' | Select-Object -ExpandProperty Name)
. (Join-Path $PSScriptRoot '..\local.ps1') -Check -Port 8057 -NoBrowser
$after=@(Get-ChildItem Env: | Where-Object Name -like 'SGM_*' | Select-Object -ExpandProperty Name)
if(($before -join ',') -ne ($after -join ',')){throw 'Shell retained new variables'}
Write-Host 'Check-only mode: no new SGM environment variables PASS'
# Replace only the server command with a PHP process that exits before readiness.
function Start-GeoMatchPhp {
 param([Diagnostics.Process]$Process,[string]$Command,[switch]$Server)
 $script:tries++
 $Process.StartInfo.FileName=$phpExe
 $Process.StartInfo.Arguments='-n -r "exit('+$script:code+');"'
 $Process.StartInfo.UseShellExecute=$false
 [void]$Process.Start()
}
foreach($code in @(0,7)){
 $script:tries=0
 try{Invoke-GeoMatchServer;throw 'Unexpected success'}
 catch{
  if($_.Exception.Message -notlike "*exit $code*"){throw}
  if(($code -eq 0 -and $script:tries -ne 2) -or ($code -eq 7 -and $script:tries -ne 1)){throw 'Unexpected retry count'}
  Write-Host "Simulated child exit $code, attempts $script:tries, startup failed as expected PASS"
 }
}
