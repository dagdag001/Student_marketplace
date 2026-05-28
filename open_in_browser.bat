@echo off
echo ========================================
echo Campus Market - Quick Launch
echo ========================================
echo.
echo Opening Campus Market in your browser...
echo.
echo Make sure WAMP Server is running (green icon)!
echo.
timeout /t 2 >nul

REM Open the frontend home page
start http://localhost/market/frontend/

echo.
echo ========================================
echo Useful URLs:
echo ========================================
echo Home Page:     http://localhost/market/frontend/
echo Login:         http://localhost/market/backend/auth/login.php
echo Register:      http://localhost/market/backend/auth/register.php
echo Admin Panel:   http://localhost/market/backend/admin/
echo phpMyAdmin:    http://localhost/phpmyadmin
echo Database Setup: http://localhost/market/backend/database/setup.php
echo ========================================
echo.
pause
