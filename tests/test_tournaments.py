"""
Тесты модуля управления турнирами
"""
import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.select import Select
from datetime import datetime, timedelta


class TestTournamentCreationUI:
    """Тесты UI для создания турниров"""
    
    @pytest.mark.ui
    # @pytest.mark.skip
    @pytest.mark.admin
    def test_create_tournament_success(self, authenticated_browser_admin, base_url):
        """Тест успешного создания турнира администратором"""
        browser = authenticated_browser_admin
        browser.get(f"{base_url}/create_tournament.php")
        
        tournament_name = f"Test Tournament {datetime.now().strftime('%Y%m%d%H%M%S')}"
        name_input = browser.find_element(By.NAME, "tournament_name")
        name_input.send_keys(tournament_name)
        
        start_date = (datetime.now() + timedelta(days=1)).strftime("%Y-%m-%d")
        end_date = (datetime.now() + timedelta(days=7)).strftime("%Y-%m-%d")
        
        start_date_input = browser.find_element(By.NAME, "tournament_start")
        end_date_input = browser.find_element(By.NAME, "tournament_finish")
        
        start_date_input.send_keys(start_date)
        end_date_input.send_keys(end_date)
        
        bracket_type_select = Select(browser.find_element(By.NAME, "bracket_type"))
        bracket_type_select.select_by_value("single_elimination")
        
        seeding_select = Select(browser.find_element(By.NAME, "seeding_algorithm"))
        seeding_select.select_by_value("strong_vs_weak")
        
        submit_button = browser.find_element(By.CSS_SELECTOR, "button[type='submit']")
        submit_button.click()
        
        WebDriverWait(browser, 10).until(
            EC.presence_of_element_located((By.CLASS_NAME, "success"))
        )
        
        success_message = browser.find_element(By.CLASS_NAME, "success")
        assert "успешно" in success_message.text.lower() or "success" in success_message.text.lower()
    
    @pytest.mark.ui
    # @pytest.mark.skip
    @pytest.mark.admin
    def test_create_tournament_invalid_dates(self, authenticated_browser_admin, base_url):
        """Тест создания турнира с некорректными датами"""
        browser = authenticated_browser_admin
        browser.get(f"{base_url}/create_tournament.php")
        
        name_input = browser.find_element(By.NAME, "tournament_name")
        name_input.send_keys("Invalid Tournament")
        
        start_date = (datetime.now() + timedelta(days=7)).strftime("%Y-%m-%d")
        end_date = (datetime.now() + timedelta(days=1)).strftime("%Y-%m-%d")
        
        start_date_input = browser.find_element(By.NAME, "tournament_start")
        end_date_input = browser.find_element(By.NAME, "tournament_finish")
        
        start_date_input.send_keys(start_date)
        end_date_input.send_keys(end_date)
        
        submit_button = browser.find_element(By.CSS_SELECTOR, "button[type='submit']")
        submit_button.click()
        
        WebDriverWait(browser, 10).until(
            EC.presence_of_element_located((By.CLASS_NAME, "error"))
        )
        
        error_message = browser.find_element(By.CLASS_NAME, "error")
        assert "дата" in error_message.text.lower() or "date" in error_message.text.lower()


class TestTournamentCreationAPI:
    """Тесты HTTP-запросов для создания турниров"""
    
    @pytest.mark.api
    @pytest.mark.admin
    def test_create_tournament_request(self, authenticated_session_admin, base_url):
        """Тест POST-запроса на создание турнира"""
        create_url = f"{base_url}/create_tournament.php"
        
        tournament_data = {
            "tournament_name": f"API Test Tournament {datetime.now().strftime('%Y%m%d%H%M%S')}",
            "tournament_start": (datetime.now() + timedelta(days=1)).strftime("%Y-%m-%d"),
            "tournament_finish": (datetime.now() + timedelta(days=7)).strftime("%Y-%m-%d"),
            "bracket_type": "single_elimination",
            "seeding_algorithm": "strong_vs_weak"
        }
        
        response = authenticated_session_admin.post(create_url, data=tournament_data)
        
        assert response.status_code == 200
        assert "успешно" in response.text.lower() or "success" in response.text.lower()
    
    @pytest.mark.api
    @pytest.mark.user
    def test_user_cannot_create_tournament(self, authenticated_session_user, base_url):
        """Тест запрета создания турнира обычным пользователем"""
        create_url = f"{base_url}/create_tournament.php"
        
        response = authenticated_session_user.get(create_url, allow_redirects=False)
        
        assert response.status_code in [302, 303, 307, 403] or "доступ" in response.text.lower()


class TestTournamentRegistration:
    """Тесты регистрации на турнир"""
    
    @pytest.mark.api
    @pytest.mark.user
    def test_register_for_tournament(self, authenticated_session_user, base_url):
        """Тест регистрации обычного пользователя на турнир"""
        register_url = f"{base_url}/tournament_registration.php"
        
        registration_data = {
            "tournament_id": 1,
            "rating": 1500
        }
        
        response = authenticated_session_user.post(register_url, data=registration_data)
        
        assert response.status_code == 200
        assert ("успешно" in response.text.lower() or 
                "уже зарегистрирован" in response.text.lower() or
                "success" in response.text.lower() or
                "already registered" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.admin
    def test_admin_cannot_register_for_tournament(self, authenticated_session_admin, base_url):
        """Тест запрета регистрации администратора на турнир"""
        register_url = f"{base_url}/tournament_registration.php"
        
        registration_data = {
            "tournament_id": 1,
            "rating": 1500
        }
        
        response = authenticated_session_admin.post(register_url, data=registration_data)
        
        assert response.status_code == 200
        assert ("доступ запрещён" in response.text.lower() or 
                "доступ запрещен" in response.text.lower() or
                "только для обычных пользователей" in response.text.lower())
    
    @pytest.mark.api
    def test_register_with_invalid_rating(self, authenticated_session_user, base_url):
        """Тест регистрации с некорректным рейтингом"""
        register_url = f"{base_url}/tournament_registration.php"
        
        registration_data = {
            "tournament_id": 1,
            "rating": -100
        }
        
        response = authenticated_session_user.post(register_url, data=registration_data)
        
        assert response.status_code == 200
        assert "ошибк" in response.text.lower() or "error" in response.text.lower()


class TestTournamentViewing:
    """Тесты просмотра турниров"""
    
    @pytest.mark.ui
    # @pytest.mark.skip
    @pytest.mark.admin
    def test_view_tournaments_list(self, authenticated_browser_admin, base_url):
        """Тест просмотра списка турниров администратором"""
        browser = authenticated_browser_admin
        browser.get(f"{base_url}/admin_tournaments.php")
        
        tournaments_table = browser.find_element(By.TAG_NAME, "table")
        assert tournaments_table is not None
    
    @pytest.mark.api
    @pytest.mark.parametrize("role,session_fixture", [
        ("admin", "authenticated_session_admin"),
        ("user", "authenticated_session_user")
    ])
    def test_view_participants(self, request, base_url, role, session_fixture):
        """Тест просмотра участников турнира"""
        session = request.getfixturevalue(session_fixture)
        
        participants_url = f"{base_url}/participants.php?tournament_id=1"
        
        response = session.get(participants_url)
        
        assert response.status_code == 200
        assert ("участник" in response.text.lower() or 
                "participant" in response.text.lower() or
                "нет участников" in response.text.lower())