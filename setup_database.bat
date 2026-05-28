@echo off
echo ========================================
echo Campus Market - Database Setup
echo ========================================
echo.
echo This will open the database setup page
echo in your browser.
echo.
echo Make sure WAMP Server is running!
echo (Look for GREEN icon in system tray)
echo.
pause
echo.
echo Opening database setup...
start http://localhost/market/backend/database/setup.php
echo.
echo ========================================
echo Follow the instructions on the page
echo to complete the database setup.
echo ========================================
echo.
echo After setup, you can:
echo 1. Register: http://localhost/market/backend/auth/register.php
echo 2. Login: http://localhost/market/backend/auth/login.php
echo 3. Home: http://localhost/market/frontend/
echo ========================================
echo.
pause
