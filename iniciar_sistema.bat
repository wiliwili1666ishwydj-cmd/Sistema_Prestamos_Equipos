@echo off
cd /d "%~dp0"
where node >nul 2>nul
if errorlevel 1 (echo Node.js no esta disponible en PATH. & exit /b 1)
node scripts/control.mjs start
