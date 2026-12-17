@echo off
cd /d "%~dp0"
echo ==================================================
echo   Portfolio Local Server
echo   Website : http://localhost:8000
echo   Admin   : http://localhost:8000/admin/login.php
echo   Tekan Ctrl+C untuk menghentikan server.
echo ==================================================
echo.
php -d display_startup_errors=0 -d extension=mbstring -d extension=fileinfo -d upload_max_filesize=200M -d post_max_size=256M -d max_file_uploads=30 -S localhost:8000
pause
