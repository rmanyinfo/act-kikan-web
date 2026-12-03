@echo off
rem Recreate the shared fake-data DB (act_kikan) from a dump. Asks before replacing; the old DB is renamed, not dropped. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\db_reload.ps1" %*
echo.
pause
