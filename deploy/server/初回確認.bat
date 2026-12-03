@echo off
rem First-time setup check on the server (read only). 2026-12-02
chcp 65001 > nul
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\check.ps1" %*
echo.
pause
