@echo off
rem Register the scheduled task that serves the web app at startup. Run as administrator. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0register_task.ps1" %*
echo.
pause
