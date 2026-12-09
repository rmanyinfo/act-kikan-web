@echo off
rem Put a test password on one user and one Web-kanri ID in the Web-yoyaku fake-data DB (act_webyoyaku only; stops on any other DB). 2026-12-09
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\webyoyaku_testid.ps1" %*
echo.
pause
