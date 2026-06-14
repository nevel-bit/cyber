<?php
include "includes/header.php";

$mysqli = new mysqli("localhost", "root", "", "cyber2");
if ($mysqli->connect_errno) {
    die("Ошибка подключения к БД: " . $mysqli->connect_error);
}

$json_data = file_get_contents('stats/stats.json');
$all_tournaments_data = json_decode($json_data, true);

$message = "";
$selected_tournament = null;
$selected_participant = null;
$player_stats = null;

if (!isset($_GET["tournament_id"]) || !isset($_GET["participant_id"])) {
    header("Location: player_stats.php");
    exit();
}

$tournament_id = intval($_GET["tournament_id"]);
$participant_id = intval($_GET["participant_id"]);

$stmt = $mysqli->prepare("SELECT tournament_id, tournament_name, tournament_start, tournament_finish FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$result = $stmt->get_result();
$selected_tournament = $result->fetch_assoc();
$stmt->close();

if (!$selected_tournament) {
    $message = "<div class='error'>Выбранный турнир не найден</div>";
} else {
    $stmt = $mysqli->prepare("SELECT participant_id, participant_nickname, participant_rating FROM participants WHERE participant_id = ? AND tournament_id = ?");
    $stmt->bind_param("ii", $participant_id, $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $selected_participant = $result->fetch_assoc();
    $stmt->close();
    
    if (!$selected_participant) {
        $message = "<div class='error'>Выбранный игрок не найден в этом турнире</div>";
    } else {
        $tournament_data = null;
        foreach ($all_tournaments_data as $tournament) {
            if ($tournament['tournament_id'] == $tournament_id) {
                $tournament_data = $tournament;
                break;
            }
        }
        
        $player_matches_stats = [];
        $total_impact = 0;
        $total_kd = 0;
        $total_kills = 0;
        $total_deaths = 0;
        $total_avg = 0;
        $total_udmg = 0;
        $total_hs = 0;
        $total_opening_kills = 0;
        $total_opening_deaths = 0;
        $total_clutch = 0;
        $total_multikills = 0;
        $total_flashed = 0;
        $total_survived = 0;
        $matches_count = 0;
        
        if ($tournament_data && isset($tournament_data['matches'])) {
            foreach ($tournament_data['matches'] as $match) {
                if (!isset($match['players_stats']) || empty($match['players_stats'])) {
                    continue;
                }
                
                foreach ($match['players_stats'] as $player_stat) {
                    if ($player_stat['participant_id'] == $participant_id) {
                        $kills = $player_stat['kills'] ?? 0;
                        $deaths = $player_stat['deaths'] ?? 1;
                        $damage = $player_stat['damage'] ?? 0;
                        $utility_damage = $player_stat['utility_damage'] ?? 0;
                        $hs_percent = $player_stat['hs_percent'] ?? 0;
                        $opening_kills = $player_stat['opening_kills'] ?? 0;
                        $opening_deaths = $player_stat['opening_deaths'] ?? 0;
                        $clutch_rounds = $player_stat['clutch_rounds'] ?? 0;
                        $multikills = $player_stat['multikills'] ?? 0;
                        $enemies_flashed = $player_stat['enemies_flashed'] ?? 0;
                        $rounds_survived = $player_stat['rounds_survived'] ?? 0;
                        $impact_rating = $player_stat['impact_rating'] ?? 0;
                        $total_rounds = $match['total_rounds'] ?? 1;
                        
                        $kd = $deaths > 0 ? round($kills / $deaths, 2) : $kills;
                        $avg = $total_rounds > 0 ? round($damage / $total_rounds, 2) : 0;
                        
                        $player_matches_stats[] = [
                            'match_id' => $match['match_id'],
                            'impact_rating' => $impact_rating,
                            'kd' => $kd,
                            'kills' => $kills,
                            'deaths' => $deaths,
                            'avg' => $avg,
                            'udmg' => $utility_damage,
                            'hs%' => $hs_percent,
                            'opening_kills' => $opening_kills,
                            'opening_deaths' => $opening_deaths,
                            'clutch_rounds' => $clutch_rounds,
                            'multikills' => $multikills,
                            'enemies_flashed' => $enemies_flashed,
                            'rounds_survived' => $rounds_survived,
                            'win_team_name' => $match['win_team_name'] ?? '',
                            'lose_team_name' => $match['lose_team_name'] ?? ''
                        ];
                        
                        $total_impact += $impact_rating;
                        $total_kd += $kd;
                        $total_kills += $kills;
                        $total_deaths += $deaths;
                        $total_avg += $avg;
                        $total_udmg += $utility_damage;
                        $total_hs += $hs_percent;
                        $total_opening_kills += $opening_kills;
                        $total_opening_deaths += $opening_deaths;
                        $total_clutch += $clutch_rounds;
                        $total_multikills += $multikills;
                        $total_flashed += $enemies_flashed;
                        $total_survived += $rounds_survived;
                        $matches_count++;
                        
                        break;
                    }
                }
            }
        }
        
        if ($matches_count > 0) {
            $player_stats = [
                'impact_rating' => round($total_impact / $matches_count, 2),
                'kd' => round($total_kd / $matches_count, 2),
                'kills' => round($total_kills / $matches_count, 1),
                'deaths' => round($total_deaths / $matches_count, 1),
                'avg' => round($total_avg / $matches_count, 2),
                'udmg' => round($total_udmg / $matches_count, 0),
                'hs%' => round($total_hs / $matches_count, 1),
                'opening_kills' => round($total_opening_kills / $matches_count, 1),
                'opening_deaths' => round($total_opening_deaths / $matches_count, 1),
                'clutch_rounds' => round($total_clutch / $matches_count, 1),
                'multikills' => round($total_multikills / $matches_count, 1),
                'enemies_flashed' => round($total_flashed / $matches_count, 1),
                'rounds_survived' => round($total_survived / $matches_count, 1),
                'matches_count' => $matches_count,
                'matches_stats' => $player_matches_stats
            ];
        }
    }
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Статистика игрока - <?= htmlspecialchars($selected_participant['participant_nickname'] ?? 'Неизвестный игрок') ?></title>
<link rel="stylesheet" href="style.css">
<style>
.participants-container {
    background: linear-gradient(145deg, #1a1d24, #12141a);
    border: 2px solid #2d2f36;
    border-radius: 12px;
    padding: 25px;
    margin: 20px auto;
    max-width: 1200px;
    min-width: 750px;
}

.participants-container h2 {
    text-align: center;
    color: #00ffc3;
    text-shadow: 0 0 8px #00ffc3;
    margin-bottom: 25px;
    font-size: 1.5em;
    padding-bottom: 15px;
    border-bottom: 2px solid #2d2f36;
}

/* Статистика игрока - 4 В ОДНУ СТРОКУ */
.participants-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin-bottom: 25px;
    padding: 12px 15px;
    background: rgba(18, 20, 26, 0.8);
    border-radius: 8px;
    border: 1px solid #2d2f36;
}

.stat-box {
    text-align: center;
    padding: 5px 8px;
    min-width: 0;
}

.stat-number {
    color: #00ffc3;
    font-weight: bold;
    font-size: 1.6em;
    display: block;
    line-height: 1;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.stat-label {
    color: #888;
    font-size: 0.85em;
    margin-top: 3px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* НОВЫЙ ПОДХОД: РАЗДЕЛЕННАЯ ТАБЛИЦА */
.stats-table-wrapper {
    width: 100%;
    margin-top: 20px;
    border-radius: 8px;
    border: 1px solid #2d2f36;
    overflow: hidden;
    background: rgba(18, 20, 26, 0.5);
    display: flex;
}

/* ФИКСИРОВАННАЯ ЛЕВАЯ ЧАСТЬ (ПЕРВЫЙ СТОЛБЕЦ) */
.stats-table-fixed {
    flex-shrink: 0;
    background: rgba(18, 20, 26, 0.8);
    border-right: 2px solid #2d2f36;
}

/* ПРОКРУЧИВАЕМАЯ ПРАВАЯ ЧАСТЬ */
.stats-table-scrollable {
    flex: 1;
    overflow-x: auto;
    min-width: 0; /* Важно для flexbox */
}

/* Скрываем скроллбар по умолчанию */
.stats-table-scrollable::-webkit-scrollbar {
    height: 0;
}

.stats-table-scrollable:hover::-webkit-scrollbar {
    height: 8px;
}

.stats-table-scrollable::-webkit-scrollbar-track {
    background: #12141a;
    border-radius: 4px;
}

.stats-table-scrollable::-webkit-scrollbar-thumb {
    background: linear-gradient(90deg, #00ffc3, #0078ff);
    border-radius: 4px;
}

.stats-table-scrollable::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(90deg, #00d4aa, #0066cc);
}

/* СТИЛИ ДЛЯ ОБЕИХ ЧАСТЕЙ ТАБЛИЦЫ */
.stats-table {
    width: 100%;
    border-collapse: collapse;
    border-spacing: 0;
}

/* ОБЩИЕ СТИЛИ ДЛЯ ЯЧЕЕК */
.stats-table th,
.stats-table td {
    padding: 12px 15px;
    font-size: 14px;
    vertical-align: middle;
    white-space: nowrap;
    height: 48px; /* Фиксированная высота для выравнивания */
    box-sizing: border-box;
}

/* СТИЛИ ДЛЯ ФИКСИРОВАННОЙ ЧАСТИ (ПЕРВЫЙ СТОЛБЕЦ) */
.stats-table-fixed .stats-table {
    width: auto;
}

.stats-table-fixed th {
    background: rgba(0, 255, 195, 0.1);
    color: #00ffc3;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #00ffc3;
    text-align: left;
    min-width: 180px; /* Минимальная ширина для показателя */
}

.stats-table-fixed td {
    color: #ffffff;
    font-weight: bold;
    text-align: left;
    background: rgba(18, 20, 26, 0.8);
    border-bottom: 1px solid #2d2f36;
    min-width: 180px;
}

/* ЧЕРЕДОВАНИЕ ДЛЯ ФИКСИРОВАННОЙ ЧАСТИ */
.stats-table-fixed tbody tr:nth-child(even) td {
    background: rgba(18, 20, 26, 0.7);
}

.stats-table-fixed tbody tr:nth-child(odd) td {
    background: rgba(18, 20, 26, 0.9);
}

/* СТИЛИ ДЛЯ ПРОКРУЧИВАЕМОЙ ЧАСТИ (ОСТАЛЬНЫЕ СТОЛБЦЫ) */
.stats-table-scrollable .stats-table {
    /* width: auto; */
    min-width: max-content; /* Автоматическая ширина по содержимому */
}

.stats-table-scrollable th {
    background: rgba(0, 255, 195, 0.1);
    color: #00ffc3;
    font-weight: bold;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 2px solid #00ffc3;
    text-align: center;
    position: sticky;
    top: 0;
    z-index: 10;
}

.stats-table-scrollable td {
    color: #f0f0f0;
    text-align: center;
    border-bottom: 1px solid #2d2f36;
}

/* ЧЕРЕДОВАНИЕ ДЛЯ ПРОКРУЧИВАЕМОЙ ЧАСТИ */
.stats-table-scrollable tbody tr:nth-child(even) td {
    background: rgba(18, 20, 26, 0.7);
}

.stats-table-scrollable tbody tr:nth-child(odd) td {
    background: rgba(18, 20, 26, 0.9);
}

/* ПОДСВЕТКА ПРИ НАВЕДЕНИИ */
.stats-table tbody tr:hover td {
    background: rgba(0, 255, 195, 0.15) !important;
}

/* Стили для значений статистики */
.stat-value {
    font-family: 'Orbitron', sans-serif;
    font-weight: bold;
    color: #00ffc3;
    font-size: 1.1em;
    display: block;
    min-width: 80px; /* Минимальная ширина для значений */
}

/* Заголовок статистики игрока */
.player-info-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #2d2f36;
}

.player-main-info h3 {
    color: #00ffc3;
    font-size: 1.8em;
    margin: 0;
}

.player-tournament-info {
    color: #888;
    font-size: 1em;
}

.no-stats-message {
    text-align: center;
    color: #888;
    padding: 30px;
    background: rgba(255, 255, 255, 0.05);
    border-radius: 8px;
    border: 1px solid #2d2f36;
    margin: 20px 0;
    font-style: italic;
}

/* Контейнер для кнопки */
.button-container {
    text-align: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #2d2f36;
}

/* Кнопка "Вернуться" */
.show-teams-btn {
    display: inline-block;
    padding: 10px 20px;
    background: linear-gradient(90deg, #00ffc3, #0078ff);
    color: #000;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
    font-size: 14px;
    text-align: center;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    font-family: 'Orbitron', sans-serif;
    min-width: 160px;
}

.show-teams-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 0 15px #00ffc3;
    color: #fff;
}

/* Ссылка назад */
.back-link {
    display: inline-block;
    margin-bottom: 20px;
    color: #00ffc3;
    text-decoration: none;
    font-weight: bold;
    transition: all 0.3s ease;
}

.back-link:hover {
    text-shadow: 0 0 5px #00ffc3;
}

/* Индикатор скролла */
.scroll-indicator {
    text-align: center;
    color: #888;
    font-size: 12px;
    padding: 8px;
    display: none;
    background: rgba(18, 20, 26, 0.9);
    border-top: 1px solid #2d2f36;
    font-style: italic;
}

/* Адаптивность */
@media (max-width: 768px) {
    .participants-container {
        padding: 15px;
        margin: 10px;
        max-width: 95%;
    }
    
    .stats-table th,
    .stats-table td {
        padding: 10px 12px;
        font-size: 13px;
        height: 42px;
    }
    
    .stats-table-fixed th,
    .stats-table-fixed td {
        min-width: 150px;
    }
    
    .player-main-info h3 {
        font-size: 1.5em;
    }
    
    .show-teams-btn {
        min-width: 140px;
        padding: 8px 16px;
        font-size: 13px;
    }
    
    .participants-stats {
        grid-template-columns: repeat(4, 1fr);
        gap: 8px;
        padding: 10px 12px;
    }
    
    .stat-number {
        font-size: 1.4em;
    }
    
    .stat-label {
        font-size: 0.8em;
    }
}

@media (max-width: 600px) {
    .participants-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    
    .player-info-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .stats-table-fixed th,
    .stats-table-fixed td {
        min-width: 130px;
    }
    
    .stats-table th,
    .stats-table td {
        padding: 8px 10px;
        height: 38px;
    }
}

@media (max-width: 480px) {
    .participants-container h2 {
        font-size: 1.3em;
    }
    
    .player-main-info h3 {
        font-size: 1.3em;
    }
    
    .participants-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
    
    .stat-number {
        font-size: 1.3em;
    }
    
    .stat-label {
        font-size: 0.75em;
    }
    
    .stats-table-fixed th,
    .stats-table-fixed td {
        min-width: 110px;
    }
    
    .stats-table th,
    .stats-table td {
        padding: 6px 8px;
        font-size: 12px;
        height: 36px;
    }
}
</style>
</head>
<body>

<div class="container container-wide">
    <form method="POST" action="player_stats.php" style="display: inline; margin: 0;">
        <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">
        <button type="submit" class="back-link">Вернуться к выбору игрока</button>
    </form>

    <?php if ($message): ?>
        <div class="participants-container">
            <div class="no-stats-message">
                <?= $message ?>
                
            </div>
        </div>
    <?php elseif ($player_stats): ?>
        <div class="participants-container">
            <div class="player-info-header">
                <div class="player-main-info">
                    <h3><?= htmlspecialchars($selected_participant['participant_nickname']) ?></h3>
                    <div class="player-tournament-info">
                        Турнир: <strong><?= htmlspecialchars($selected_tournament['tournament_name']) ?></strong> 
                        (<?= date('d.m.Y', strtotime($selected_tournament['tournament_start'])) ?> - 
                        <?= date('d.m.Y', strtotime($selected_tournament['tournament_finish'])) ?>)
                    </div>
                </div>
                <div style="text-align: right;">
                    <div style="color: #00ffc3; font-size: 1.2em; font-weight: bold;">
                        Рейтинг: <?= $selected_participant['participant_rating'] ?>
                    </div>
                    <div style="color: #888; margin-top: 5px;">
                        Сыграно матчей: <?= $player_stats['matches_count'] ?>
                    </div>
                </div>
            </div>
            
            <div class="participants-stats">
                <div class="stat-box">
                    <span class="stat-number"><?= number_format($player_stats['impact_rating'], 2) ?></span>
                    <span class="stat-label">Impact Rating</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number"><?= number_format($player_stats['kd'], 2) ?></span>
                    <span class="stat-label">K/D Ratio</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number"><?= number_format($player_stats['avg'], 2) ?></span>
                    <span class="stat-label">ADR</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number"><?= number_format($player_stats['hs%'], 1) ?>%</span>
                    <span class="stat-label">HS%</span>
                </div>
            </div>
            
            <div class="stats-table-wrapper">
                <div class="stats-table-fixed">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>Показатель</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Impact Rating</td>
                            </tr>
                            <tr>
                                <td>K/D Ratio</td>
                            </tr>
                            <tr>
                                <td>Kills</td>
                            </tr>
                            <tr>
                                <td>Deaths</td>
                            </tr>
                            <tr>
                                <td>ADR</td>
                            </tr>
                            <tr>
                                <td>Utility Damage</td>
                            </tr>
                            <tr>
                                <td>Headshot %</td>
                            </tr>
                            <tr>
                                <td>Opening Kills</td>
                            </tr>
                            <tr>
                                <td>Opening Deaths</td>
                            </tr>
                            <tr>
                                <td>Clutch Rounds</td>
                            </tr>
                            <tr>
                                <td>Multikills</td>
                            </tr>
                            <tr>
                                <td>Enemies Flashed</td>
                            </tr>
                            <tr>
                                <td>Rounds Survived</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div class="stats-table-scrollable">
                    <table class="stats-table">
                        <thead>
                            <tr>
                                <th>На всем турнире</th>
                                <?php 
                                $matches_count = count($player_stats['matches_stats']);
                                for ($i = 0; $i < $matches_count; $i++): 
                                ?>
                                <th>Матч <?= $i + 1 ?></th>
                                <?php endfor; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['impact_rating'], 2) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= number_format($match_stat['impact_rating'], 2) ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['kd'], 2) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= number_format($match_stat['kd'], 2) ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['kills'], 1) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= $match_stat['kills'] ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['deaths'], 1) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= $match_stat['deaths'] ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['avg'], 2) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= number_format($match_stat['avg'], 2) ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['udmg'], 0) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= number_format($match_stat['udmg'], 0) ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['hs%'], 1) ?>%</span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= number_format($match_stat['hs%'], 1) ?>%</span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['opening_kills'], 1) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= $match_stat['opening_kills'] ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['opening_deaths'], 1) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= $match_stat['opening_deaths'] ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['clutch_rounds'], 1) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= $match_stat['clutch_rounds'] ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['multikills'], 1) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= $match_stat['multikills'] ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['enemies_flashed'], 1) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= $match_stat['enemies_flashed'] ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td><span class="stat-value"><?= number_format($player_stats['rounds_survived'], 1) ?></span></td>
                                <?php foreach ($player_stats['matches_stats'] as $match_stat): ?>
                                <td><span class="stat-value"><?= $match_stat['rounds_survived'] ?></span></td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            
            
        </div>
    <?php else: ?>
        <div class="participants-container">
            <div class="no-stats-message">
                <p>У выбранного игрока нет статистики по матчам в этом турнире.</p>
                <p>Возможно, игрок не сыграл ни одного матча или статистика еще не записана.</p>
                
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const scrollablePart = document.querySelector('.stats-table-scrollable');
    const scrollIndicator = document.getElementById('scrollIndicator');
    const scrollableTable = scrollablePart.querySelector('.stats-table');
    
    function checkScrollNeeded() {
        if (scrollablePart && scrollableTable) {
            const containerWidth = scrollablePart.clientWidth;
            const tableWidth = scrollableTable.scrollWidth;
            
            if (tableWidth > containerWidth + 10) {
                scrollIndicator.style.display = 'block';
                scrollablePart.style.setProperty('--scrollbar-height', '8px');
            } else {
                scrollIndicator.style.display = 'none';
                scrollablePart.style.setProperty('--scrollbar-height', '0');
            }
        }
    }
    
    checkScrollNeeded();
    window.addEventListener('resize', checkScrollNeeded);
    
    if (scrollablePart) {
        scrollablePart.style.setProperty('--scrollbar-height', '0');
    }
    
    function syncRowHeights() {
        const fixedRows = document.querySelectorAll('.stats-table-fixed tbody tr');
        const scrollableRows = document.querySelectorAll('.stats-table-scrollable tbody tr');
        
        if (fixedRows.length === scrollableRows.length) {
            for (let i = 0; i < fixedRows.length; i++) {
                const fixedHeight = fixedRows[i].offsetHeight;
                const scrollableHeight = scrollableRows[i].offsetHeight;
                const maxHeight = Math.max(fixedHeight, scrollableHeight);
                
                fixedRows[i].style.height = maxHeight + 'px';
                scrollableRows[i].style.height = maxHeight + 'px';
            }
        }
    }
    
    setTimeout(syncRowHeights, 100);
    
    window.addEventListener('resize', syncRowHeights);
    
    const fixedTable = document.querySelector('.stats-table-fixed .stats-table');
    const scrollableHeader = document.querySelector('.stats-table-scrollable thead');
    
    if (fixedTable && scrollableHeader) {
        scrollablePart.addEventListener('scroll', function() {
            scrollableHeader.style.transform = `translateY(-${this.scrollTop}px)`;
        });
    }
});
</script>

</body>
</html>
<?php 
$mysqli->close();
?>