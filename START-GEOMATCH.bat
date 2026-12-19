@echo off
setlocal
title Shelter GeoMatch
rem Use the Windows PowerShell modules even when launched from PowerShell 7.
set "PSModulePath=%SystemRoot%\System32\WindowsPowerShell\v1.0\Modules"
"%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe" -NoLogo -NoProfile -ExecutionPolicy RemoteSigned -File "%~dp0local.ps1"
if errorlevel 1 (
  echo Periksa pesan di atas sebelum mencoba lagi.
  pause
  exit /b 1
)
endlocal
