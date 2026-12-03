@echo off
rem PostgreSQL 15 (5432) to 18 (5433) migration. Runs tools\pg18\pg18_ikou.ps1. 15 is read only. 2026-12-02
chcp 65001 >nul
set "PS64=%SystemRoot%\System32\WindowsPowerShell\v1.0\powershell.exe"
if exist "%SystemRoot%\Sysnative\WindowsPowerShell\v1.0\powershell.exe" set "PS64=%SystemRoot%\Sysnative\WindowsPowerShell\v1.0\powershell.exe"
"%PS64%" -NoProfile -ExecutionPolicy Bypass -File "%~dp0..\..\tools\pg18\pg18_ikou.ps1"
echo.
pause
