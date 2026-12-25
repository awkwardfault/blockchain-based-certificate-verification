@echo off
setlocal EnableExtensions
title Certificate portal - stop the verifier
set "PORT=8000"

rem Stops only the Python verifier. Apache, MySQL and Ganache are left running.
echo Stopping the Python verifier on port %PORT% ...
powershell -NoProfile -Command "$c = Get-NetTCPConnection -LocalPort %PORT% -State Listen -ErrorAction SilentlyContinue; if (-not $c) { Write-Host 'Nothing was running on that port.'; exit 0 }; $c | ForEach-Object { Stop-Process -Id $_.OwningProcess -Force }; Write-Host 'Stopped.'"
echo.
pause
