"""
Конфигурация pytest и фикстуры для автоматического тестирования
"""
import pytest
from selenium import webdriver
from selenium.webdriver.chrome.options import Options
import requests
from typing import Dict, Any


# Базовый URL приложения (измените на ваш)
BASE_URL = "http://localhost/www"


@pytest.fixture(scope="session")
def base_url():
    """Базовый URL приложения"""
    return BASE_URL


@pytest.fixture(scope="function")
def browser():
    """
    Фикстура для создания экземпляра браузера Chrome
    Создается для каждого теста и закрывается после его выполнения
    """
    chrome_options = Options()
    chrome_options.add_argument("--headless")  # Запуск без GUI
    chrome_options.add_argument("--no-sandbox")
    chrome_options.add_argument("--disable-dev-shm-usage")
    chrome_options.add_argument("--disable-gpu")
    chrome_options.add_argument("--window-size=1920,1080")
    chrome_options.add_argument("--log-level=3")  # Минимизировать логи
    
    # Используем Selenium Manager (встроенный в Selenium 4.6+)
    # Он автоматически скачает правильную версию ChromeDriver
    driver = webdriver.Chrome(options=chrome_options)
    driver.implicitly_wait(10)
    
    yield driver
    
    driver.quit()


@pytest.fixture(scope="session")
def session():
    """
    Фикстура для HTTP-сессии
    Используется для тестирования HTTP-запросов
    """
    s = requests.Session()
    yield s
    s.close()


@pytest.fixture(scope="session")
def admin_credentials():
    """Учетные данные администратора"""
    return {
        "nickname": "admin",
        "password": "password"
    }


@pytest.fixture(scope="session")
def user_credentials():
    """Учетные данные обычного пользователя"""
    return {
        "nickname": "testuser",
        "password": "user123"
    }


@pytest.fixture(scope="function")
def authenticated_session_admin(session, base_url, admin_credentials):
    """
    Фикстура для аутентифицированной сессии администратора
    """
    login_url = f"{base_url}/login.php"
    response = session.post(login_url, data=admin_credentials)
    
    if response.status_code == 200:
        yield session
    else:
        pytest.fail("Не удалось войти как администратор")


@pytest.fixture(scope="function")
def authenticated_session_user(session, base_url, user_credentials):
    """
    Фикстура для аутентифицированной сессии обычного пользователя
    """
    login_url = f"{base_url}/login.php"
    response = session.post(login_url, data=user_credentials)
    
    if response.status_code == 200:
        yield session
    else:
        pytest.fail("Не удалось войти как пользователь")


@pytest.fixture(scope="function")
def authenticated_browser_admin(browser, base_url, admin_credentials):
    """
    Фикстура для браузера с авторизованным администратором
    """
    browser.get(f"{base_url}/login.php")
    
    # Ввод учетных данных
    nickname_input = browser.find_element("name", "nickname")
    password_input = browser.find_element("name", "password")
    
    nickname_input.send_keys(admin_credentials["nickname"])
    password_input.send_keys(admin_credentials["password"])
    
    # Отправка формы
    submit_button = browser.find_element("css selector", "button[type='submit']")
    submit_button.click()
    
    yield browser


@pytest.fixture(scope="function")
def authenticated_browser_user(browser, base_url, user_credentials):
    """
    Фикстура для браузера с авторизованным пользователем
    """
    browser.get(f"{base_url}/login.php")
    
    # Ввод учетных данных
    nickname_input = browser.find_element("name", "nickname")
    password_input = browser.find_element("name", "password")
    
    nickname_input.send_keys(user_credentials["nickname"])
    password_input.send_keys(user_credentials["password"])
    
    # Отправка формы
    submit_button = browser.find_element("css selector", "button[type='submit']")
    submit_button.click()
    
    yield browser


def pytest_configure(config):
    """Конфигурация pytest"""
    config.addinivalue_line(
        "markers", "admin: тесты для администратора"
    )
    config.addinivalue_line(
        "markers", "user: тесты для обычного пользователя"
    )
    config.addinivalue_line(
        "markers", "ui: тесты пользовательского интерфейса"
    )
    config.addinivalue_line(
        "markers", "api: тесты HTTP-запросов"
    )
