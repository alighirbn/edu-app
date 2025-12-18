@echo off
echo ================================================
echo Fixing Laravel Cache Permission Issues
echo ================================================
echo.

echo [1/4] Clearing cache directories...
rmdir /s /q storage\framework\cache\data 2>nul
rmdir /s /q storage\framework\views 2>nul
rmdir /s /q storage\framework\sessions 2>nul
rmdir /s /q bootstrap\cache 2>nul

echo [2/4] Recreating cache directories...
mkdir storage\framework\cache\data
mkdir storage\framework\views
mkdir storage\framework\sessions
mkdir bootstrap\cache

echo [3/4] Creating .gitignore files...
echo * > storage\framework\cache\data\.gitignore
echo !.gitignore >> storage\framework\cache\data\.gitignore
echo * > storage\framework\views\.gitignore
echo !.gitignore >> storage\framework\views\.gitignore
echo * > storage\framework\sessions\.gitignore
echo !.gitignore >> storage\framework\sessions\.gitignore

echo [4/4] Clearing Laravel caches...
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

echo.
echo ================================================
echo Done! Cache directories have been fixed.
echo ================================================
pause
