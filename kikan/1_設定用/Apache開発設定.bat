@echo off
rem Add the Web version (port 8081) to XAMPP Apache on this PC. Backs up httpd.conf first; checks httpd -t. 2026-12-03
chcp 65001 > nul
cd /d "%~dp0.."
title Apache dev setup
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\apache_dev_setup.ps1" %*
echo.
pause
