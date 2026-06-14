import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC


class TestAuthenticationUI:    
    @pytest.mark.ui
    @pytest.mark.parametrize("role,credentials", [
        ("admin", pytest.lazy_fixture("admin_credentials")),
        ("user", pytest.lazy_fixture("user_credentials"))
    ])
    def test_successful_login(self, browser, base_url, role, credentials):
        """Тест успешного входа для администратора и пользователя"""
        browser.get(f"{base_url}/login.php")
        
        nickname_input = browser.find_element(By.NAME, "nickname")
        password_input = browser.find_element(By.NAME, "password")
        
        nickname_input.send_keys(credentials["nickname"])
        password_input.send_keys(credentials["password"])
        
        submit_button = browser.find_element(By.CSS_SELECTOR, "button[type='submit']")
        submit_button.click()
        
        WebDriverWait(browser, 10).until(
            EC.url_contains("index.php")
        )
        
        assert "index.php" in browser.current_url
        
    @pytest.mark.ui
    def test_failed_login_wrong_password(self, browser, base_url):
        """Тест неудачного входа с неверным паролем"""
        browser.get(f"{base_url}/login.php")
        
        nickname_input = browser.find_element(By.NAME, "nickname")
        password_input = browser.find_element(By.NAME, "password")
        
        nickname_input.send_keys("admin")
        password_input.send_keys("wrongpassword")
        
        submit_button = browser.find_element(By.CSS_SELECTOR, "button[type='submit']")
        submit_button.click()
        
        WebDriverWait(browser, 10).until(
            EC.presence_of_element_located((By.CLASS_NAME, "error"))
        )
        
        error_message = browser.find_element(By.CLASS_NAME, "error")
        assert "неверн" in error_message.text.lower() or "incorrect" in error_message.text.lower()
    
    @pytest.mark.ui
    @pytest.mark.skip
    def test_logout(self, authenticated_browser_admin, base_url):
        """Тест выхода из системы"""
        authenticated_browser_admin.get(f"{base_url}/logout.php")
        
        WebDriverWait(authenticated_browser_admin, 10).until(
            EC.url_contains("login.php")
        )
        
        assert "login.php" in authenticated_browser_admin.current_url


class TestAuthenticationAPI:
    """Тесты HTTP-запросов для аутентификации"""
    @pytest.mark.api
    @pytest.mark.parametrize("role,credentials", [
        ("admin", {"nickname": "admin", "password": "admin123"}),
        ("user", {"nickname": "testuser", "password": "user123"})
    ])
    def test_login_request(self, session, base_url, role, credentials):
        """Тест POST-запроса на вход"""
        login_url = f"{base_url}/login.php"
        response = session.post(login_url, data=credentials)
        
        assert response.status_code == 200
        assert "PHPSESSID" in session.cookies
    
    @pytest.mark.api
    def test_login_with_invalid_credentials(self, session, base_url):
        """Тест входа с неверными учетными данными"""
        login_url = f"{base_url}/login.php"
        response = session.post(login_url, data={
            "nickname": "nonexistent",
            "password": "wrongpass"
        })
        
        assert response.status_code == 200
        assert "неверн" in response.text.lower() or "incorrect" in response.text.lower()
    
    @pytest.mark.api
    def test_access_protected_page_without_auth(self, session, base_url):
        """Тест доступа к защищенной странице без авторизации"""
        new_session = session.__class__()
        
        protected_url = f"{base_url}/admin_tournaments.php"
        response = new_session.get(protected_url, allow_redirects=False)
        
        assert response.status_code in [302, 303, 307]
        assert "login.php" in response.headers.get("Location", "")


class TestAuthorization:
    """Тесты разграничения прав доступа"""
    @pytest.mark.api
    @pytest.mark.admin
    def test_admin_access_to_admin_page(self, authenticated_session_admin, base_url):
        """Тест доступа администратора к административной странице"""
        admin_url = f"{base_url}/admin_tournaments.php"
        response = authenticated_session_admin.get(admin_url)
        
        assert response.status_code == 200
        assert "доступ запрещен" not in response.text.lower()
    
    @pytest.mark.api
    @pytest.mark.user
    def test_user_access_to_admin_page_denied(self, authenticated_session_user, base_url):
        """Тест запрета доступа пользователя к административной странице"""
        admin_url = f"{base_url}/admin_tournaments.php"
        response = authenticated_session_user.get(admin_url, allow_redirects=False)
        assert (response.status_code in [302, 303, 307, 403] or 
                "доступ запрещен" in response.text.lower() or
                "доступ запрещён" in response.text.lower())