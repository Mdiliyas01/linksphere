@echo off
echo Setting up .env file for LinkSphere...
echo.

REM Check if .env already exists
if exist .env (
    echo .env file already exists!
    echo Please edit it manually with your email settings.
    echo.
    pause
    exit /b
)

REM Copy env_template.txt to .env
copy env_template.txt .env

if exist .env (
    echo.
    echo .env file created successfully!
    echo.
    echo Next steps:
    echo 1. Edit the .env file with your email settings
    echo 2. For Gmail: Enable 2FA and use App Password
    echo 3. Test with: php test_email_config.php
    echo.
    echo Opening .env file for editing...
    notepad .env
) else (
    echo.
    echo Failed to create .env file!
    echo Please copy env_template.txt to .env manually.
)

echo.
pause
