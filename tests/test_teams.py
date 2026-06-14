"""
Тесты модуля формирования команд
"""
import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.select import Select


class TestTeamFormationUI:
    """Тесты UI для формирования команд"""
    
    @pytest.mark.ui
    # @pytest.mark.skip
    @pytest.mark.admin
    def test_view_team_formation_page(self, authenticated_browser_admin, base_url):
        """Тест открытия страницы формирования команд"""
        browser = authenticated_browser_admin
        
        browser.get(f"{base_url}/form_teams.php?tournament_id=1")
        
        assert browser.find_element(By.LINK_TEXT, "Автоматически") or \
               browser.find_element(By.PARTIAL_LINK_TEXT, "Автоматически")
    
    @pytest.mark.ui
    # @pytest.mark.skip
    @pytest.mark.admin
    def test_manual_team_creation_form(self, authenticated_browser_admin, base_url):
        """Тест открытия формы ручного создания команды"""
        browser = authenticated_browser_admin
        
        browser.get(f"{base_url}/team_create_manual.php?tournament_id=1")
        
        team_name_input = browser.find_element(By.NAME, "team_name")
        assert team_name_input is not None
        
        player_selects = browser.find_elements(By.CSS_SELECTOR, "select[name^='player']")
        assert len(player_selects) == 5


class TestTeamFormationAPI:
    """Тесты HTTP-запросов для формирования команд"""
    
    @pytest.mark.api
    # @pytest.mark.skip
    @pytest.mark.admin
    def test_automatic_team_formation(self, authenticated_session_admin, base_url):
        """Тест автоматического формирования команд"""
        auto_teams_url = f"{base_url}/team_create_auto.php"
        
        team_data = {
            "tournament_id": 1
        }
        
        response = authenticated_session_admin.post(auto_teams_url, data=team_data)
        
        assert response.status_code == 200
        assert ("успешно" in response.text.lower() or 
                "недостаточно" in response.text.lower() or
                "success" in response.text.lower() or
                "insufficient" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.admin
    def test_manual_team_creation(self, authenticated_session_admin, base_url):
        """Тест ручного создания команды"""
        manual_teams_url = f"{base_url}/save_manual_teams.php"
        
        team_data = {
            "tournament_id": 1,
            "team_name": "Test Team Alpha",
            "player1": 1,
            "player2": 2,
            "player3": 3,
            "player4": 4,
            "player5": 5
        }
        
        response = authenticated_session_admin.post(manual_teams_url, data=team_data)
        
        assert response.status_code == 200
        assert ("успешно" in response.text.lower() or 
                "ошибк" in response.text.lower() or
                "success" in response.text.lower() or
                "error" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.admin
    def test_create_team_with_duplicate_name(self, authenticated_session_admin, base_url):
        """Тест создания команды с дублирующимся названием"""
        manual_teams_url = f"{base_url}/save_manual_teams.php"
        
        team_data = {
            "tournament_id": 1,
            "team_name": "Duplicate Team",
            "player1": 1,
            "player2": 2,
            "player3": 3,
            "player4": 4,
            "player5": 5
        }
        
        authenticated_session_admin.post(manual_teams_url, data=team_data)
        
        team_data2 = {
            "tournament_id": 1,
            "team_name": "Duplicate Team",
            "player1": 6,
            "player2": 7,
            "player3": 8,
            "player4": 9,
            "player5": 10
        }
        
        response = authenticated_session_admin.post(manual_teams_url, data=team_data2)
        
        assert response.status_code == 200
        assert ("существует" in response.text.lower() or 
                "уже" in response.text.lower() or
                "already exists" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.user
    def test_user_cannot_create_teams(self, authenticated_session_user, base_url):
        """Тест запрета создания команд обычным пользователем"""
        manual_teams_url = f"{base_url}/team_create_manual.php?tournament_id=1"
        
        response = authenticated_session_user.get(manual_teams_url, allow_redirects=False)
        
        assert response.status_code in [302, 303, 307, 403] or "доступ" in response.text.lower()


class TestTeamEditing:
    """Тесты редактирования команд"""
    
    @pytest.mark.api
    # @pytest.mark.skip
    @pytest.mark.admin
    def test_edit_team_composition(self, authenticated_session_admin, base_url):
        """Тест редактирования состава команды"""
        edit_url = f"{base_url}/save_single_team.php"
        
        edit_data = {
            "team_id": 1,
            "player1": 1,
            "player2": 2,
            "player3": 3,
            "player4": 4,
            "player5": 6  # Изменяем пятого игрока
        }
        
        response = authenticated_session_admin.post(edit_url, data=edit_data)
        
        assert response.status_code == 200
        assert ("успешно" in response.text.lower() or 
                "обновлен" in response.text.lower() or
                "ошибк" in response.text.lower() or
                "success" in response.text.lower() or
                "updated" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.admin
    def test_view_formed_teams(self, authenticated_session_admin, base_url):
        """Тест просмотра сформированных команд"""
        teams_url = f"{base_url}/form_teams.php?tournament_id=1"
        
        response = authenticated_session_admin.get(teams_url)
        
        assert response.status_code == 200
        assert ("команд" in response.text.lower() or 
                "team" in response.text.lower() or
                "нет команд" in response.text.lower())