@echo off
setlocal EnableExtensions
title Certificate portal - start everything
cd /d "%~dp0"

rem ---------------------------------------------------------------------------
rem  Starts, in this order:  Apache + MySQL (XAMPP), then the Python verifier.
rem  Ganache is a normal program with a window - open it yourself; this only checks it.
rem  Safe to run more than once: anything already running is left alone.
rem  This file lives in the project folder, e.g. C:\xampp\htdocs\university
rem ---------------------------------------------------------------------------

set "PORT=8000"
set "XAMPP=%~dp0..\.."
for %%I in ("%XAMPP%") do set "XAMPP=%%~fI"

echo.
echo === 1/4  Python ===
set "PYCMD="
rem Prefer a Python that the packages have ready-made installers for (3.13, 3.12, 3.11).
rem Very new versions (for example 3.15) often have none yet and the install fails.
for %%V in (3.13 3.12 3.11) do (
    if not defined PYCMD (
        py -%%V --version >nul 2>&1 && set "PYCMD=py -%%V"
    )
)
if not defined PYCMD (
    py -3 --version >nul 2>&1 && set "PYCMD=py -3"
)
if not defined PYCMD (
    python --version >nul 2>&1 && set "PYCMD=python"
)
if not defined PYCMD (
    echo Python was not found. Install Python 3.13 or 3.12 from python.org
    echo and tick "Add python.exe to PATH" in the installer, then run this again.
    goto :fail
)
%PYCMD% --version

rem The verifier gets its own private package folder (verifier\.venv), so nothing is
rem installed into your main Python.
if not exist "verifier\.venv\Scripts\python.exe" (
    echo First run: creating verifier\.venv and installing the packages. This can take a minute...
    %PYCMD% -m venv "verifier\.venv"
    if errorlevel 1 goto :fail
    "verifier\.venv\Scripts\python.exe" -m pip install --disable-pip-version-check -q -r "verifier\requirements.txt"
    if errorlevel 1 (
        echo Installing the packages failed. Check your internet connection and run this again.
        rmdir /s /q "verifier\.venv" >nul 2>&1
        goto :fail
    )
)

echo.
echo === 2/4  Apache and MySQL ===
netstat -ano | findstr /R /C:":80 .*LISTENING" >nul
if errorlevel 1 (
    if exist "%XAMPP%\apache_start.bat" (
        echo Starting Apache...
        start "Apache" /min cmd /c "cd /d "%XAMPP%" && apache_start.bat"
    ) else (
        echo apache_start.bat was not found - start Apache from the XAMPP Control Panel.
    )
) else (
    echo Apache is already running.
)
netstat -ano | findstr /R /C:":3306 .*LISTENING" >nul
if errorlevel 1 (
    if exist "%XAMPP%\mysql_start.bat" (
        echo Starting MySQL...
        start "MySQL" /min cmd /c "cd /d "%XAMPP%" && mysql_start.bat"
    ) else (
        echo mysql_start.bat was not found - start MySQL from the XAMPP Control Panel.
    )
) else (
    echo MySQL is already running.
)

echo.
echo === 3/4  Ganache ===
netstat -ano | findstr /R /C:":7545 .*LISTENING" >nul
if errorlevel 1 (
    echo WARNING: nothing is listening on port 7545. Open Ganache and start your workspace.
    echo          Until then, the verify page will say "Could Not Verify Right Now".
) else (
    echo Ganache is running on port 7545.
)

echo.
echo === 4/4  Python verifier ===
netstat -ano | findstr /R /C:":%PORT% .*LISTENING" >nul
if not errorlevel 1 (
    echo Something is already listening on port %PORT% - assuming it is the verifier.
    goto :check
)
start "Certificate verifier" /min cmd /c "cd /d "%~dp0verifier" && ".venv\Scripts\python.exe" -m uvicorn app:app --host 127.0.0.1 --port %PORT% >> verifier.log 2>&1"

:check
set /a TRIES=0
:wait
powershell -NoProfile -Command "try { $r = Invoke-RestMethod -Uri 'http://127.0.0.1:%PORT%/health' -TimeoutSec 2; if ($r.ok) { exit 0 } else { exit 1 } } catch { exit 1 }" >nul 2>&1
if not errorlevel 1 goto :up
set /a TRIES+=1
if %TRIES% GEQ 20 goto :down
timeout /t 1 /nobreak >nul
goto :wait

:up
echo The verifier is running at http://127.0.0.1:%PORT%
echo.
echo All done. Close this window whenever you like; everything keeps running.
echo To stop the verifier later, run stop-all.bat
echo.
pause
exit /b 0

:down
echo The verifier did not start. Look at verifier\verifier.log for the reason.
echo Until it runs, the website uses its built-in PHP check instead (VERIFIER_MODE is "auto").
goto :fail

:fail
echo.
pause
exit /b 1
