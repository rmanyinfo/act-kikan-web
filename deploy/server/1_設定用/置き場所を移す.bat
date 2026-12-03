@echo off
rem Move the whole Web version folder (default: to C:\Apache24\htdocs_kikan). Run as administrator from the current folder. The old folder is kept. 2026-12-03
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\move_base.ps1" %*
echo.
pause
