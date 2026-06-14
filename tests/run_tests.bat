@echo off
chcp 65001 >nul
echo   Запуск автоматических тестов


REM Проверка наличия Python
python --version >nul 2>&1
if errorlevel 1 (
    echo [ОШИБКА] Python не найден!
    echo Установите Python 3.8 или выше с https://www.python.org/
    pause
    exit /b 1
)

echo [OK] Python найден
echo.

REM Проверка наличия pip
pip --version >nul 2>&1
if errorlevel 1 (
    echo [ОШИБКА] pip не найден!
    pause
    exit /b 1
)

echo [OK] pip найден
echo.

REM Установка requirements
echo Проверка requirements...
pip show pytest >nul 2>&1
if errorlevel 1 (
    echo [INFO] Установка requirements...
    pip install -r requirements.txt
    if errorlevel 1 (
        echo [ОШИБКА] 
        pause
        exit /b 1
    )
) else (
    echo [OK] requirements уже установлены
)

echo   Выберите режим запуска тестов:
echo ========================================
echo 1. Запустить все тесты
echo 2. Запустить только UI-тесты
echo 3. Запустить только API-тесты
echo 4. Запустить тесты администратора
echo 5. Запустить тесты пользователя
echo 6. Запустить с HTML-отчетом
echo 7. Запустить параллельно (быстро)
echo 8. Запустить конкретный файл
echo 9. Выход
echo.

set /p choice="Введите номер (1-9): "

if "%choice%"=="1" (
    echo.
    echo Запуск всех тестов...
    pytest -v
    goto end
)

if "%choice%"=="2" (
    echo.
    echo Запуск UI-тестов...
    pytest -v -m ui
    goto end
)

if "%choice%"=="3" (
    echo.
    echo Запуск API-тестов...
    pytest -v -m api
    goto end
)

if "%choice%"=="4" (
    echo.
    echo Запуск тестов администратора...
    pytest -v -m admin
    goto end
)

if "%choice%"=="5" (
    echo.
    echo Запуск тестов пользователя...
    pytest -v -m user
    goto end
)

if "%choice%"=="6" (
    echo.
    echo Запуск с генерацией HTML-отчета...
    if not exist "reports" mkdir reports
    pytest -v --html=reports/report.html --self-contained-html
    echo.
    echo [OK] Отчет сохранен в reports/report.html
    echo Открыть отчет? (Y/N)
    set /p open_report=""
    if /i "%open_report%"=="Y" (
        start reports\report.html
    )
    goto end
)

if "%choice%"=="7" (
    echo.
    echo Запуск тестов параллельно...
    pytest -v -n auto
    goto end
)

if "%choice%"=="8" (
    echo.
    echo Доступные файлы тестов:
    echo 1. test_authentication.py
    echo 2. test_tournaments.py
    echo 3. test_teams.py
    echo 4. test_brackets.py
    echo 5. test_statistics.py
    echo.
    set /p file_choice="Введите номер файла (1-5): "
    
    if "%file_choice%"=="1" pytest -v test_authentication.py
    if "%file_choice%"=="2" pytest -v test_tournaments.py
    if "%file_choice%"=="3" pytest -v test_teams.py
    if "%file_choice%"=="4" pytest -v test_brackets.py
    if "%file_choice%"=="5" pytest -v test_statistics.py
    
    goto end
)

if "%choice%"=="9" (
    echo Выход...
    exit /b 0
)

echo [ОШИБКА] Неверный выбор

:end
echo   Тестирование завершено
pause
