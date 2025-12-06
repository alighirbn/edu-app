@echo off
REM ==========================================
REM  Clear Failed Jobs
REM  لحذف الوظائف الفاشلة من قائمة الانتظار
REM ==========================================

echo ==========================================
echo Clear Failed Jobs
echo ==========================================
echo.

REM الانتقال إلى مجلد المشروع
cd /d "%~dp0"

echo Flushing failed jobs...
php artisan queue:flush

echo.
echo Done!
echo ==========================================
pause
