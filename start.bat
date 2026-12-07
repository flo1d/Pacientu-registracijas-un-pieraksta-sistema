@echo off
rem PRS prototips: palaiž iebūvēto PHP serveri (nepieciešams PHP 8.x; XAMPP: C:\xampp\php\php.exe)
cd /d %~dp0
where php >nul 2>nul
if %errorlevel%==0 (set PHPEXE=php) else (set PHPEXE=C:\xampp\php\php.exe)
echo Prototips pieejams: http://localhost:8000
"%PHPEXE%" -S localhost:8000 -t public
