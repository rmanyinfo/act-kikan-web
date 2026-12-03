@echo off
rem Register the scheduled task that keeps PHP 8.5 FastCGI (php-cgi -b 127.0.0.1:9085) running for the Apache VirtualHost. Run as administrator. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\register_task.ps1" %*
echo.
pause
