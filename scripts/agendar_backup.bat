@echo off
set "APP_DIR=%~dp0"
for %%I in ("%APP_DIR%..") do set "PROJECT_DIR=%%~fI"
set "PHP_EXE=C:\xampp\php\php.exe"
if not exist "%PHP_EXE%" (
  echo PHP do XAMPP nao encontrado em %PHP_EXE%.
  pause
  exit /b 1
)
schtasks /Create /F /SC DAILY /ST 23:00 /TN "Atacado Pulse - Backup Diario" /TR "\"%PHP_EXE%\" \"%PROJECT_DIR%\backup.php\""
if errorlevel 1 (
  echo Execute este arquivo como Administrador.
) else (
  echo Backup diario agendado para 23:00.
)
pause

