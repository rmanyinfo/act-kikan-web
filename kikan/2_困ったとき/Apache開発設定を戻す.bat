@echo off
rem Remove the Web version Include from XAMPP Apache httpd.conf (keeps backups). 2026-12-03
chcp 65001 > nul
cd /d "%~dp0.."
title Apache dev restore
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\apache_dev_restore.ps1" %*
echo.
pause
