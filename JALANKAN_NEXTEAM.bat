@echo off
setlocal
chcp 65001 >nul
title NEXTEAM - Jalankan Demo
cd /d "%~dp0"

REM =====================================================
REM  1. Cari PHP (PATH dulu, kalau tidak ada pakai FlyEnv)
REM =====================================================
set "PHP=php"
where php >nul 2>nul
if errorlevel 1 set "PHP=C:\Users\Pongo\AppData\Local\Programs\FlyEnv-Data\app\php-8.5.12\php.exe"

if not "%PHP%"=="php" if not exist "%PHP%" (
    echo [X] PHP tidak ditemukan.
    echo     Install PHP atau sesuaikan path di dalam file BAT ini.
    pause
    exit /b 1
)

REM Port bisa diganti: JALANKAN_NEXTEAM.bat 8080
set "PORT=%~1"
if "%PORT%"=="" set "PORT=8000"

echo =====================================================
echo    NEXTEAM - SERVER DEMO
echo =====================================================
echo    Alamat : http://127.0.0.1:%PORT%
echo.
echo    AKUN LOGIN DEMO
echo    -------------------------------------------------
echo    Admin       : admin@nexteam.local   / password
echo    Dosen       : dosen1@nexteam.local  / password
echo    Mahasiswa   : siswa1@nexteam.local  / password
echo    -------------------------------------------------
echo    Tekan Ctrl+C untuk menghentikan server.
echo =====================================================
echo.

REM =====================================================
REM  2. Buka browser otomatis (kecuali NEXTEAM_NO_BROWSER=1)
REM =====================================================
if not defined NEXTEAM_NO_BROWSER (
    start "" powershell -NoProfile -WindowStyle Hidden -Command "Start-Sleep -Seconds 3; Start-Process 'http://127.0.0.1:%PORT%'"
)

REM =====================================================
REM  3. Jalankan server
REM =====================================================
if /i "%PHP%"=="php" (
    php artisan serve --port=%PORT%
) else (
    "%PHP%" artisan serve --port=%PORT%
)

echo.
echo Server berhenti.
pause
