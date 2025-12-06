@echo off
REM ==========================================
REM  Test Queue System
REM  اختبار نظام قائمة الانتظار
REM ==========================================

echo ==========================================
echo Testing Queue System
echo ==========================================
echo.

cd /d "%~dp0"

echo [1/4] Checking Queue Configuration...
php artisan config:show queue.default
echo.

echo [2/4] Checking Database Connection...
php artisan db:show
echo.

echo [3/4] Testing Queue Job Dispatch...
echo Creating a test job...
php artisan tinker --execute="dispatch(new \App\Jobs\RecalculateEmployeesBatchJob([1], 'test')); echo 'Job dispatched successfully!';"
echo.

echo [4/4] Checking Queue Status...
php artisan queue:monitor database
echo.

echo ==========================================
echo Test Complete!
echo ==========================================
echo.
echo To process the test job, run:
echo   start-queue-worker.bat
echo.
pause
