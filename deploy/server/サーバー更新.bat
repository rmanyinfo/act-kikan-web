@echo off
rem Update the in-house server from the newest release zip in incoming (expand, switch, restart). Stops on error. Deletes nothing. 2026-12-02
rem 2026-12-03 bat folders tidied (scripts\, 1_setup\, 2_trouble\). If scripts\ is not here yet (first run after the old flat layout),
rem only rearrange the tools from the current release and stop. Old files are moved to _to_delete, not deleted.
chcp 65001 > nul
cd /d "%~dp0"
if not exist "%~dp0scripts\update.ps1" if exist "%~dp0current\deploy\server\scripts\sync_tools.ps1" (
    powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0current\deploy\server\scripts\sync_tools.ps1" -Base "%~dp0."
    echo.
    pause
    exit /b
)
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\update.ps1" %*
echo.
pause
