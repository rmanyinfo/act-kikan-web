@echo off
rem Point the Web version (shared .env) at the real-data DB. 2026-12-07
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\db_honban.ps1" -Mode use %*
echo.
pause
