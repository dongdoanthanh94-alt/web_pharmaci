@echo off
setlocal
title KHOI CHAY HE THONG TIEM THUOC THANH DONG (XAMPP)
color 0B
echo ========================================================
echo   HE THONG QUAN LY TIEM THUOC THANH DONG (PHP + MYSQL)
echo ========================================================
echo.
echo 1. Hay chac chan rang Apache va MySQL trong XAMPP da duoc bat (Start).
echo 2. Co so du lieu: pharmacy_management (quan ly qua phpMyAdmin).
echo.

if exist "%SystemDrive%\xampp\xampp-control.exe" (
    start "" "%SystemDrive%\xampp\xampp-control.exe"
) else (
    echo Khong tim thay XAMPP tai "%SystemDrive%\xampp".
    echo Hay mo XAMPP Control Panel tu thu muc cai dat XAMPP cua ban.
)

echo.
echo Nhan phim bat ky de mo website trong trinh duyet...
pause >nul
start "" "http://localhost/WebPharmacy/"
endlocal
