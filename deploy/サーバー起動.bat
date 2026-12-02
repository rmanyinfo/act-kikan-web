@echo off
rem Serve the built web app and API on one port (php artisan serve). Keep this window open, or register it in Task Scheduler. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0"
title ActKikanWeb
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0serve.ps1"
echo.
pause
