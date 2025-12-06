@echo off
REM ==========================================
REM  Performance Monitor
REM  مراقبة أداء معالجة الوظائف
REM ==========================================

echo ==========================================
echo Queue Performance Monitor
echo ==========================================
echo.

cd /d "%~dp0"

echo Starting continuous monitoring...
echo Press Ctrl+C to stop
echo.

:loop
cls
echo ==========================================
echo Queue Performance Monitor
echo Refresh Time: %date% %time%
echo ==========================================
echo.

echo [Queue Status]
php artisan queue:monitor database
echo.

echo [Database Jobs Count]
echo Checking pending jobs in database...
php artisan tinker --execute="echo 'Pending Jobs: ' . DB::table('jobs')->count();"
echo.

echo [Failed Jobs Count]
php artisan tinker --execute="echo 'Failed Jobs: ' . DB::table('failed_jobs')->count();"
echo.

echo ==========================================
echo Refreshing in 5 seconds...
echo Press Ctrl+C to stop
echo ==========================================

timeout /t 5 /nobreak > nul
goto loop
