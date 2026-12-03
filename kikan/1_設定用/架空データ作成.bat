@echo off
rem Make the fake-data DBs (actdb2026_kakuu, web_actdb2022_kakuu) on PostgreSQL 18 (5433). Source DBs are read only. Runs tools\kakuu\kakuu_create.ps1. 2026-12-02
chcp 65001 >nul
set "PS64=%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe"
if exist "%SystemRoot%\Sysnative\WindowsPowerShell\v1.0\powershell.exe" set "PS64=%SystemRoot%\Sysnative\WindowsPowerShell\v1.0\powershell.exe"
"%PS64%" -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\..\tools\kakuu\kakuu_create.ps1"
echo.
pause
