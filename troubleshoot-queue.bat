@echo off
REM ==========================================
REM  Queue Troubleshooting Tool
REM  أداة استكشاف وإصلاح أخطاء القائمة
REM ==========================================

echo ==========================================
echo Queue System Troubleshooting
echo ==========================================
echo.

cd /d "%~dp0"

:menu
echo.
echo Select an option:
echo.
echo [1] Check Queue Configuration
echo [2] View Failed Jobs
echo [3] Retry All Failed Jobs
echo [4] Clear All Failed Jobs
echo [5] Monitor Queue Status
echo [6] Clear Cache and Config
echo [7] View Recent Logs
echo [8] Exit
echo.
set /p choice="Enter your choice (1-8): "

if "%choice%"=="1" goto check_config
if "%choice%"=="2" goto failed_jobs
if "%choice%"=="3" goto retry_failed
if "%choice%"=="4" goto clear_failed
if "%choice%"=="5" goto monitor
if "%choice%"=="6" goto clear_cache
if "%choice%"=="7" goto view_logs
if "%choice%"=="8" goto end

echo Invalid choice. Please try again.
goto menu

:check_config
echo.
echo ==========================================
echo Checking Queue Configuration...
echo ==========================================
php artisan config:show queue
echo.
echo Checking .env settings...
findstr "QUEUE_CONNECTION" .env
echo.
pause
goto menu

:failed_jobs
echo.
echo ==========================================
echo Failed Jobs List:
echo ==========================================
php artisan queue:failed
echo.
pause
goto menu

:retry_failed
echo.
echo ==========================================
echo Retrying All Failed Jobs...
echo ==========================================
php artisan queue:retry all
echo.
echo Done!
pause
goto menu

:clear_failed
echo.
echo ==========================================
echo Clearing All Failed Jobs...
echo ==========================================
echo WARNING: This will permanently delete all failed job records.
set /p confirm="Are you sure? (Y/N): "
if /i "%confirm%"=="Y" (
    php artisan queue:flush
    echo.
    echo All failed jobs have been cleared.
) else (
    echo Operation cancelled.
)
echo.
pause
goto menu

:monitor
echo.
echo ==========================================
echo Queue Status Monitor
echo ==========================================
echo Press Ctrl+C to return to menu
echo.
php artisan queue:monitor database
echo.
pause
goto menu

:clear_cache
echo.
echo ==========================================
echo Clearing Cache and Config...
echo ==========================================
php artisan config:clear
php artisan cache:clear
echo.
echo Done!
pause
goto menu

:view_logs
echo.
echo ==========================================
echo Recent Log Entries (Last 50 lines):
echo ==========================================
if exist "storage\logs\laravel.log" (
    powershell -Command "Get-Content storage\logs\laravel.log -Tail 50"
) else (
    echo No log file found.
)
echo.
pause
goto menu

:end
echo.
echo Goodbye!
exit
