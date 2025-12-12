@echo off
REM ==========================================
REM  Stop All Queue Workers for Windows
REM  يوقف جميع Queue Workers العاملة
REM ==========================================

title Stop Queue Workers

echo ========================================
echo   Stopping All Queue Workers
echo ========================================
echo.

REM إيقاف جميع العمليات التي تحتوي على "queue:work"
echo Searching for running workers...
echo.

REM عد عدد العمليات قبل الإيقاف
for /f %%i in ('tasklist ^| find /c "php.exe"') do set BEFORE=%%i

REM إيقاف جميع عمليات PHP التي تشغل queue:work
echo Stopping workers...
taskkill /FI "WINDOWTITLE eq Queue Worker*" /F >nul 2>&1

REM عد عدد العمليات بعد الإيقاف
for /f %%i in ('tasklist ^| find /c "php.exe"') do set AFTER=%%i

REM حساب عدد العمليات التي تم إيقافها
set /a STOPPED=%BEFORE%-%AFTER%

echo.
echo ========================================
echo   Workers Stopped Successfully!
echo ========================================
echo.
echo Approximately %STOPPED% PHP processes were stopped
echo All Queue Workers have been terminated
echo.
echo To start workers again, run: start-queue-worker.bat
echo.

REM حذف ملف PID
if exist queue-workers.pid del queue-workers.pid

pause
