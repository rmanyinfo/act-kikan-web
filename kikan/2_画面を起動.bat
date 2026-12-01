@echo off
chcp 65001 > nul
cd /d "%~dp0"
title WEB (port 5173)
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start_web.ps1"
echo.
pause
