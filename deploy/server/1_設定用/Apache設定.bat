@echo off
rem Add the Act kikan Web VirtualHost (port 8081) to the existing Apache. Run as administrator. Backs up httpd.conf, checks with httpd -t, asks before restart. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\apache_setup.ps1" %*
echo.
pause
