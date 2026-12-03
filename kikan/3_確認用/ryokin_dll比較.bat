@echo off
rem Current fee DLL vs Web comparison (runs tools\ryokin\dll_hikaku_all.ps1). 2026-12-02
chcp 65001 >nul
set "PS64=%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe"
if exist "%SystemRoot%\Sysnative\WindowsPowerShell\v1.0\powershell.exe" set "PS64=%SystemRoot%\Sysnative\WindowsPowerShell\v1.0\powershell.exe"
"%PS64%" -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\..\tools\ryokin\dll_hikaku_all.ps1"
echo.
pause
