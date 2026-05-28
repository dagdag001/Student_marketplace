@echo off
echo ========================================
echo Campus Market - WAMP Server Info
echo ========================================
echo.
echo This project uses WAMP Server (Apache + MySQL + PHP)
echo.
echo Make sure WAMP Server is running (green icon)!
echo.
echo Your site is available at:
echo http://localhost/market/frontend/
echo.
echo ========================================
echo Useful URLs:
echo ========================================
echo Home Page:     http://localhost/market/frontend/
echo Login:         http://localhost/market/backend/auth/login.php
echo Register:      http://localhost/market/backend/auth/register.php
echo Admin Panel:   http://localhost/market/backend/admin/
echo phpMyAdmin:    http://localhost/phpmyadmin
echo ========================================
echo.
echo Opening home page...
start http://localhost/market/frontend/
echo.
pause
