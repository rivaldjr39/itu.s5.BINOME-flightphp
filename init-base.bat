@echo off
setlocal

set "PHP_EXE=C:\xampp\php\php.exe"

if not exist "%PHP_EXE%" (
    echo PHP de XAMPP introuvable : "%PHP_EXE%"
    echo Modifiez PHP_EXE dans run.bat si XAMPP est installe ailleurs.
    pause
    exit /b 1
)

"%PHP_EXE%" runway init:torrent-db
