@echo off
rem Double-click to run the Creator video desk on Windows.
setlocal
cd /d "%~dp0"

set "PHP=%~dp0php\php.exe"
if not exist "%PHP%" (
  where php >nul 2>nul
  if errorlevel 1 (
    echo PHP 8.3 or newer is needed. Get it from https://www.php.net/downloads and run this again.
    pause
    exit /b 1
  )
  set "PHP=php"
)

if not exist vendor\autoload.php (
  if exist php\composer.phar ("%PHP%" php\composer.phar install --no-interaction) else (call composer install --no-interaction)
  if errorlevel 1 goto failed
)
if not exist .env (
  copy .env.example .env >nul
  "%PHP%" artisan key:generate --force
)
if not exist database\database.sqlite (
  echo Making the demo data...
  type nul > database\database.sqlite
  "%PHP%" artisan migrate --seed --force
  if errorlevel 1 goto failed
)

echo.
echo   Creator video desk is at http://127.0.0.1:8000
echo   Close this window to stop it.
echo.
if not defined NO_BROWSER start "" http://127.0.0.1:8000
cd public
"%PHP%" -d upload_max_filesize=100M -d post_max_size=110M -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
exit /b

:failed
echo Setup did not finish. The message above says why.
pause
exit /b 1
