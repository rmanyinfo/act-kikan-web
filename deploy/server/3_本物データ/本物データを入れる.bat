@echo off
rem Load the real-data backup into a separate DB (act_kikan_honban). act_kikan (fake data) is not touched. 2026-12-07
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\db_honban.ps1" -Mode load %*
echo.
pause
