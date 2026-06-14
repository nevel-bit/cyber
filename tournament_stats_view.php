<?php
include "includes/header.php";

$mysqli = new mysqli("localhost", "root", "", "cyber2");
if ($mysqli->connect_errno) {
    die("Ошибка подключения к БД: " . $mysqli->connect_error);
}

if (!isset($_GET['id'])) {
    echo "<div class='container'><p class='error'>Не указан турнир.</p></div>";
    exit;
}

$tournament_id = intval($_GET['id']);
$compare_mode = isset($_GET['id2']);
$tournament2_id = $compare_mode ? intval($_GET['id2']) : null;

$tournaments = [];
$tournament_names = [];

$stmt = $mysqli->prepare("SELECT tournament_id, tournament_name, tournament_start, tournament_finish FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$tournament1 = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tournament1) {
    echo "<div class='container'><p class='error'>Турнир не найден.</p></div>";
    exit;
}

$tournaments[] = $tournament1;
$tournament_names[] = htmlspecialchars($tournament1['tournament_name']);

if ($compare_mode) {
    $stmt = $mysqli->prepare("SELECT tournament_id, tournament_name, tournament_start, tournament_finish FROM tournaments WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament2_id);
    $stmt->execute();
    $tournament2 = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$tournament2) {
        echo "<div class='container'><p class='error'>Второй турнир не найден.</p></div>";
        exit;
    }
    
    $tournaments[] = $tournament2;
    $tournament_names[] = htmlspecialchars($tournament2['tournament_name']);
}


function getTournamentStats($mysqli, $tournament_id) {
    $stats = [];
    
    $stmt = $mysqli->prepare("SELECT COUNT(*) as total_participants FROM participants WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total_participants'] = $result->fetch_assoc()['total_participants'];
    $stmt->close();
    
    $stmt = $mysqli->prepare("
        SELECT COUNT(DISTINCT p.participant_id) as participants_in_teams
        FROM participants p 
        JOIN teams t ON (
            p.participant_id = t.player1_id 
            OR p.participant_id = t.player2_id
            OR p.participant_id = t.player3_id
            OR p.participant_id = t.player4_id
            OR p.participant_id = t.player5_id
        )
        WHERE p.tournament_id = ? AND t.tournament_id = ?
    ");
    $stmt->bind_param("ii", $tournament_id, $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['participants_in_teams'] = $result->fetch_assoc()['participants_in_teams'];
    $stmt->close();
    
    $stats['participants_without_teams'] = $stats['total_participants'] - $stats['participants_in_teams'];
    
    $stmt = $mysqli->prepare("SELECT COUNT(*) as total_teams FROM teams WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total_teams'] = $result->fetch_assoc()['total_teams'];
    $stmt->close();
    
    $stmt = $mysqli->prepare("SELECT COUNT(*) as total_matches FROM matches WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['total_matches'] = $result->fetch_assoc()['total_matches'];
    $stmt->close();
    
    $stmt = $mysqli->prepare("SELECT COUNT(*) as auto_matches FROM matches WHERE tournament_id = ? AND lose_team_id = 0");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['auto_matches'] = $result->fetch_assoc()['auto_matches'];
    $stmt->close();
    
    $stats['real_matches'] = $stats['total_matches'] - $stats['auto_matches'];
    
    $stmt = $mysqli->prepare("SELECT 
        ROUND(AVG(participant_rating), 1) as avg_rating,
        MAX(participant_rating) as max_rating,
        MIN(participant_rating) as min_rating
        FROM participants WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $rating_stats = $result->fetch_assoc();
    $stats['avg_rating'] = $rating_stats['avg_rating'] ?? 0;
    $stats['max_rating'] = $rating_stats['max_rating'] ?? 0;
    $stats['min_rating'] = $rating_stats['min_rating'] ?? 0;
    $stmt->close();
    
    $stmt = $mysqli->prepare("
        SELECT COUNT(*) as full_teams 
        FROM teams 
        WHERE tournament_id = ? 
        AND player1_id != 0 
        AND player2_id != 0 
        AND player3_id != 0 
        AND player4_id != 0 
        AND player5_id != 0
    ");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['full_teams'] = $result->fetch_assoc()['full_teams'] ?? 0;
    $stmt->close();
    
    $stats['incomplete_teams'] = $stats['total_teams'] - $stats['full_teams'];
    
    $stats['participants_in_teams_percent'] = $stats['total_participants'] > 0 
        ? round(($stats['participants_in_teams'] / $stats['total_participants']) * 100, 1) 
        : 0;
    
    $stats['avg_players_per_team'] = $stats['total_teams'] > 0 
        ? round($stats['participants_in_teams'] / $stats['total_teams'], 1) 
        : 0;
    
    $stats['full_teams_percent'] = $stats['total_teams'] > 0 
        ? round(($stats['full_teams'] / $stats['total_teams']) * 100, 1) 
        : 0;
    
    $max_possible_players = $stats['total_teams'] * 5;
    $stats['team_fill_percent'] = $max_possible_players > 0 
        ? round(($stats['participants_in_teams'] / $max_possible_players) * 100, 1) 
        : 0;
    
    $stats['auto_matches_percent'] = $stats['total_matches'] > 0 
        ? round(($stats['auto_matches'] / $stats['total_matches']) * 100, 1) 
        : 0;
    
    $stats['real_matches_percent'] = $stats['total_matches'] > 0 
        ? round(($stats['real_matches'] / $stats['total_matches']) * 100, 1) 
        : 0;
    
    return $stats;
}

$all_stats = [];
foreach ($tournaments as $tournament) {
    $all_stats[] = getTournamentStats($mysqli, $tournament['tournament_id']);
}


function getDurationStats($all_tournaments_json, $target_tournament_id) {
    $duration_stats = [];
    
    if (!$all_tournaments_json) {
        return $duration_stats;
    }
    
    $total_duration = 0;
    $match_count = 0;
    $min_duration = null;
    $max_duration = 0;
    
    foreach ($all_tournaments_json as $tournament) {
        if ($tournament['tournament_id'] == $target_tournament_id) {
            if (isset($tournament['matches'])) {
                foreach ($tournament['matches'] as $match) {
                    $is_bye = isset($match['is_bye']) && $match['is_bye'];
                    if ($is_bye) {
                        continue;
                    }
                    
                    if (isset($match['duration_minutes']) && $match['duration_minutes'] > 0) {
                        $duration = $match['duration_minutes'];
                        $total_duration += $duration;
                        $match_count++;
                        
                        if ($min_duration === null || $duration < $min_duration) {
                            $min_duration = $duration;
                        }
                        
                        if ($duration > $max_duration) {
                            $max_duration = $duration;
                        }
                    }
                }
            }
            break;
        }
    }
    
    if ($match_count > 0) {
        $duration_stats['total_duration'] = $total_duration;
        $duration_stats['avg_duration'] = round($total_duration / $match_count, 1);
        $duration_stats['match_count'] = $match_count;
        $duration_stats['min_duration'] = $min_duration;
        $duration_stats['max_duration'] = $max_duration;
    }
    
    return $duration_stats;
}

$json_file = 'stats/stats.json';
$all_tournaments_json = null;

if (file_exists($json_file)) {
    $json_content = file_get_contents($json_file);
    $all_tournaments_json = json_decode($json_content, true);
}

$duration_stats_tournament1 = [];
$duration_stats_tournament2 = [];

if ($all_tournaments_json) {
    $duration_stats_tournament1 = getDurationStats($all_tournaments_json, $tournament_id);
    if ($compare_mode) {
        $duration_stats_tournament2 = getDurationStats($all_tournaments_json, $tournament2_id);
    }
}

$duration_stats = $duration_stats_tournament1;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Статистика турнира<?= $compare_mode ? ' - Сравнение' : '' ?></title>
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

/* Статистика турнира - 4 В ОДНУ СТРОКУ */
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
    min-width: 200px; /* Широкая колонка для показателей */
}

.stats-table-fixed td {
    color: #ffffff;
    font-weight: bold;
    text-align: left;
    background: rgba(18, 20, 26, 0.8);
    border-bottom: 1px solid #2d2f36;
    min-width: 200px;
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
    min-width: 200px; /* Широкая колонка для значений */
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
    font-size: 1.2em;
    display: block;
}

.stat-subvalue {
    color: #888;
    font-size: 0.9em;
    margin-top: 3px;
    font-style: italic;
}

/* Заголовок статистики турнира */
.tournament-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #2d2f36;
}

.tournament-main-info h3 {
    color: #00ffc3;
    font-size: 1.8em;
    margin: 0;
}

.tournament-dates-info {
    color: #888;
    font-size: 1em;
}

/* Контейнер для дополнительной статистики */
.additional-stats {
    margin-top: 30px;
    padding-top: 20px;
    border-top: 2px solid #2d2f36;
}

.additional-stats h3 {
    color: #00ffc3;
    text-align: center;
    margin-bottom: 20px;
    font-size: 1.3em;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: rgba(20, 20, 30, 0.9);
    border-radius: 8px;
    padding: 20px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    transition: all 0.3s ease;
}

.stat-card:hover {
    border-color: rgba(0, 255, 195, 0.3);
    transform: translateY(-3px);
}

.stat-card .stat-value {
    font-size: 2.2em;
    font-weight: bold;
    color: #00ffc3;
    display: block;
    margin-bottom: 5px;
}

.stat-card .stat-label {
    color: #aaa;
    font-size: 0.9em;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.stat-card .stat-subtext {
    color: #888;
    font-size: 0.8em;
    margin-top: 8px;
}

/* Цвета для карточек статистики */
.stat-card.participants {
    border-left: 4px solid #00ffc3;
}

.stat-card.teams {
    border-left: 4px solid #8a2be2;
}

.stat-card.matches {
    border-left: 4px solid #ffc100;
}

.stat-card.rating {
    border-left: 4px solid #ff6464;
}

.stat-card.time {
    border-left: 4px solid #8a2be2;
}

.no-data {
    text-align: center;
    padding: 40px;
    color: #aaa;
    font-style: italic;
}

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

/* Стили для сравнения двух турниров */
.comparison-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #2d2f36;
}

.comparison-header .tournament-info {
    flex: 1;
    text-align: center;
    padding: 0 10px;
}

.comparison-header .tournament-info h3 {
    color: #00ffc3;
    font-size: 1.6em;
    margin: 0 0 5px 0;
}

.comparison-header .tournament-dates {
    color: #888;
    font-size: 0.9em;
}

.comparison-header .vs {
    color: #ffc100;
    font-size: 1.2em;
    font-weight: bold;
    padding: 0 20px;
}

/* Подсветка лучших значений при сравнении */
.better-value {
    color: #00ff88 !important;
    font-weight: bold;
}

.worse-value {
    color: #ff6464 !important;
}

.equal-value {
    color: #00ffc3 !important;
}

/* Стиль для второго раздела дополнительной статистики */
.additional-stats-second {
    margin-top: 40px;
    padding-top: 20px;
    border-top: 2px dashed #2d2f36;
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
    
    .tournament-main-info h3 {
        font-size: 1.5em;
    }
    
    .comparison-header .tournament-info h3 {
        font-size: 1.4em;
    }
    
    .comparison-header .vs {
        font-size: 1em;
        padding: 0 10px;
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
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .participants-stats {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    
    .tournament-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 10px;
    }
    
    .comparison-header {
        flex-direction: column;
        gap: 15px;
    }
    
    .comparison-header .vs {
        margin: 10px 0;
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
    
    .tournament-main-info h3 {
        font-size: 1.3em;
    }
    
    .comparison-header .tournament-info h3 {
        font-size: 1.2em;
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
    <a href="tournament_stats.php" class="back-link">Вернуться к выбору турнира</a>
    
    <div class="participants-container">
        <?php if ($compare_mode): ?>
        <div class="comparison-header">
            <div class="tournament-info">
                <h3><?= htmlspecialchars($tournaments[0]['tournament_name']) ?></h3>
                <div class="tournament-dates">
                    <?= date('d.m.Y', strtotime($tournaments[0]['tournament_start'])) ?> - 
                    <?= date('d.m.Y', strtotime($tournaments[0]['tournament_finish'])) ?>
                </div>
            </div>
            <div class="vs">VS</div>
            <div class="tournament-info">
                <h3><?= htmlspecialchars($tournaments[1]['tournament_name']) ?></h3>
                <div class="tournament-dates">
                    <?= date('d.m.Y', strtotime($tournaments[1]['tournament_start'])) ?> - 
                    <?= date('d.m.Y', strtotime($tournaments[1]['tournament_finish'])) ?>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="tournament-header">
            <div class="tournament-main-info">
                <h3><?= htmlspecialchars($tournaments[0]['tournament_name']) ?></h3>
                <div class="tournament-dates-info">
                    <?= date('d.m.Y', strtotime($tournaments[0]['tournament_start'])) ?> - 
                    <?= date('d.m.Y', strtotime($tournaments[0]['tournament_finish'])) ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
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
                            <td>Количество участников</td>
                        </tr>
                        <tr>
                            <td>Количество команд</td>
                        </tr>
                        <tr>
                            <td>Сыгранных матчей</td>
                        </tr>
                        <tr>
                            <td>Средняя продолжительность матча</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <div class="stats-table-scrollable">
                <table class="stats-table">
                    <thead>
                        <tr>
                            <?php foreach ($tournament_names as $name): ?>
                            <th><?= $name ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <?php foreach ($all_stats as $index => $stats): ?>
                            <td>
                                <span class="stat-value 
                                    <?php if ($compare_mode): ?>
                                        <?php 
                                        $values = array_column($all_stats, 'total_participants');
                                        $max_val = max($values);
                                        $min_val = min($values);
                                        if ($stats['total_participants'] == $max_val && count(array_unique($values)) > 1) echo 'better-value';
                                        elseif ($stats['total_participants'] == $min_val && count(array_unique($values)) > 1) echo 'worse-value';
                                        else echo 'equal-value';
                                        ?>
                                    <?php endif; ?>
                                ">
                                    <?= $stats['total_participants'] ?>
                                </span>
                                <span class="stat-subvalue">
                                    <!-- <?= $stats['participants_in_teams'] ?> в командах -->
                                    <?php if ($stats['participants_without_teams'] > 0): ?>
                                    <!-- (<?= $stats['participants_without_teams'] ?> без команды) -->
                                    <?php endif; ?>
                                </span>
                            </td>
                            <?php endforeach; ?>
                        </tr>
                        
                        <tr>
                            <?php foreach ($all_stats as $index => $stats): ?>
                            <td>
                                <span class="stat-value 
                                    <?php if ($compare_mode): ?>
                                        <?php 
                                        $values = array_column($all_stats, 'total_teams');
                                        $max_val = max($values);
                                        $min_val = min($values);
                                        if ($stats['total_teams'] == $max_val && count(array_unique($values)) > 1) echo 'better-value';
                                        elseif ($stats['total_teams'] == $min_val && count(array_unique($values)) > 1) echo 'worse-value';
                                        else echo 'equal-value';
                                        ?>
                                    <?php endif; ?>
                                ">
                                    <?= $stats['total_teams'] ?>
                                </span>
                                <!-- <span class="stat-subvalue">
                                    <?= $stats['full_teams'] ?> полных, <?= $stats['incomplete_teams'] ?> неполных
                                </span> -->
                            </td>
                            <?php endforeach; ?>
                        </tr>
                        
                        <tr>
                            <?php foreach ($all_stats as $index => $stats): ?>
                            <td>
                                <span class="stat-value 
                                    <?php if ($compare_mode): ?>
                                        <?php 
                                        $values = array_column($all_stats, 'real_matches');
                                        $max_val = max($values);
                                        $min_val = min($values);
                                        if ($stats['real_matches'] == $max_val && count(array_unique($values)) > 1) echo 'better-value';
                                        elseif ($stats['real_matches'] == $min_val && count(array_unique($values)) > 1) echo 'worse-value';
                                        else echo 'equal-value';
                                        ?>
                                    <?php endif; ?>
                                ">
                                    <?= $stats['real_matches'] ?>
                                </span>
                                <!-- <span class="stat-subvalue">
                                    Всего: <?= $stats['total_matches'] ?>, Автопроход: <?= $stats['auto_matches'] ?>
                                </span> -->
                            </td>
                            <?php endforeach; ?>
                        </tr>
                        
                        <tr>
                            <?php foreach ($all_stats as $index => $stats): ?>
                            <td>
                                <?php 
                                $current_duration_stats = ($index == 0) ? $duration_stats_tournament1 : $duration_stats_tournament2;
                                ?>
                                
                                <?php if (!empty($current_duration_stats) && isset($current_duration_stats['avg_duration']) && $current_duration_stats['avg_duration'] > 0): ?>
                                <span class="stat-value"><?= $current_duration_stats['avg_duration'] ?></span>
                                <!-- <span class="stat-subvalue">
                                    Измерено: <?= $current_duration_stats['match_count'] ?> матчей
                                </span> -->
                                <?php else: ?>
                                <span class="stat-value">Нет данных</span>
                                <span class="stat-subvalue">
                                    Нет информации о времени матчей
                                </span>
                                <?php endif; ?>
                            </td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="additional-stats">
            <h3><?= $compare_mode ? 'Расширенная статистика: ' . htmlspecialchars($tournaments[0]['tournament_name']) : 'Расширенная статистика' ?></h3>
            
            <div class="stats-grid">
                <div class="stat-card participants">
                    <span class="stat-value"><?= $all_stats[0]['participants_in_teams_percent'] ?>%</span>
                    <span class="stat-label">Участников в командах</span>
                    <div class="stat-subtext">
                        <?= $all_stats[0]['participants_in_teams'] ?> из <?= $all_stats[0]['total_participants'] ?>
                    </div>
                </div>
                
                <div class="stat-card rating">
                    <span class="stat-value"><?= $all_stats[0]['avg_rating'] ?></span>
                    <span class="stat-label">Средний рейтинг</span>
                    <div class="stat-subtext">
                        Макс: <?= $all_stats[0]['max_rating'] ?>, Мин: <?= $all_stats[0]['min_rating'] ?>
                    </div>
                </div>
                
                <div class="stat-card matches">
                    <span class="stat-value"><?= $all_stats[0]['real_matches_percent'] ?>%</span>
                    <span class="stat-label">Сыгранных матчей</span>
                    <div class="stat-subtext">
                        <?= $all_stats[0]['real_matches'] ?> из <?= $all_stats[0]['total_matches'] ?>
                    </div>
                </div>
                
                <div class="stat-card time">
                    <?php if (!empty($duration_stats_tournament1) && isset($duration_stats_tournament1['avg_duration']) && $duration_stats_tournament1['avg_duration'] > 0): ?>
                    <span class="stat-value"><?= $duration_stats_tournament1['avg_duration'] ?> мин.</span>
                    <span class="stat-label">Ср. время матча</span>
                    <div class="stat-subtext">
                        Всего: <?= $duration_stats_tournament1['total_duration'] ?> мин.<br>
                        Минимум: <?= $duration_stats_tournament1['min_duration'] ?> мин.<br>
                        Максимум: <?= $duration_stats_tournament1['max_duration'] ?> мин.
                    </div>
                    <?php else: ?>
                    <span class="stat-value">Нет данных</span>
                    <span class="stat-label">Время матчей</span>
                    <div class="stat-subtext">
                        Данные о времени матчей отсутствуют
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($all_stats[0]['total_participants'] == 0): ?>
                <div class="no-data">
                    <p>На этом турнире пока нет участников.</p>
                    <p>Статистика будет доступна после регистрации участников.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <?php if ($compare_mode && count($all_stats) > 1): ?>
        <div class="additional-stats additional-stats-second">
            <h3>Расширенная статистика: <?= htmlspecialchars($tournaments[1]['tournament_name']) ?></h3>
            
            <div class="stats-grid">
                <div class="stat-card participants">
                    <span class="stat-value"><?= $all_stats[1]['participants_in_teams_percent'] ?>%</span>
                    <span class="stat-label">Участников в командах</span>
                    <div class="stat-subtext">
                        <?= $all_stats[1]['participants_in_teams'] ?> из <?= $all_stats[1]['total_participants'] ?>
                    </div>
                </div>
                
                <div class="stat-card rating">
                    <span class="stat-value"><?= $all_stats[1]['avg_rating'] ?></span>
                    <span class="stat-label">Средний рейтинг</span>
                    <div class="stat-subtext">
                        Макс: <?= $all_stats[1]['max_rating'] ?>, Мин: <?= $all_stats[1]['min_rating'] ?>
                    </div>
                </div>
                
                <div class="stat-card matches">
                    <span class="stat-value"><?= $all_stats[1]['real_matches_percent'] ?>%</span>
                    <span class="stat-label">Сыгранных матчей</span>
                    <div class="stat-subtext">
                        <?= $all_stats[1]['real_matches'] ?> из <?= $all_stats[1]['total_matches'] ?>
                    </div>
                </div>
                
                <div class="stat-card time">
                    <?php if (!empty($duration_stats_tournament2) && isset($duration_stats_tournament2['avg_duration']) && $duration_stats_tournament2['avg_duration'] > 0): ?>
                    <span class="stat-value"><?= $duration_stats_tournament2['avg_duration'] ?> мин.</span>
                    <span class="stat-label">Ср. время матча</span>
                    <div class="stat-subtext">
                        Всего: <?= $duration_stats_tournament2['total_duration'] ?> мин.<br>
                        Минимум: <?= $duration_stats_tournament2['min_duration'] ?> мин.<br>
                        Максимум: <?= $duration_stats_tournament2['max_duration'] ?> мин.
                    </div>
                    <?php else: ?>
                    <span class="stat-value">Нет данных</span>
                    <span class="stat-label">Время матчей</span>
                    <div class="stat-subtext">
                        Данные о времени матчей отсутствуют
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if ($all_stats[1]['total_participants'] == 0): ?>
                <div class="no-data">
                    <p>На этом турнире пока нет участников.</p>
                    <p>Статистика будет доступна после регистрации участников.</p>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const scrollablePart = document.querySelector('.stats-table-scrollable');
    const scrollableTable = scrollablePart?.querySelector('.stats-table');
    
    if (scrollablePart && scrollableTable) {
        function checkScrollNeeded() {
            const containerWidth = scrollablePart.clientWidth;
            const tableWidth = scrollableTable.scrollWidth;
            
            if (tableWidth > containerWidth + 10) {
                scrollablePart.style.setProperty('--scrollbar-height', '8px');
            } else {
                scrollablePart.style.setProperty('--scrollbar-height', '0');
            }
        }
        
        checkScrollNeeded();
        window.addEventListener('resize', checkScrollNeeded);
        
        scrollablePart.style.setProperty('--scrollbar-height', '0');
        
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
    }
});
</script>

</body>
</html>
<?php 
$mysqli->close();
?>