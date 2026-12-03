@echo off
setlocal EnableExtensions
title Kos Sync - Launcher

rem == Kos Sync - semua service dalam SATU jendela Windows Terminal ==
rem   Tab Web    : http://127.0.0.1:8881         (website, panel Kelola Kos, API /api/v1)
rem   Tab Log    : storage/logs/laravel.log secara real-time
rem   Tab Mobile : http://127.0.0.1:5180         <- aplikasi Flutter (debug web, hot reload)
rem   Tab Shell  : cmd kosong di folder proyek
rem   (opsional) Tab Queue : php artisan queue:work   -> set RUN_QUEUE=1
rem   (opsional) Tab Vite  : npm run dev              -> set RUN_VITE=1
rem
rem Port 5180 dipilih karena 5173 sudah dipakai Vite di proyek ini.

rem Folder proyek TANPA backslash di akhir.
rem (backslash di akhir akan meng-escape tanda kutip penutup argumen -d)
set "PROJ=%~dp0"
set "PROJ=%PROJ:~0,-1%"

set "MOBILE_DIR=%PROJ%\mobile"

set "API_HOST=127.0.0.1"
set "API_PORT=8881"
set "WEB_PORT=5180"
set "DB_PORT=5433"

rem 1 = ikut jalankan antrean email notifikasi / Vite dev server.
rem Hati-hati RUN_QUEUE=1 bila SMTP di .env asli: email data demo ikut terkirim.
set "RUN_QUEUE=0"
set "RUN_VITE=0"

rem Alamat yang diikat server web Flutter, sekaligus URL yang dibuka browser.
rem   127.0.0.1 -> dianjurkan; bisa dibuka browser mana pun di komputer ini.
rem   localhost -> Flutter hanya mengikat loopback IPv6 ([::1]), sehingga
rem                http://127.0.0.1 GAGAL dibuka.
rem   0.0.0.0   -> agar bisa dibuka dari browser HP di Wi-Fi yang sama
rem                (API_HOST juga 0.0.0.0 dan API_BASE_URL memakai IP LAN).
set "WEB_HOST=127.0.0.1"

rem Alamat API yang dipakai aplikasi Flutter saat debug web.
set "API_BASE_URL=http://%API_HOST%:%API_PORT%"

set "LOG=%PROJ%\storage\logs\laravel.log"

echo.
echo  ==========================================================
echo   Kos Sync - lingkungan pengembangan
echo  ==========================================================
echo.

rem == Prasyarat ==
set "GAGAL=0"

if not exist "%PROJ%\artisan" (
    echo  [X] File artisan tidak ditemukan di: %PROJ%
    set "GAGAL=1"
) else (
    echo  [OK] Folder Laravel: %PROJ%
)

if not exist "%MOBILE_DIR%\pubspec.yaml" (
    echo  [X] Folder mobile tidak ditemukan: %MOBILE_DIR%
    set "GAGAL=1"
) else (
    echo  [OK] Folder mobile : %MOBILE_DIR%
)

if not exist "%PROJ%\.env" (
    echo  [X] File .env belum ada. Salin dari .env.example lalu: php artisan key:generate
    set "GAGAL=1"
)

where php >nul 2>nul
if errorlevel 1 (
    echo  [X] php tidak ada di PATH. Butuh PHP 8.4.
    set "GAGAL=1"
) else (
    echo  [OK] PHP           : terpasang
)

rem Ada di PATH belum tentu bisa dipakai: bila SDK Flutter berada di drive
rem lepasan yang sedang terputus, perintahnya gagal dengan pesan membingungkan
rem "The system cannot find the drive specified". Jadi berkasnya dipastikan ada.
set "SDK="
for /f "delims=" %%F in ('where flutter 2^>nul') do if not defined SDK set "SDK=%%~dpF"

if not defined SDK (
    echo  [X] Flutter tidak ada di PATH.
    set "GAGAL=1"
) else (
    if not exist "%SDK%flutter.bat" (
        echo  [X] SDK Flutter tidak terjangkau di: %SDK%
        echo      Sering terjadi bila SDK ada di drive lepasan yang terputus.
        set "GAGAL=1"
    ) else (
        echo  [OK] Flutter       : %SDK%
    )
)

rem PostgreSQL harus sudah menyala; Laravel tidak bisa jalan tanpanya.
netstat -ano | findstr /R /C:":%DB_PORT% .*LISTENING" >nul 2>nul
if errorlevel 1 (
    echo  [X] PostgreSQL TIDAK mendengarkan di port %DB_PORT%.
    echo      Nyalakan servicenya, lalu jalankan ulang berkas ini.
    set "GAGAL=1"
) else (
    echo  [OK] PostgreSQL    : aktif di port %DB_PORT%
)

if "%GAGAL%"=="1" (
    echo.
    echo  Ada prasyarat yang belum terpenuhi. Perbaiki dulu yang bertanda [X].
    echo.
    pause
    exit /b 1
)

set "FLUTTER=%SDK%flutter.bat"

rem Aplikasi web Flutter (port WEB_PORT) memanggil API di port API_PORT:
rem origin-nya wajib terdaftar di CORS, kalau tidak semua request diblokir browser.
findstr /R /C:"^CORS_ALLOWED_ORIGINS=.*:%WEB_PORT%" "%PROJ%\.env" >nul 2>nul
if errorlevel 1 (
    echo.
    echo  [*] CORS belum mengizinkan http://%WEB_HOST%:%WEB_PORT%.
    echo      Tambahkan di .env lalu jalankan: php artisan config:clear
    echo      CORS_ALLOWED_ORIGINS=http://%API_HOST%:%API_PORT%,http://%WEB_HOST%:%WEB_PORT%
)

rem Port sudah dipakai? Kemungkinan server dari sesi sebelumnya masih hidup.
netstat -ano | findstr /R /C:":%API_PORT% .*LISTENING" >nul 2>nul
if not errorlevel 1 (
    echo.
    echo  [*] Port %API_PORT% sudah dipakai proses lain - tab Web mungkin gagal start.
)

netstat -ano | findstr /R /C:":%WEB_PORT% .*LISTENING" >nul 2>nul
if not errorlevel 1 (
    echo  [*] Port %WEB_PORT% sudah dipakai proses lain - tab Mobile mungkin gagal start.
)

rem Dependensi PHP & aset web.
if not exist "%PROJ%\vendor\autoload.php" (
    echo.
    echo  [*] Folder vendor belum ada. Menjalankan composer install...
    pushd "%PROJ%"
    call composer install --no-interaction
    popd
)

if "%RUN_VITE%"=="0" if not exist "%PROJ%\public\build\manifest.json" (
    echo.
    echo  [*] Aset web belum di-build. Menjalankan npm install + npm run build...
    pushd "%PROJ%"
    if not exist "%PROJ%\node_modules" call npm install
    call npm run build
    popd
)

rem Get-Content -Wait gagal bila berkasnya belum ada. Dibuat di sini supaya
rem perintah PowerShell di tab Log tidak perlu memakai tanda ";" -- wt.exe
rem memakai ";" sebagai pemisah antar-tab, jadi perintah yang mengandung ";"
rem akan terpotong dan sisanya diluncurkan sebagai tab baru yang gagal.
if not exist "%PROJ%\storage\logs" mkdir "%PROJ%\storage\logs" >nul 2>nul
if not exist "%LOG%" type nul > "%LOG%"

echo.
echo   Website  : http://%API_HOST%:%API_PORT%/
echo   Kelola   : http://%API_HOST%:%API_PORT%/admin/kos   (login pemilik)
echo   API      : http://%API_HOST%:%API_PORT%/api/v1/config
echo   Aplikasi : http://127.0.0.1:%WEB_PORT%   ^<- aplikasi Flutter, buka di browser
echo.
echo   Tunggu sampai tab "Mobile" menampilkan "is being served at", lalu buka
echo   alamat di atas. Bisa Chrome, Brave, Firefox - bahkan beberapa sekaligus,
echo   karena memakai -d web-server yang tidak mengikat diri ke satu browser.
echo.
echo   Di tab Mobile : r = hot reload   R = hot restart   q = berhenti
echo   Ukuran layar  : DevTools browser (F12) lalu Toggle device toolbar (Ctrl+Shift+M)
echo   Layar putih?  : buka pertama memang lama (kompilasi ^~1-2 menit). Bila tetap
echo                   putih setelah refresh, tekan R di tab Mobile atau q lalu
echo                   jalankan ulang perintahnya (sesi debug Flutter terputus).
echo.

set "MOBILE_CMD="%FLUTTER%" run -d web-server --web-hostname %WEB_HOST% --web-port %WEB_PORT% --dart-define=API_BASE_URL=%API_BASE_URL%"

where wt >nul 2>nul
if errorlevel 1 goto :fallback

set "EXTRA="
if "%RUN_QUEUE%"=="1" set "EXTRA=%EXTRA% ; new-tab --title Queue -d "%PROJ%" cmd /k php artisan queue:work --tries=3"
if "%RUN_VITE%"=="1" set "EXTRA=%EXTRA% ; new-tab --title Vite -d "%PROJ%" cmd /k npm run dev"

rem Judul tab tanpa spasi - parser wt lebih aman.
wt -w new new-tab --title Web -d "%PROJ%" cmd /k php artisan serve --host=%API_HOST% --port=%API_PORT% ; new-tab --title Log -d "%PROJ%" powershell -NoProfile -NoExit -Command "Get-Content -LiteralPath '%LOG%' -Wait -Tail 30" ; new-tab --title Mobile -d "%MOBILE_DIR%" cmd /k %MOBILE_CMD% %EXTRA% ; new-tab --title Shell -d "%PROJ%" cmd
goto :done

:fallback
rem Windows Terminal tidak ada - buka jendela terpisah seperti biasa.
start "Kos Sync - Web %API_PORT%" cmd /k "cd /d "%PROJ%" && php artisan serve --host=%API_HOST% --port=%API_PORT%"
start "Kos Sync - Log" powershell -NoProfile -NoExit -Command "Get-Content -LiteralPath '%LOG%' -Wait -Tail 30"
start "Kos Sync - Mobile %WEB_PORT%" cmd /k "cd /d "%MOBILE_DIR%" && %MOBILE_CMD%"
if "%RUN_QUEUE%"=="1" start "Kos Sync - Queue" cmd /k "cd /d "%PROJ%" && php artisan queue:work --tries=3"
if "%RUN_VITE%"=="1" start "Kos Sync - Vite" cmd /k "cd /d "%PROJ%" && npm run dev"

:done
echo  Selesai. Jendela ini boleh ditutup.
timeout /t 5 >nul
exit /b 0
