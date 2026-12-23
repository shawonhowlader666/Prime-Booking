@echo off
rem Demo of Prime PMS on this computer. Uses its own database (prime_pms_demo), never the real one.
rem   demo.bat          start; the first time it also makes the demo hotel
rem   demo.bat fresh    throw the demo data away and make it again, with today's dates
setlocal
cd /d "%~dp0"
set DB_CONNECTION=mysql
set DB_DATABASE=prime_pms_demo
set APP_ENV=local
set APP_URL=http://127.0.0.1:8090
set MAIL_MAILER=log
set QUEUE_CONNECTION=sync
set CACHE_STORE=database
set SESSION_DRIVER=file
set SESSION_COOKIE=prime_pms_demo
set SESSION_SECURE_COOKIE=false
if "%DEMO_PASSWORD%"=="" set DEMO_PASSWORD=Demo-pass-2026
if exist bootstrap\cache\config.php (
  echo The settings are cached, so the demo could reach the real database. Run: php artisan config:clear
  exit /b 1
)
set FOUND=
for /f "delims=" %%d in ('php artisan tinker --execute="echo DB::getDatabaseName();"') do set FOUND=%%d
if not "%FOUND%"=="prime_pms_demo" (
  echo Stopped: the database is "%FOUND%", not prime_pms_demo. Is DB_URL set in .env?
  exit /b 1
)
if "%1"=="fresh" (php artisan migrate:fresh --force || exit /b 1) else (php artisan migrate --force || exit /b 1)
rem Room photos need this link. rmdir removes only a link or an empty folder, never files.
rmdir public\storage 2>nul
if not exist public\storage php artisan storage:link
php artisan db:seed --class=DemoSeeder --force || exit /b 1
echo.
echo   Open     http://127.0.0.1:8090
echo   Email    owner@sundarban.test
echo   Password %DEMO_PASSWORD%   (as long as nobody changed it)
echo   Stop     Ctrl+C
echo.
if not "%1"=="setup" if not "%2"=="setup" (
  start "" http://127.0.0.1:8090
  php artisan serve --host=127.0.0.1 --port=8090
)
