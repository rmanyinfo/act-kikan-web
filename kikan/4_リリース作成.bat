@echo off
rem On the dev PC: build the web app and make a release zip for the in-house server. 2026-12-02
chcp 65001 > nul
cd /d "%~dp0"
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\deploy\release.ps1" %*
echo.
pause
