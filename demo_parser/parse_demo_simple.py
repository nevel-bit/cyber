#!/usr/bin/env python3
import sys
import json
from awpy import Demo

def parse_demo(demo_path):
    try:
        demo = Demo(demo_path)
        demo.parse()
        
        if demo.kills is None or demo.kills.is_empty():
            return {'error': 'Нет данных об убийствах в демо-файле'}
        player_stats = {}
        
        round_kills = {}
        first_kill_in_round = {}
        first_death_in_round = {} 
        round_deaths = {}
        round_player_teams = {}
        
        total_rounds = demo.kills['round_num'].max() if not demo.kills.is_empty() else 0
        
       
        kills_list = demo.kills.to_dicts()
        
        for kill in kills_list:
            attacker_id = kill.get('attacker_steamid')
            victim_id = kill.get('victim_steamid')
            round_num = kill.get('round_num', 0)
            tick = kill.get('tick', 0)
            
            if not attacker_id or attacker_id == victim_id or attacker_id == 0:
                continue
            
            if attacker_id not in player_stats:
                player_stats[attacker_id] = {
                    'name': kill.get('attacker_name', 'Unknown'),
                    'team': kill.get('attacker_side', 'Unknown'),
                    'kills': 0,
                    'deaths': 0,
                    'headshots': 0,
                    'damage': 0,
                    'utility_damage': 0,
                    'opening_kills': 0,
                    'opening_deaths': 0,
                    'clutch_rounds': 0,
                    'multikills': 0,
                    'enemies_flashed': 0,
                    'rounds_survived': 0
                }
            
            if victim_id and victim_id != 0 and victim_id not in player_stats:
                player_stats[victim_id] = {
                    'name': kill.get('victim_name', 'Unknown'),
                    'team': kill.get('victim_side', 'Unknown'),
                    'kills': 0,
                    'deaths': 0,
                    'headshots': 0,
                    'damage': 0,
                    'utility_damage': 0,
                    'opening_kills': 0,
                    'opening_deaths': 0,
                    'clutch_rounds': 0,
                    'multikills': 0,
                    'enemies_flashed': 0,
                    'rounds_survived': 0
                }
            
            player_stats[attacker_id]['kills'] += 1
            if victim_id and victim_id != 0:
                player_stats[victim_id]['deaths'] += 1
                
                if round_num not in round_deaths:
                    round_deaths[round_num] = {}
                round_deaths[round_num][victim_id] = tick
            
            if kill.get('headshot', False):
                player_stats[attacker_id]['headshots'] += 1
            
            if round_num not in round_player_teams:
                round_player_teams[round_num] = {}
            round_player_teams[round_num][attacker_id] = kill.get('attacker_side', 'Unknown')
            if victim_id and victim_id != 0:
                round_player_teams[round_num][victim_id] = kill.get('victim_side', 'Unknown')
            
            if round_num not in round_kills:
                round_kills[round_num] = {}
            if attacker_id not in round_kills[round_num]:
                round_kills[round_num][attacker_id] = 0
            round_kills[round_num][attacker_id] += 1
            
            if round_num not in first_kill_in_round:
                first_kill_in_round[round_num] = attacker_id
                player_stats[attacker_id]['opening_kills'] += 1
            
            if victim_id and victim_id != 0 and round_num not in first_death_in_round:
                first_death_in_round[round_num] = victim_id
                player_stats[victim_id]['opening_deaths'] += 1
            
            if kill.get('assistedflash', False):
                assister_id = kill.get('assister_steamid')
                if assister_id and assister_id != 0:
                    if assister_id not in player_stats:
                        player_stats[assister_id] = {
                            'name': kill.get('assister_name', 'Unknown'),
                            'team': kill.get('assister_side', 'Unknown'),
                            'kills': 0,
                            'deaths': 0,
                            'headshots': 0,
                            'damage': 0,
                            'utility_damage': 0,
                            'opening_kills': 0,
                            'opening_deaths': 0,
                            'clutch_rounds': 0,
                            'multikills': 0,
                            'enemies_flashed': 0,
                            'rounds_survived': 0
                        }
                    player_stats[assister_id]['enemies_flashed'] += 1
        
        for round_num, players in round_kills.items():
            for player_id, kill_count in players.items():
                if kill_count >= 2:
                    player_stats[player_id]['multikills'] += 1
        
        round_winners = {}
        if hasattr(demo, 'rounds') and not demo.rounds.is_empty():
            for round_info in demo.rounds.to_dicts():
                round_num = round_info.get('round_num')
                winner = round_info.get('winner', '').upper()
                if round_num and winner:
                    round_winners[round_num] = winner
        
        for round_num in range(1, total_rounds + 1):
            if round_num not in round_player_teams or round_num not in round_winners:
                continue
            
            winner_team = round_winners[round_num]
            
            players_in_round = round_player_teams[round_num]
            deaths_in_round = round_deaths.get(round_num, {})
            
            ct_players = set()
            t_players = set()
            for pid, team in players_in_round.items():
                if team.lower() == 'ct':
                    ct_players.add(pid)
                elif team.lower() == 't':
                    t_players.add(pid)
            
            ct_alive = ct_players - set(deaths_in_round.keys())
            t_alive = t_players - set(deaths_in_round.keys())
            
            if winner_team == 'CT' and len(ct_alive) == 1:
                clutch_player = list(ct_alive)[0]
                if clutch_player in player_stats:
                    player_stats[clutch_player]['clutch_rounds'] += 1
            
            if winner_team == 'T' and len(t_alive) == 1:
                clutch_player = list(t_alive)[0]
                if clutch_player in player_stats:
                    player_stats[clutch_player]['clutch_rounds'] += 1
        
        if not demo.damages.is_empty():
            damages_list = demo.damages.to_dicts()
            
            for damage_event in damages_list:
                attacker_id = damage_event.get('attacker_steamid')
                weapon = damage_event.get('weapon', '').lower()
                hp_damage = damage_event.get('dmg_health', 0)
                
                if not attacker_id or attacker_id == 0 or attacker_id not in player_stats:
                    continue
                
                player_stats[attacker_id]['damage'] += hp_damage
                
                grenade_weapons = ['hegrenade', 'molotov', 'incgrenade', 'inferno']
                if any(gren in weapon for gren in grenade_weapons):
                    player_stats[attacker_id]['utility_damage'] += hp_damage
        
    
        for player_id, stats in player_stats.items():
            deaths_in_rounds = stats['deaths']
            stats['rounds_survived'] = max(0, total_rounds - deaths_in_rounds)
        
        result = {
            'total_rounds': int(total_rounds),
            'players': []
        }
        
        for player_id, stats in player_stats.items():
            hs_percent = round((stats['headshots'] / stats['kills'] * 100)) if stats['kills'] > 0 else 0
            
            player_data = {
                'steam_id': str(player_id),
                'name': stats['name'],
                'team': stats['team'],
                'kills': stats['kills'],
                'deaths': stats['deaths'],
                'damage': stats['damage'],
                'utility_damage': stats['utility_damage'],
                'hs_percent': hs_percent,
                'opening_kills': stats['opening_kills'],
                'opening_deaths': stats['opening_deaths'],
                'clutch_rounds': stats['clutch_rounds'],
                'multikills': stats['multikills'],
                'enemies_flashed': stats['enemies_flashed'],
                'rounds_survived': stats['rounds_survived']
            }
            
            result['players'].append(player_data)
        
        return result
        
    except Exception as e:
        import traceback
        return {'error': f'{str(e)}\n{traceback.format_exc()}'}

if __name__ == '__main__':
    if len(sys.argv) < 2:
        print(json.dumps({'error': 'Не указан путь к демо-файлу'}))
        sys.exit(1)
    
    demo_path = sys.argv[1]
    result = parse_demo(demo_path)
    print(json.dumps(result, ensure_ascii=False, indent=2))
