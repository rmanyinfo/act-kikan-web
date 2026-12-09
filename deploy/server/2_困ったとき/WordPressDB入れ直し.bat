@echo off
rem Recreate the WordPress tables for /wp/ from the current wpdb wp_ tables (read only) or a dump file, and replace the URL. A: tables actwp_ in wpdb (user wpadmin, old ones kept as actbk<date>_), B: DB act_wp (root, old kept in act_wp_old_<date>). 2026-12-09
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\wp_db_reload.ps1" %*
echo.
pause
