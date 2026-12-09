@echo off
rem Recreate the WordPress DB (act_wp) from the current wpdb (read only) or a dump file, and replace the URL for /wp/. The old tables are kept in act_wp_old_<date>. 2026-12-09
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\wp_db_reload.ps1" %*
echo.
pause
