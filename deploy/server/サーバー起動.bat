@echo off
rem Serve the web app by hand (for testing). Normally the scheduled task does this. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0"
title ActKikanWeb
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0serve.ps1" %*
echo.
pause
