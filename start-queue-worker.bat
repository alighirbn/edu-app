@echo off
REM ==========================================
REM  Queue Worker Starter for Windows
REM  يجب تشغيل هذا الملف لمعالجة كتب الشكر الجماعية
REM ==========================================

echo Starting Queue Worker...
echo Press Ctrl+C to stop the worker

REM الانتقال إلى مجلد المشروع
cd /d "%~dp0"

REM تشغيل queue worker
php artisan queue:work --tries=3 --timeout=900

pause
