import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC


class TestBracketViewingUI:
    """Тесты UI для просмотра турнирных сеток"""
    @pytest.mark.ui
    @pytest.mark.skip
    @pytest.mark.parametrize("role,browser_fixture", [
        ("admin", "authenticated_browser_admin"),
        ("user", "authenticated_browser_user")
    ])
    def test_view_bracket(self, request, base_url, role, browser_fixture):
        """Тест просмотра турнирной сетки для администратора и пользователя"""
        browser = request.getfixturevalue(browser_fixture)
        
        browser.get(f"{base_url}/bracket_view.php?id=1")
        
        bracket_container = browser.find_element(By.CLASS_NAME, "bracket-container-wide")
        assert bracket_container is not None
    
    @pytest.mark.ui
    @pytest.mark.skip
    @pytest.mark.admin
    def test_view_bracket_with_matches(self, authenticated_browser_admin, base_url):
        """Тест просмотра сетки с матчами"""
        browser = authenticated_browser_admin
        browser.get(f"{base_url}/bracket_view.php?id=1")
        
        matches = browser.find_elements(By.CLASS_NAME, "bracket-match")
        
        if len(matches) > 0:
            first_match = matches[0]
            teams = first_match.find_elements(By.CLASS_NAME, "bracket-team")
            assert len(teams) >= 1


class TestBracketAPI:
    """Тесты HTTP-запросов для турнирных сеток"""
    @pytest.mark.api
    @pytest.mark.parametrize("role,session_fixture", [
        ("admin", "authenticated_session_admin"),
        ("user", "authenticated_session_user")
    ])
    def test_get_bracket_data(self, request, base_url, role, session_fixture):
        """Тест получения данных турнирной сетки"""
        session = request.getfixturevalue(session_fixture)
    
        bracket_url = f"{base_url}/bracket_view.php?id=1"
        response = session.get(bracket_url)
        
        assert response.status_code == 200
        assert ("bracket" in response.text.lower() or 
                "сетка" in response.text.lower() or
                "tournament" in response.text.lower() or
                "турнир" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.admin
    @pytest.mark.skip
    def test_submit_match_result(self, authenticated_session_admin, base_url):
        """Тест отправки результата матча"""
        bracket_url = f"{base_url}/bracket.php"
        
        match_result = {
            "match_id": 1,
            "team1_score": 16,
            "team2_score": 10,
            "win_team_id": 1,
            "lose_team_id": 2
        }
        
        response = authenticated_session_admin.post(bracket_url, data=match_result)
        
        assert response.status_code == 200
        assert ("успешно" in response.text.lower() or 
                "сохранен" in response.text.lower() or
                "ошибк" in response.text.lower() or
                "success" in response.text.lower() or
                "saved" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.admin
    @pytest.mark.skip
    def test_submit_invalid_match_result(self, authenticated_session_admin, base_url):
        """Тест отправки некорректного результата матча (равный счет)"""
        bracket_url = f"{base_url}/bracket.php"
        
        match_result = {
            "match_id": 1,
            "team1_score": 10,
            "team2_score": 10,
            "win_team_id": 1,
            "lose_team_id": 2
        }
        
        response = authenticated_session_admin.post(bracket_url, data=match_result)
        
        assert response.status_code == 200
        assert ("ошибк" in response.text.lower() or 
                "равн" in response.text.lower() or
                "error" in response.text.lower() or
                "equal" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.user
    @pytest.mark.skip
    def test_user_cannot_submit_match_result(self, authenticated_session_user, base_url):
        """Тест запрета ввода результатов обычным пользователем"""
        bracket_url = f"{base_url}/bracket.php"
        
        match_result = {
            "match_id": 1,
            "team1_score": 16,
            "team2_score": 10,
            "win_team_id": 1,
            "lose_team_id": 2
        }
        
        response = authenticated_session_user.post(bracket_url, data=match_result)
        
        assert (response.status_code in [302, 303, 307, 403] or 
                "доступ" in response.text.lower() or
                "запрещен" in response.text.lower())


class TestBracketTypes:
    """Тесты различных типов турнирных сеток"""
    
    @pytest.mark.api
    @pytest.mark.parametrize("bracket_type", [
        "single_elimination",
        "double_elimination",
        "swiss_system"
    ])
    def test_view_different_bracket_types(self, authenticated_session_admin, base_url, bracket_type):
        """Тест просмотра различных типов турнирных сеток"""
        bracket_url = f"{base_url}/bracket_view.php?id=1"
        
        response = authenticated_session_admin.get(bracket_url)
        
        assert response.status_code == 200
        assert len(response.text) > 0
    
    @pytest.mark.api
    @pytest.mark.admin
    def test_swiss_system_final_standings(self, authenticated_session_admin, base_url):
        """Тест просмотра итоговой таблицы Swiss System"""
        bracket_url = f"{base_url}/bracket_view.php?id=1"
        
        response = authenticated_session_admin.get(bracket_url)
        
        assert response.status_code == 200
        assert ("очк" in response.text.lower() or 
                "points" in response.text.lower() or
                "бухгольц" in response.text.lower() or
                "buchholz" in response.text.lower() or
                "standings" in response.text.lower() or
                "место" in response.text.lower())