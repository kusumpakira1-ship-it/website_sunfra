@echo off
title Sunfra Water & MAC Monitoring - Localhost Server
echo ===================================================
echo   Sunfra Water & MAC Monitoring Server
echo ===================================================
echo.
echo Starting PHP Development Server on 0.0.0.0:8000 ...
echo.
echo Dashboard URL (Local):       http://localhost:8000/
echo Telemetry API (Local):       http://localhost:8000/api/telemetry.php
echo Telemetry API (Wi-Fi / IoT): http://192.168.1.10:8000/api/telemetry.php
echo.
echo Press Ctrl+C in this window to stop the server anytime.
echo ===================================================
echo.
php -S 0.0.0.0:8000
pause
