@echo off
rem Add the Web-yoyaku (/yoyaku/) settings to shared\.env (DB name, write flag, mail=log only, batch schedule=off, crypt key input). Keeps a backup of .env. 2026-12-09
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\env_webyoyaku.ps1" %*
echo.
pause
