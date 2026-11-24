@echo off
title Nuredin Mini Market Management System
color 0B
cls

echo ======================================================================
echo                NUREDIN MINI MARKET MANAGEMENT SYSTEM
echo                       Addis Ababa, Ethiopia
echo ======================================================================
echo.

:: Detect PHP executable
set PHP_BIN=php
where php >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    if exist "C:\xampp\php\php.exe" (
        set PHP_BIN=C:\xampp\php\php.exe
    ) else if exist "C:\php\php.exe" (
        set PHP_BIN=C:\php\php.exe
    ) else (
        echo [ERROR] PHP executable not found.
        echo Please ensure XAMPP or PHP is installed.
        pause
        exit /b 1
    )
)

echo [INFO] Using PHP: %PHP_BIN%
echo [INFO] Starting local application server...
echo.
echo ----------------------------------------------------------------------
echo   System Access:
echo   - Web URL:    http://localhost:8000
echo   - Owner:      owner   / password123 (Full Management ^& Reports)
echo   - Cashier:    cashier / password123 (POS Counter ^& Receipts)
echo ----------------------------------------------------------------------
echo.
echo Press Ctrl+C in this window to stop the server when closing shop.
echo.

:: Wait 1 second then open browser
start "" cmd /c "timeout /t 2 /nobreak >nul && start http://localhost:8000"

:: Start Laravel built-in server
"%PHP_BIN%" artisan serve --host=127.0.0.1 --port=8000

pause
