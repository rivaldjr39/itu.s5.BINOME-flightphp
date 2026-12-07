@echo off
setlocal

set "PHP_EXE=C:\xampp\php\php.exe"

if not exist "%PHP_EXE%" (
    echo PHP de XAMPP introuvable : "%PHP_EXE%"
    echo Modifiez PHP_EXE dans run.bat si XAMPP est installe ailleurs.
    pause
    exit /b 1
)

cd /d "%~dp0"
echo Serveur demarre sur http://localhost:8000
start "" "http://localhost:8000"
"%PHP_EXE%" -S localhost:8000 -t public
