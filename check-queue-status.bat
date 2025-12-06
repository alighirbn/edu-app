@echo off
REM ==========================================
REM  Queue Status Checker
REM  للتحقق من حالة الوظائف في قائمة الانتظار
REM ==========================================

echo ==========================================
echo Queue Status Report
echo ==========================================
echo.

REM الانتقال إلى مجلد المشروع
cd /d "%~dp0"

echo Checking pending jobs...
php artisan queue:monitor database

echo.
echo Checking failed jobs...
php artisan queue:failed

echo.
echo ==========================================
pause
