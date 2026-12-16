@echo off
cd /d "%~dp0public"
set PHP=C:\xampp\php\php.exe
start "" http://localhost:8123
echo AI Video: http://localhost:8123  (close this window to stop)
"%PHP%" -d upload_max_filesize=64M -d post_max_size=64M -S 127.0.0.1:8123 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
pause
