@echo off
echo Importing test data into database
mysql -u root cyber2 < create_test_data.sql

if %errorlevel% == 0 (
    echo SUCCESS Test data imported.
    echo You can now run tests:
    echo   pytest -v
) else (
    echo ERROR Failed to import test data.
)
pause