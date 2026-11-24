@echo off
title Nuredin Mini Market - Database Backup
color 0A
cls

echo ======================================================================
echo                NUREDIN MINI MARKET - DATABASE BACKUP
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
        pause
        exit /b 1
    )
)

echo [INFO] Running automated database backup...
echo.

"%PHP_BIN%" artisan market:backup

echo.
echo ======================================================================
echo Backup complete! Check storage\app\backups\ for the snapshot file.
echo ======================================================================
echo.

timeout /t 5
