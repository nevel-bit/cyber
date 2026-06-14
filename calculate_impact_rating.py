#!/usr/bin/env python3
"""
Расчет Impact Rating на основе собранной статистики игрока

Impact Rating - комплексная оценка полезности игрока в матче,
учитывающая не только количество убийств, но и их качество.
"""

def calculate_impact_rating(player_stats, total_rounds=30):
    """
    Рассчитывает Impact Rating для игрока
    
    Параметры:
        player_stats (dict): Словарь со статистикой игрока
            - kills: общее количество убийств
            - deaths: общее количество смертей
            - damage: суммарный урон
            - utility_damage: урон от гранат
            - hs_percent: процент убийств в голову
            - opening_kills: первые убийства в раунде
            - opening_deaths: первые смерти в раунде
            - clutch_rounds: выигранные клатч-раунды (остался один и выиграл)
            - multikills: раунды с 2+ убийствами
            - enemies_flashed: ослепленные враги
            - rounds_survived: выжившие раунды
        total_rounds (int): Общее количество раундов в матче
    
    Возвращает:
        float: Impact Rating от 0.0 до 2.0
    """
    
    # Извлекаем данные
    kills = player_stats.get('kills', 0)
    deaths = player_stats.get('deaths', 0)
    damage = player_stats.get('damage', 0)
    utility_damage = player_stats.get('utility_damage', 0)
    hs_percent = player_stats.get('hs_percent', 0)
    opening_kills = player_stats.get('opening_kills', 0)
    opening_deaths = player_stats.get('opening_deaths', 0)
    clutch_rounds = player_stats.get('clutch_rounds', 0)
    multikills = player_stats.get('multikills', 0)
    enemies_flashed = player_stats.get('enemies_flashed', 0)
    rounds_survived = player_stats.get('rounds_survived', 0)
    
    # Защита от деления на ноль
    if kills == 0:
        return 0.0
    
    # ========================================
    # КОМПОНЕНТЫ IMPACT RATING
    # ========================================
    
    # 1. KILL QUALITY (30% от оценки)
    # Оценивает качество убийств через специальные метрики
    kill_quality = 0.0
    
    # Opening kills - очень важны (дают численное преимущество)
    opening_ratio = opening_kills / kills
    kill_quality += opening_ratio * 1.5
    
    # Opening deaths - негативный фактор (умер первым = подвел команду)
    # Вычитаем из оценки, но не даем уйти в минус
    opening_death_penalty = opening_deaths / max(total_rounds, 1) * 0.5
    kill_quality -= opening_death_penalty
    
    # Clutch rounds - критически важны (выиграл раунд оставшись один)
    clutch_ratio = clutch_rounds / max(total_rounds, 1)
    kill_quality += clutch_ratio * 2.0
    
    # Multikills - показатель доминирования
    multikill_ratio = multikills / kills
    kill_quality += multikill_ratio * 1.3
    
    # Не даем уйти в минус и ограничиваем максимум
    kill_quality = max(0.0, min(kill_quality, 2.0))
    
    # 2. ACCURACY & SURVIVAL (25% от оценки)
    # Оценивает точность и выживаемость игрока
    accuracy_survival = 0.0
    
    # K/D ratio (ограничен максимумом 2.5)
    if deaths > 0:
        kd_ratio = kills / deaths
        accuracy_survival += min(kd_ratio, 2.5) * 0.6
    else:
        accuracy_survival += 2.5 * 0.6  # Максимум если не умер
    
    # Headshot percentage (бонус за точность)
    # 50%+ HS = отлично (1.0), 30% HS = средне (0.6), <20% HS = слабо
    hs_score = min(hs_percent / 50.0, 1.0)
    accuracy_survival += hs_score * 0.4
    
    # Нормализуем к шкале 0-2.0
    accuracy_survival = min(accuracy_survival, 2.0)
    
    # 3. DAMAGE IMPACT (25% от оценки)
    # Оценивает вклад через нанесенный урон
    damage_score = 0.0
    
    # Средний урон на раунд (ADR)
    avg_damage_per_round = damage / max(total_rounds, 1)
    
    # Нормализуем: 75+ ADR = отлично (2.0), 50 ADR = средне (1.33), 37.5 ADR = слабо (1.0)
    damage_score = min(avg_damage_per_round / 37.5, 2.0)
    
    # 4. UTILITY USAGE (20% от оценки)
    # Оценивает эффективность использования гранат
    utility_score = 0.0
    
    # Урон от гранат на раунд
    utility_damage_per_round = utility_damage / max(total_rounds, 1)
    # Каждые 10 урона на раунд = 1 балл
    utility_score += utility_damage_per_round / 10.0
    
    # Ослепления врагов на раунд
    flashes_per_round = enemies_flashed / max(total_rounds, 1)
    # Каждое ослепление на раунд = 2 балла
    utility_score += flashes_per_round * 2.0
    
    # Ограничиваем максимум
    utility_score = min(utility_score, 2.0)
    
    # ========================================
    # ИТОГОВЫЙ РАСЧЕТ
    # ========================================
    
    impact_rating = (
        kill_quality * 0.30 +
        accuracy_survival * 0.25 +
        damage_score * 0.25 +
        utility_score * 0.20
    )
    
    # Нормализуем к шкале 0.0 - 2.0
    impact_rating = max(0.0, min(impact_rating, 2.0))
    
    return round(impact_rating, 2)


def calculate_for_all_players(data):
    """
    Рассчитывает Impact Rating для всех игроков
    
    Параметры:
        data (dict): Словарь с данными
            - total_rounds: общее количество раундов
            - players: список словарей со статистикой игроков
    
    Возвращает:
        list: Список игроков с добавленным полем 'impact_rating'
    """
    total_rounds = data.get('total_rounds', 30)
    players_data = data.get('players', [])
    
    result = []
    
    for player in players_data:
        impact_rating = calculate_impact_rating(player, total_rounds)
        player['impact_rating'] = impact_rating
        result.append(player)
    
    # Сортируем по Impact Rating (от большего к меньшему)
    result.sort(key=lambda x: x['impact_rating'], reverse=True)
    
    return result


def interpret_rating(rating):
    """
    Интерпретирует значение Impact Rating
    
    Параметры:
        rating (float): Impact Rating от 0.0 до 2.0
    
    Возвращает:
        str: Текстовая интерпретация
    """
    if rating >= 1.5:
        return "Отличная игра (MVP)"
    elif rating >= 1.0:
        return "Хорошая игра"
    elif rating >= 0.5:
        return "Средняя игра"
    else:
        return "Слабая игра"


# Пример использования
if __name__ == '__main__':
    import json
    import sys
    
    # Читаем данные из stdin или файла
    if len(sys.argv) > 1:
        with open(sys.argv[1], 'r', encoding='utf-8') as f:
            data = json.load(f)
    else:
        data = json.load(sys.stdin)
    
    # Рассчитываем Impact Rating для всех игроков
    if 'players' in data:
        players_with_rating = calculate_for_all_players(data)
        
        # Выводим результат
        result = {
            'total_rounds': data.get('total_rounds', 30),
            'players': players_with_rating
        }
        print(json.dumps(result, ensure_ascii=False, indent=2))
    else:
        print(json.dumps({'error': 'Неверный формат данных'}, ensure_ascii=False))
