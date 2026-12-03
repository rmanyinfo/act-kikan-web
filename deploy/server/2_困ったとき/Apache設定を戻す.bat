@echo off
rem Restore httpd.conf from the backup made by Apache-setup. Run as administrator. Asks before restart. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\apache_restore.ps1" %*
echo.
pause
