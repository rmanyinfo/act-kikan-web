@echo off
rem Put the existing WordPress (public pages of the Web-yoyaku site) on port 8081 /wp/ (NASB test server only). Run as administrator. Copies wp-content from htdocs_ssl\wp (read only), DB = tables actwp_ in wpdb with user wpadmin (default, no root needed) or new DB act_wp with root, mail/auto-update/external calls off. 2026-12-09
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\wp_setup.ps1" %*
echo.
pause
