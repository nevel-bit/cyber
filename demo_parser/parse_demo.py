#!/usr/bin/env python3
import sys
import json
from awpy import DemoParser

def parse_demo(demo_path):
    """Парсит демо-файл и возвращает расширенную статистику"""
    try:
        parser = DemoParser(demofile=demo_path, parse_rate=128)
        
        data = parser.parse()
        
        result = {
            "teams": {
                "CT": {
                    "name": "Counter-Terrorists",
                    "score": 0,
                    "players": []
                },
                "T": {
                    "name": "Terrorists",
                    "score": 0,
                    "players": []
                }
            },
            "rounds_data": [] 
        }
        
        if 'gameRounds' in data and len(data['gameRounds']) > 0:
            last_round = data['gameRounds'][-1]
            if 'ctScore' in last_round:
                result['teams']['CT']['score'] = last_round['ctScore']
            if 'tScore' in last_round:
                result['teams']['T']['score'] = last_round['tScore']
        
        player_stats = {}
        
        player_impact_data = {}
        
        rounds_info = []
        if 'gameRounds' in data:
            for round_num, round_data in enumerate(data['gameRounds'], 1):
                ct_score = round_data.get('ctScore', 0)
                t_score = round_data.get('tScore', 0)
                
                importance = 1.0
                if ct_score == 15 and t_score == 15:
                    importance = 1.5 
                elif ct_score == 15 or t_score == 15:
                    importance = 1.4 
                elif ct_score >= 16 or t_score >= 16:
                    importance = 1.6 
                elif round_num == 1 or round_num == 16:
                    importance = 1.2 
                
                rounds_info.append({
                    'round': round_num,
                    'ct_score': ct_score,
                    't_score': t_score,
                    'importance': importance,
                    'winner': round_data.get('winningSide', 'Unknown')
                })
        
        result['rounds_data'] = rounds_info
        
        if 'kills' in data:
            round_kills = {}  
            for kill in data['kills']:
                attacker_id = kill.get('attackerSteamID')
                victim_id = kill.get('victimSteamID')
                round_num = kill.get('roundNum', 0)
                
                if attacker_id and attacker_id != victim_id:
                    if attacker_id not in player_stats:
                        player_stats[attacker_id] = {
                            'name': kill.get('attackerName', 'Unknown'),
                            'team': kill.get('attackerSide', 'Unknown'),
                            'kills': 0,
                            'deaths': 0,
                            'headshots': 0,
                            'grenade_damage': 0,
                            'enemies_flashed': 0,
                            'opening_kills': 0,
                            'clutch_kills': 0,
                            'multikills': 0,
                            'impact_score': 0.0
                        }
                    
                    if attacker_id not in player_impact_data:
                        player_impact_data[attacker_id] = {
                            'kill_impacts': [],
                            'survival_bonus': 0,
                            'utility_impact': 0
                        }
                    
                    player_stats[attacker_id]['kills'] += 1
                    
                    if kill.get('isHeadshot', False):
                        player_stats[attacker_id]['headshots'] += 1
                    
                    if round_num not in round_kills:
                        round_kills[round_num] = {}
                    if attacker_id not in round_kills[round_num]:
                        round_kills[round_num][attacker_id] = 0
                    round_kills[round_num][attacker_id] += 1
                    
                    kill_weight = 1.0
                    
                    if kill.get('isFirstKill', False):
                        kill_weight *= 1.5
                        player_stats[attacker_id]['opening_kills'] += 1
                    
                    attacker_alive = kill.get('attackerTeamAlive', 5)
                    victim_alive = kill.get('victimTeamAlive', 5)
                    if attacker_alive < victim_alive:
                        kill_weight *= 1.5
                        player_stats[attacker_id]['clutch_kills'] += 1
                    
                    if round_num <= len(rounds_info):
                        round_importance = rounds_info[round_num - 1]['importance']
                        kill_weight *= round_importance
                    
                    player_impact_data[attacker_id]['kill_impacts'].append(kill_weight)
                
                if victim_id:
                    if victim_id not in player_stats:
                        player_stats[victim_id] = {
                            'name': kill.get('victimName', 'Unknown'),
                            'team': kill.get('victimSide', 'Unknown'),
                            'kills': 0,
                            'deaths': 0,
                            'headshots': 0,
                            'grenade_damage': 0,
                            'enemies_flashed': 0,
                            'opening_kills': 0,
                            'clutch_kills': 0,
                            'multikills': 0,
                            'impact_score': 0.0
                        }
                    
                    player_stats[victim_id]['deaths'] += 1
            
            for round_num, players in round_kills.items():
                for player_id, kill_count in players.items():
                    if kill_count >= 3:
                        player_stats[player_id]['multikills'] += 1
        
        if 'damages' in data:
            for damage in data['damages']:
                attacker_id = damage.get('attackerSteamID')
                weapon = damage.get('weapon', '')
                hp_damage = damage.get('hpDamage', 0)
                
                if attacker_id and any(gren in weapon.lower() for gren in ['grenade', 'molotov', 'incendiary', 'hegrenade']):
                    if attacker_id in player_stats:
                        player_stats[attacker_id]['grenade_damage'] += hp_damage
                    
                    if attacker_id in player_impact_data:
                        player_impact_data[attacker_id]['utility_impact'] += hp_damage / 100
        
        if 'flashes' in data:
            for flash in data['flashes']:
                attacker_id = flash.get('attackerSteamID')
                victim_id = flash.get('playerSteamID')
                flash_duration = flash.get('flashDuration', 0)
                
                if attacker_id and victim_id and attacker_id != victim_id:
                    if attacker_id in player_stats:
                        attacker_team = player_stats[attacker_id]['team']
                        victim_team = player_stats.get(victim_id, {}).get('team', '')
                        
                        if attacker_team != victim_team:
                            player_stats[attacker_id]['enemies_flashed'] += 1
                            
                            if attacker_id in player_impact_data and flash_duration > 1.0:
                                player_impact_data[attacker_id]['utility_impact'] += 0.3
        
     
        for player_id, stats in player_stats.items():
            impact_score = 0.0
            
            if player_id in player_impact_data:
                kill_impact = sum(player_impact_data[player_id]['kill_impacts'])
                impact_score += kill_impact * 0.4
                
                utility_impact = player_impact_data[player_id]['utility_impact']
                impact_score += utility_impact * 0.2
            
            if stats['deaths'] > 0:
                kd_ratio = stats['kills'] / stats['deaths']
                survival_impact = min(kd_ratio, 2.0)
                impact_score += survival_impact * 0.15
            else:
                impact_score += 2.0 * 0.15
            
            economy_impact = (stats['opening_kills'] * 1.5 + stats['clutch_kills'] * 2.0) / max(stats['kills'], 1)
            impact_score += economy_impact * 0.15
            
            stats['impact_score'] = round(impact_score, 2)
        
        for player_id, stats in player_stats.items():
            hs_percent = round((stats['headshots'] / stats['kills'] * 100)) if stats['kills'] > 0 else 0
            kd_ratio = round(stats['kills'] / stats['deaths'], 2) if stats['deaths'] > 0 else stats['kills']
            
            player_data = {
                'name': stats['name'],
                'kills': stats['kills'],
                'deaths': stats['deaths'],
                'kd_ratio': kd_ratio,
                'hs_percent': hs_percent,
                'grenade_damage': round(stats['grenade_damage']),
                'enemies_flashed': stats['enemies_flashed'],
                'opening_kills': stats['opening_kills'],
                'clutch_kills': stats['clutch_kills'],
                'multikills': stats['multikills'],
                'impact_rating': stats['impact_score']
            }
            
            if stats['team'] == 'CT':
                result['teams']['CT']['players'].append(player_data)
            elif stats['team'] == 'T':
                result['teams']['T']['players'].append(player_data)
        
        result['teams']['CT']['players'].sort(key=lambda x: x['impact_rating'], reverse=True)
        result['teams']['T']['players'].sort(key=lambda x: x['impact_rating'], reverse=True)
        
        return result
        
    except Exception as e:
        return {'error': str(e)}

if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(json.dumps({'error': 'Не указан путь к демо-файлу'}))
        sys.exit(1)
    
    demo_path = sys.argv[1]
    result = parse_demo(demo_path)
    print(json.dumps(result, ensure_ascii=False, indent=2))