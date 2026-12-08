@echo off
chcp 65001 > nul
cd /d "%~dp0"
title Web予約 WEB (port 5180)
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\start_web.ps1"
echo.
pause
