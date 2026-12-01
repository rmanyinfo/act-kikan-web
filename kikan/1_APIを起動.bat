@echo off
chcp 65001 > nul
cd /d "%~dp0"
title API (port 8000)
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start_api.ps1"
echo.
pause
