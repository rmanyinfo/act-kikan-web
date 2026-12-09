@echo off
rem Recreate the Web-yoyaku fake-data DB (act_webyoyaku) from web_actdb2022_kakuu_*.dump. Asks before replacing; the old DB is renamed, not dropped. 2026-12-09
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\db_reload.ps1" -Web %*
echo.
pause
