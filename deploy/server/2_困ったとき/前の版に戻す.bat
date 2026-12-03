@echo off
rem Switch back to an earlier release kept in releases (deletes nothing). 2026-12-02
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\rollback.ps1" %*
echo.
pause
