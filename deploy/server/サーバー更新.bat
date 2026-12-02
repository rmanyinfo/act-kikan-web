@echo off
rem Update the in-house server from the newest release zip in incoming (expand, switch, restart). Stops on error. Deletes nothing. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0update.ps1" %*
echo.
pause
