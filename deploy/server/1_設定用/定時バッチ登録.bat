@echo off
rem Register the scheduled task that runs "php artisan schedule:run" every minute (Web yoyaku batches No.90-93). Run as administrator.
rem Do NOT run this until the old exe tasks (ResUpdateProc etc.) are stopped and WEBYOYAKU_BATCH_SCHEDULE=true is set in shared\.env. 2026-12-09
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\register_schedule.ps1" %*
echo.
pause
