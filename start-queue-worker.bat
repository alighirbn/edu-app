@echo off
REM ==========================================
REM  Multiple Queue Workers Starter for Windows
REM  يشغل 5 workers لمعالجة Jobs بشكل متزامن
REM ==========================================

title Queue Workers Manager

echo ========================================
echo   Starting 5 Queue Workers
echo ========================================
echo.

REM الانتقال إلى مجلد المشروع
cd /d "%~dp0"

REM إنشاء ملف PID لتتبع العمليات
echo %date% %time% > queue-workers.pid

REM تشغيل 5 workers في الخلفية
echo [1/5] Starting Worker 1...
start "Queue Worker 1" /MIN cmd /c "php artisan queue:work --tries=3 --timeout=900 --sleep=3 --max-jobs=1000"
timeout /t 1 /nobreak >nul

echo [2/5] Starting Worker 2...
start "Queue Worker 2" /MIN cmd /c "php artisan queue:work --tries=3 --timeout=900 --sleep=3 --max-jobs=1000"
timeout /t 1 /nobreak >nul

echo [3/5] Starting Worker 3...
start "Queue Worker 3" /MIN cmd /c "php artisan queue:work --tries=3 --timeout=900 --sleep=3 --max-jobs=1000"
timeout /t 1 /nobreak >nul

echo [4/5] Starting Worker 4...
start "Queue Worker 4" /MIN cmd /c "php artisan queue:work --tries=3 --timeout=900 --sleep=3 --max-jobs=1000"
timeout /t 1 /nobreak >nul

echo [5/5] Starting Worker 5...
start "Queue Worker 5" /MIN cmd /c "php artisan queue:work --tries=3 --timeout=900 --sleep=3 --max-jobs=1000"

echo.
echo ========================================
echo   5 Workers Started Successfully!
echo ========================================
echo.
echo Workers are running in the background (minimized windows)
echo To stop all workers, run: stop-queue-workers.bat
echo To view worker windows, check your taskbar
echo.

pause
