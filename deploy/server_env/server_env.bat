@echo off
rem Server environment report (read-only). Double-click to run. Output: server_env_<PC>_<date>.txt in this folder.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0server_env.ps1"
pause
