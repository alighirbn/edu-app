@echo off
REM ==========================================
REM  Restart All Queue Workers for Windows
REM  يعيد تشغيل جميع Queue Workers
REM ==========================================

title Restart Queue Workers

echo ========================================
echo   Restarting Queue Workers
echo ========================================
echo.

REM الانتقال إلى مجلد المشروع
cd /d "%~dp0"

echo Step 1: Stopping existing workers...
echo.

REM إيقاف جميع العمليات الموجودة
taskkill /FI "WINDOWTITLE eq Queue Worker*" /F >nul 2>&1

REM الانتظار 3 ثواني للتأكد من إيقاف جميع العمليات
echo Waiting 3 seconds...
timeout /t 3 /nobreak >nul

echo.
echo Step 2: Starting fresh workers...
echo.

REM تشغيل الـ workers من جديد
call start-queue-worker.bat

echo.
echo ========================================
echo   Restart Completed!
echo ========================================
echo.
