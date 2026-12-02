@echo off
rem Apache environment report (read-only). Collects httpd.conf directives and module info for the Act kikan Web setup.
rem Usage: double-click. Optional: apache_env.bat C:\Apache24   Output: apache_env_<PC>_<date>.txt in this folder.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0apache_env.ps1" %*
pause