@echo off
cd /d "%~dp0"
echo Mengekspor website statis ke folder docs/...
php -d display_startup_errors=0 -d extension=mbstring -d extension=fileinfo export-static.php
echo.
echo Selesai! Selanjutnya Anda bisa commit dan push folder docs/ ke GitHub.
pause
