@echo off
rem Point the Web version back at act_kikan (fake data). The real-data DB is kept. 2026-12-07
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\db_honban.ps1" -Mode back %*
echo.
pause
