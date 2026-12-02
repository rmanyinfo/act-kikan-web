@echo off
rem Update on the in-house server: git pull, build, publish, restart. Stops on error. Deletes nothing. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0update.ps1" %*
echo.
pause
