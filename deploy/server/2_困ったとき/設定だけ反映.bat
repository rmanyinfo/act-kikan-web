@echo off
rem Re-apply shared\.env to the current release (copy .env, config:cache, restart FastCGI). Does not switch versions. Deletes nothing. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0.."
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\scripts\env_apply.ps1" %*
echo.
pause
