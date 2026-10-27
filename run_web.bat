@echo off
setlocal
title KHOI CHAY HE THONG TIEM THUOC THANH DONG (XAMPP)
color 0B
echo ========================================================
echo   HE THONG QUAN LY TIEM THUOC THANH DONG (XAMPP)
echo ========================================================
echo.
echo Mo XAMPP Control Panel va bat Apache neu chua chay.
echo.

if exist "%SystemDrive%\xampp\xampp-control.exe" (
    start "" "%SystemDrive%\xampp\xampp-control.exe"
) else (
    echo Khong tim thay XAMPP tai "%SystemDrive%\xampp".
    echo Hay mo XAMPP Control Panel tu thu muc cai dat XAMPP.
)

echo.
echo Sau khi Apache da chay, nhan phim bat ky de mo website:
echo http://localhost/WebPharmacy/webphramacy/
pause >nul
start "" "http://localhost/WebPharmacy/webphramacy/"
endlocal
