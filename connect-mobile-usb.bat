@echo off
setlocal

where.exe adb >nul 2>&1
if errorlevel 1 (
    echo adb tidak ditemukan. Pastikan Android SDK Platform-Tools terpasang dan adb ada di PATH.
    pause
    exit /b 1
)

echo Perangkat Android yang terhubung:
adb devices
echo.

adb reverse tcp:8080 tcp:8080
if errorlevel 1 goto failed
adb reverse tcp:5173 tcp:5173
if errorlevel 1 goto failed

echo.
echo Penerusan port USB aktif untuk Laravel 8080 dan Vite 5173.
echo Pastikan server Laravel dan Vite sudah berjalan di laptop.
echo Buka Chrome Android ke: http://localhost:8080
echo.
adb reverse --list
pause
exit /b 0

:failed
echo.
echo Gagal meneruskan port. Pastikan USB debugging diizinkan pada ponsel dan perangkat berstatus device pada perintah adb devices.
pause
exit /b 1
