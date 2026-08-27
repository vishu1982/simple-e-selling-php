@echo off
title NovaMart PHP E-Selling Project
cd /d "%~dp0"

echo ===================================================
echo        NovaMart - PHP E-Selling Web App
echo ===================================================
echo.
echo Starting local PHP development server...
echo.

set PHP_EXE=C:\xampp\php\php.exe

if not exist "%PHP_EXE%" (
    where php >nul 2>nul
    if %errorlevel% equ 0 (
        set PHP_EXE=php
    ) else (
        echo [ERROR] PHP executable was not found at C:\xampp\php\php.exe or in PATH.
        echo Please ensure XAMPP or PHP is installed.
        pause
        exit /b 1
    )
)

echo Using PHP: %PHP_EXE%
echo.
echo Store URL:        http://localhost:8000
echo Admin Portal:     http://localhost:8000/admin/login.php
echo Admin Login:      admin / admin123
echo.
echo Press Ctrl+C in this window to stop the server.
echo ===================================================
echo.

start http://localhost:8000
"%PHP_EXE%" -S localhost:8000
