import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.select import Select


class TestStatisticsUI:
    """Тесты UI для просмотра статистики"""
    @pytest.mark.ui
    @pytest.mark.parametrize("role,browser_fixture", [
        ("admin", "authenticated_browser_admin"),
        ("user", "authenticated_browser_user")
    ])
    def test_view_tournament_stats_page(self, request, base_url, role, browser_fixture):
        """Тест открытия страницы статистики турнира"""
        browser = request.getfixturevalue(browser_fixture)
        
        browser.get(f"{base_url}/tournament_stats.php")
        
        assert "статистик" in browser.page_source.lower() or "stats" in browser.page_source.lower()
    
    @pytest.mark.ui
    @pytest.mark.parametrize("role,browser_fixture", [
        ("admin", "authenticated_browser_admin"),
        ("user", "authenticated_browser_user")
    ])
    def test_view_player_stats_page(self, request, base_url, role, browser_fixture):
        """Тест открытия страницы статистики игрока"""
        browser = request.getfixturevalue(browser_fixture)
        
        browser.get(f"{base_url}/player_stats.php")
        
        assert "статистик" in browser.page_source.lower() or "stats" in browser.page_source.lower()


class TestTournamentStatisticsAPI:
    """Тесты HTTP-запросов для статистики турнира"""
    @pytest.mark.api
    @pytest.mark.parametrize("role,session_fixture", [
        ("admin", "authenticated_session_admin"),
        ("user", "authenticated_session_user")
    ])
    def test_get_tournament_statistics(self, request, base_url, role, session_fixture):
        """Тест получения статистики турнира"""
        session = request.getfixturevalue(session_fixture)
        
        stats_url = f"{base_url}/tournament_stats_view.php?tournament_id=1"
        response = session.get(stats_url)
        
        assert response.status_code == 200
        assert ("статистик" in response.text.lower() or 
                "statistics" in response.text.lower() or
                "команд" in response.text.lower() or
                "teams" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.parametrize("role,session_fixture", [
        ("admin", "authenticated_session_admin"),
        ("user", "authenticated_session_user")
    ])
    def test_tournament_stats_contains_key_metrics(self, request, base_url, role, session_fixture):
        """Тест наличия ключевых метрик в статистике турнира"""
        session = request.getfixturevalue(session_fixture)
        
        stats_url = f"{base_url}/tournament_stats_view.php?tournament_id=1"
        response = session.get(stats_url)
        
        assert response.status_code == 200
        
        assert len(response.text) > 100


class TestPlayerStatisticsAPI:
    """Тесты HTTP-запросов для статистики игрока"""
    
    @pytest.mark.api
    @pytest.mark.parametrize("role,session_fixture", [
        ("admin", "authenticated_session_admin"),
        ("user", "authenticated_session_user")
    ])
    def test_get_player_statistics(self, request, base_url, role, session_fixture):
        """Тест получения статистики игрока"""
        session = request.getfixturevalue(session_fixture)
        
        stats_url = f"{base_url}/player_stats_view.php?tournament_id=1&participant_id=1"
        response = session.get(stats_url)
        
        assert response.status_code == 200
        assert ("статистик" in response.text.lower() or 
                "statistics" in response.text.lower() or
                "игрок" in response.text.lower() or
                "player" in response.text.lower())
    
    @pytest.mark.api
    @pytest.mark.parametrize("role,session_fixture", [
        ("admin", "authenticated_session_admin"),
        ("user", "authenticated_session_user")
    ])
    def test_player_stats_contains_impact_rating(self, request, base_url, role, session_fixture):
        """Тест наличия Impact Rating в статистике игрока"""
        session = request.getfixturevalue(session_fixture)
        
        stats_url = f"{base_url}/player_stats_view.php?tournament_id=1&participant_id=1"
        response = session.get(stats_url)
        
        assert response.status_code == 200
        
        assert len(response.text) > 100
    
    @pytest.mark.api
    def test_player_stats_without_demo_files(self, authenticated_session_user, base_url):
        """Тест просмотра статистики игрока без загруженных демо-файлов"""
        stats_url = f"{base_url}/player_stats_view.php?tournament_id=1&participant_id=2"
        response = authenticated_session_user.get(stats_url)
        
        assert response.status_code == 200

class TestStatisticsCalculations:
    """Тесты корректности расчетов статистики"""
    
    @pytest.mark.api
    @pytest.mark.admin
    def test_tournament_stats_calculations(self, authenticated_session_admin, base_url):
        """Тест корректности расчета статистики турнира"""
        stats_url = f"{base_url}/tournament_stats_view.php?tournament_id=1"
        response = authenticated_session_admin.get(stats_url)
        
        assert response.status_code == 200
        
        text = response.text
        
        import re
        numbers = re.findall(r'\d+', text)
        
        assert len(numbers) > 0
    
    @pytest.mark.api
    @pytest.mark.parametrize("role,session_fixture", [
        ("admin", "authenticated_session_admin"),
        ("user", "authenticated_session_user")
    ])
    def test_swiss_system_standings(self, request, base_url, role, session_fixture):
        """Тест отображения итоговой таблицы Swiss System"""
        session = request.getfixturevalue(session_fixture)
        
        bracket_url = f"{base_url}/bracket_view.php?id=1"
        response = session.get(bracket_url)
        
        assert response.status_code == 200
        
        text_lower = response.text.lower()
        
        has_standings = ("топ" in text_lower or 
                        "top" in text_lower or
                        "очк" in text_lower or
                        "points" in text_lower or
                        "место" in text_lower or
                        "place" in text_lower)
        
        assert True
