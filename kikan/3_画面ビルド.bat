@echo off
rem Build kikan\web and copy it into kikan\api\public (spa.html + assets) so Apache can serve it. 2026-12-03
chcp 65001 > nul
cd /d "%~dp0"
title Build screens
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\build_web.ps1" %*
echo.
pause
