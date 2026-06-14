<?php
include "includes/header.php";
require_once "includes/bracket_algorithms.php";
require_once "includes/bracket_display.php";

$mysqli = new mysqli("localhost", "root", "", "cyber2");
if ($mysqli->connect_errno) {
    die("Ошибка подключения к БД: " . $mysqli->connect_error);
}

$tournament_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($tournament_id === 0) {
    header("Location: bracket.php");
    exit();
}

$stmt = $mysqli->prepare("SELECT * FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: bracket.php");
    exit();
}

$tournament = $result->fetch_assoc();
$stmt->close();

$teams_query = "SELECT * FROM teams WHERE tournament_id = ?";
$teams_stmt = $mysqli->prepare($teams_query);
$teams_stmt->bind_param("i", $tournament_id);
$teams_stmt->execute();
$teams_result = $teams_stmt->get_result();

$teams = [];
$team_strength = [];
$teams_by_id = [];


while ($team = $teams_result->fetch_assoc()) {
    $teams[] = $team;
    $teams_by_id[$team['team_id']] = $team;
    $strength = $team['player1_rating'] + $team['player2_rating'] + 
                $team['player3_rating'] + $team['player4_rating'] + 
                $team['player5_rating'];
    $team_strength[$team['team_id']] = $strength;
}

usort($teams, function($a, $b) use ($team_strength) {
    return $team_strength[$b['team_id']] <=> $team_strength[$a['team_id']];
});

$matches_query = "SELECT * FROM matches WHERE tournament_id = ? ORDER BY match_id";
$matches_stmt = $mysqli->prepare($matches_query);
$matches_stmt->bind_param("i", $tournament_id);
$matches_stmt->execute();
$matches_result = $matches_stmt->get_result();

$existing_matches = [];
while ($match = $matches_result->fetch_assoc()) {
    $existing_matches[] = $match;
}

function getMatchWinner($team1_id, $team2_id, $existing_matches) {
    foreach ($existing_matches as $match) {
        if (($match['win_team_id'] == $team1_id && $match['lose_team_id'] == $team2_id) ||
            ($match['win_team_id'] == $team2_id && $match['lose_team_id'] == $team1_id)) {
            return $match['win_team_id'];
        }
    }
    return null;
}

function getNextRoundTeams($currentRoundMatches, $teams_by_id, $existing_matches, $round) {
    $nextRoundTeams = [];
    $pairs = array_chunk($currentRoundMatches, 2);
    
    foreach ($pairs as $index => $pair) {
        $team1 = null;
        $team2 = null;
        
        if (isset($pair[0])) {
            $match1 = $pair[0];
            if (isset($match1['team1']) && isset($match1['team2'])) {
                $winner1 = getMatchWinner($match1['team1']['team_id'], $match1['team2']['team_id'], $existing_matches);
                if ($winner1 && isset($teams_by_id[$winner1])) {
                    $team1 = $teams_by_id[$winner1];
                }
            } elseif (isset($match1['team1']) && !isset($match1['team2']) && isset($match1['is_bye']) && $match1['is_bye']) {
                $team1 = $match1['team1'];
            }
        }
        
        if (isset($pair[1])) {
            $match2 = $pair[1];
            if (isset($match2['team1']) && isset($match2['team2'])) {
                $winner2 = getMatchWinner($match2['team1']['team_id'], $match2['team2']['team_id'], $existing_matches);
                if ($winner2 && isset($teams_by_id[$winner2])) {
                    $team2 = $teams_by_id[$winner2];
                }
            } elseif (isset($match2['team1']) && !isset($match2['team2']) && isset($match2['is_bye']) && $match2['is_bye']) {
                $team2 = $match2['team1'];
            }
        }
        
        $nextRoundTeams[] = [
            'team1' => $team1,
            'team2' => $team2,
            'round' => $round + 1,
            'match_number' => $index + 1
        ];
    }
    
    return $nextRoundTeams;
}

function generateFullBracket($teams, $teams_by_id, $existing_matches) {
    $bracket = [];
    $totalTeams = count($teams);
    
    if ($totalTeams === 0) {
        return $bracket;
    }
    
    $totalRounds = ceil(log($totalTeams, 2));
    
    $firstRound = [];
    $matchNumber = 1;
    
    for ($i = 0; $i < floor($totalTeams / 2); $i++) {
        $strongTeam = isset($teams[$i]) ? $teams[$i] : null;
        $weakTeam = isset($teams[$totalTeams - 1 - $i]) ? $teams[$totalTeams - 1 - $i] : null;
        
        if ($strongTeam && $weakTeam) {
            $firstRound[] = [
                'team1' => $strongTeam,
                'team2' => $weakTeam,
                'round' => 1,
                'match_number' => $matchNumber++
            ];
        }
    }
    
    $byeTeam = null;
    if ($totalTeams % 2 == 1) {
        $byeTeam = isset($teams[floor($totalTeams / 2)]) ? $teams[floor($totalTeams / 2)] : null;
        if ($byeTeam) {
            $firstRound[] = [
                'team1' => $byeTeam,
                'team2' => null,
                'round' => 1,
                'match_number' => $matchNumber++,
                'is_bye' => true
            ];
        }
    }
    
    $bracket['rounds'][1] = $firstRound;
    
    $currentRoundMatches = $firstRound;
    
    for ($round = 2; $round <= $totalRounds; $round++) {
        $nextRoundMatches = getNextRoundTeams($currentRoundMatches, $teams_by_id, $existing_matches, $round - 1);
        $bracket['rounds'][$round] = $nextRoundMatches;
        $currentRoundMatches = $nextRoundMatches;
    }
    
    $bracket['bye_team'] = $byeTeam;
    $bracket['total_teams'] = $totalTeams;
    $bracket['total_rounds'] = $totalRounds;
    
    return $bracket;
}

$bracket_type = $tournament['bracket_type'] ?? 'single_elimination';
$seeding_algorithm = $tournament['seeding_algorithm'] ?? 'strong_vs_weak';

switch ($bracket_type) {
    case 'double_elimination':
        $bracket = BracketTypes::doubleElimination($teams, $team_strength, $seeding_algorithm, $teams_by_id, $existing_matches);
        break;
    case 'swiss_system':
        $bracket = BracketTypes::swissSystem($teams, $team_strength, $seeding_algorithm, $teams_by_id, $existing_matches);
        break;
    case 'single_elimination':
    default:
        $bracket = BracketTypes::singleElimination($teams, $team_strength, $seeding_algorithm, $teams_by_id, $existing_matches);
        break;
}

$is_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Сетка турнира - <?= htmlspecialchars($tournament['tournament_name']) ?></title>
<link rel="stylesheet" href="style.css">
<style>    
    .bracket-container-wide {
        background: linear-gradient(145deg, #1a1d24, #12141a);
        border: 2px solid #2d2f36;
        border-radius: 12px;
        padding: 25px;
        margin: 20px auto;
        max-width: 1400px;
    }
    
    /* Ссылка назад в стиле других страниц */
    .back-link {
        display: inline-flex;
        align-items: center;
        margin-bottom: 20px;
        color: #00ffc3;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.3s ease;
        padding: 8px 15px;
        background: rgba(0, 255, 195, 0.1);
        border: 1px solid rgba(0, 255, 195, 0.3);
        border-radius: 6px;
    }
    
    .back-link:hover {
        color: #fff;
        background: rgba(0, 255, 195, 0.2);
        border-color: #00ffc3;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 255, 195, 0.2);
    }
    
    .back-link::before {
        content: "←";
        margin-right: 8px;
        font-weight: bold;
    }
    
    /* Кнопка обновления */
    .refresh-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 15px;
        background: rgba(0, 255, 195, 0.1);
        border: 1px solid rgba(0, 255, 195, 0.3);
        border-radius: 6px;
        color: #00ffc3;
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        font-family: 'Orbitron', sans-serif;
    }
    
    .refresh-btn:hover {
        color: #fff;
        background: rgba(0, 255, 195, 0.2);
        border-color: #00ffc3;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 255, 195, 0.2);
    }
    
    .refresh-btn:active {
        transform: translateY(0);
    }
    
    /* Шапка турнира */
    .tournament-info-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding: 20px;
        background: rgba(18, 20, 26, 0.8);
        border-radius: 10px;
        border: 1px solid #2d2f36;
    }
    
    .tournament-title-section h1 {
        color: #00ffc3;
        margin-bottom: 5px;
        font-size: 1.8em;
        text-align: left;
    }
    
    .tournament-dates {
        color: #888;
        font-size: 0.9em;
    }
    
    /* Компактная статистика */
    .tournament-stats-compact {
        display: flex;
        gap: 30px;
        text-align: center;
    }
    
    .stat-compact {
        text-align: center;
    }
    
    .stat-value-compact {
        color: #00ffc3;
        font-size: 1.5em;
        font-weight: bold;
        display: block;
        transition: all 0.3s ease;
    }
    
    .stat-compact:hover .stat-value-compact {
        transform: scale(1.15);
        text-shadow: 0 0 15px #00ffc3;
    }
    
    .stat-label-compact {
        color: #888;
        font-size: 0.8em;
    }
    
    /* ====== КРАСИВЫЙ СКРОЛЛ КАК НА ДРУГИХ СТРАНИЦАХ ====== */
    
    .bracket-scroll-wrapper {
        max-height: 650px;
        overflow-y: auto;
        overflow-x: auto;
        margin-bottom: 30px;
        border: 1px solid #2d2f36;
        border-radius: 8px;
        background: rgba(18, 20, 26, 0.5);
        padding: 5px;
    }
    
    .bracket-scroll-wrapper::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }
    
    .bracket-scroll-wrapper::-webkit-scrollbar-track {
        background: #12141a;
        border-radius: 4px;
    }
    
    .bracket-scroll-wrapper::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, #00ffc3, #0078ff);
        border-radius: 4px;
    }
    
    .bracket-scroll-wrapper::-webkit-scrollbar-thumb:hover {
        background: linear-gradient(180deg, #00d4aa, #0066cc);
    }
    
    /* ====== СЕТКА ТУРНИРА ====== */
    
    .bracket-wrapper {
        position: relative;
        min-height: 500px;
    }
    
    .tournament-bracket {
        display: flex;
        gap: 80px;
        min-width: fit-content;
        padding: 30px 50px;
    }
    
    /* Раунд турнира */
    .bracket-round {
        flex: 0 0 auto;
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
    }
    
    .bracket-round.final-round {
        /* Убрано min-width */
    }
    
    /* Заголовок раунда */
    .round-header {
        text-align: center;
        color: #00ffc3;
        font-weight: bold;
        font-size: 1.2em;
        margin-bottom: 25px;
        padding: 10px;
        background: rgba(0, 255, 195, 0.1);
        border-radius: 8px;
        border: 1px solid rgba(0, 255, 195, 0.3);
        transition: all 0.3s ease;
        width: 100%;
        box-sizing: border-box;
    }
    
    .round-header:hover {
        background: rgba(0, 255, 195, 0.2);
        border-color: #00ffc3;
        box-shadow: 0 0 15px rgba(0, 255, 195, 0.3);
    }
    
    /* Карточка матча */
    .bracket-match {
        background: linear-gradient(145deg, rgba(26, 29, 36, 0.9), rgba(18, 20, 26, 0.9));
        border: 2px solid #2d2f36;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 20px;
        position: relative;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        width: fit-content;
        max-width: 100%;
    }
    
    .bracket-match:hover {
        border-color: #00ffc3;
        box-shadow: 0 0 20px rgba(0, 255, 195, 0.3), 0 5px 15px rgba(0, 0, 0, 0.3);
        transform: translateY(-3px) scale(1.02);
    }
    
    .bracket-match.final-match {
        border-color: #ffc107;
        background: rgba(255, 193, 7, 0.05);
    }
    
    .bracket-match.final-match:hover {
        box-shadow: 0 0 25px rgba(255, 193, 7, 0.4), 0 5px 20px rgba(0, 0, 0, 0.3);
    }
    
    /* Контейнер матча */
    .match-container {
        position: relative;
    }
    
    .match-container.winner {
        background: rgba(0, 255, 195, 0.05);
        border-radius: 8px;
        padding: 10px;
        animation: winnerPulse 2s ease-in-out infinite;
    }
    
    @keyframes winnerPulse {
        0%, 100% { box-shadow: 0 0 5px rgba(0, 255, 195, 0.2); }
        50% { box-shadow: 0 0 15px rgba(0, 255, 195, 0.4); }
    }
    
    /* Карточка команды в стиле других страниц */
    .bracket-team {
        display: flex;
        align-items: center;
        padding: 12px;
        margin-bottom: 8px;
        background: rgba(18, 20, 26, 0.8);
        border-radius: 8px;
        border: 1px solid #2d2f36;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }
    
    .bracket-team::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(0, 255, 195, 0.1), transparent);
        transition: left 0.5s ease;
    }
    
    .bracket-team:hover::before {
        left: 100%;
    }
    
    .bracket-team:hover {
        background: rgba(0, 255, 195, 0.05);
        border-color: rgba(0, 255, 195, 0.5);
        transform: translateX(5px);
    }
    
    .bracket-team.winner {
        background: rgba(0, 255, 195, 0.15);
        border-color: #00ffc3;
        box-shadow: 0 0 15px rgba(0, 255, 195, 0.3);
        animation: winnerGlow 1.5s ease-in-out;
    }
    
    @keyframes winnerGlow {
        0% { box-shadow: 0 0 0 rgba(0, 255, 195, 0); }
        50% { box-shadow: 0 0 25px rgba(0, 255, 195, 0.6); }
        100% { box-shadow: 0 0 15px rgba(0, 255, 195, 0.3); }
    }
    
    .bracket-team.loser {
        background: rgba(255, 107, 107, 0.15);
        border-color: #ff6b6b;
        opacity: 0.8;
        animation: loserFade 0.8s ease-out;
    }
    
    @keyframes loserFade {
        from { opacity: 1; }
        to { opacity: 0.8; }
    }
    
    /* Информация о команде */
    .team-info {
        flex: 1;
    }
    
    .team-name {
        color: #f0f0f0;
        font-weight: 600;
        font-size: 14px;
        margin-bottom: 3px;
        transition: color 0.3s ease;
    }
    
    .bracket-team:hover .team-name {
        color: #00ffc3;
    }
    
    .team-score {
        color: #00ffc3;
        font-weight: bold;
        font-size: 16px;
        margin-right: 12px;
        min-width: 22px;
        text-shadow: 0 0 5px #00ffc3;
    }
    
    .team-strength-small {
        color: #888;
        font-size: 11px;
        font-style: italic;
        margin-top: 2px;
        transition: color 0.3s ease;
    }
    
    .bracket-team:hover .team-strength-small {
        color: #00ffc3;
    }
    
    /* Статус матча */
    .match-status-indicator {
        position: absolute;
        top: 12px;
        right: 12px;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: bold;
        z-index: 5;
        animation: statusPulse 2s ease-in-out infinite;
    }
    
    @keyframes statusPulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }
    
    .match-status-indicator.completed {
        background: rgba(0, 255, 195, 0.2);
        color: #00ffc3;
        border: 2px solid #00ffc3;
    }
    
    .match-status-indicator.pending {
        background: rgba(255, 193, 7, 0.2);
        color: #ffc107;
        border: 2px solid #ffc107;
    }
    
    /* Информация о матче */
    .match-info {
        text-align: center;
        color: #888;
        font-size: 11px;
        margin-top: 8px;
        padding-top: 8px;
        border-top: 1px solid rgba(45, 47, 54, 0.3);
        animation: fadeIn 0.5s ease-in;
    }
    
    /* Управление для админа в стиле других кнопок */
    .admin-match-controls {
        text-align: center;
        margin-bottom: 12px;
    }
    
    .admin-btn {
        background: linear-gradient(90deg, #ffc107, #ff9800);
        color: #000;
        border: none;
        border-radius: 6px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: bold;
        cursor: pointer;
        transition: all 0.3s ease;
        font-family: 'Orbitron', sans-serif;
        box-shadow: 0 2px 5px rgba(255, 193, 7, 0.2);
        position: relative;
        overflow: hidden;
    }
    
    .admin-btn::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transform: translate(-50%, -50%);
        transition: width 0.5s, height 0.5s;
    }
    
    .admin-btn:hover::before {
        width: 300px;
        height: 300px;
    }
    
    .admin-btn:hover {
        background: linear-gradient(90deg, #ff9800, #ff5722);
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(255, 193, 7, 0.5);
    }
    
    /* Пустой слот */
    .empty-slot {
        padding: 15px;
        text-align: center;
        color: #888;
        font-style: italic;
        font-size: 13px;
        background: rgba(18, 20, 26, 0.3);
        border-radius: 8px;
        border: 1px dashed #2d2f36;
        margin: 5px 0;
        animation: pulse 2s ease-in-out infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 0.5; }
        50% { opacity: 1; }
    }
    
    /* Сообщение об отсутствии команд */
    .no-tournaments-msg {
        text-align: center;
        padding: 40px;
        color: #888;
        font-size: 1.2em;
        background: rgba(18, 20, 26, 0.8);
        border-radius: 8px;
        border: 1px solid #2d2f36;
        animation: fadeIn 0.5s ease-in;
    }
    
    /* ====== SWISS SYSTEM PODIUM ====== */
    
    .swiss-podium-card {
        background: linear-gradient(145deg, rgba(26, 29, 36, 0.9), rgba(18, 20, 26, 0.9));
        border: 2px solid #2d2f36;
        border-radius: 10px;
        padding: 15px;
        margin-bottom: 15px;
        transition: all 0.3s ease;
        width: fit-content;
        max-width: 100%;
    }
    
    .swiss-podium-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
    }
    
    .swiss-podium-card.first-place {
        border-color: #ffc107;
        box-shadow: 0 0 15px rgba(255, 193, 7, 0.3);
    }
    
    .swiss-podium-card.second-place {
        border-color: #c0c0c0;
        box-shadow: 0 0 15px rgba(192, 192, 192, 0.3);
    }
    
    .swiss-podium-card.third-place {
        border-color: #cd7f32;
        box-shadow: 0 0 15px rgba(205, 127, 50, 0.3);
    }
    
    .podium-rank {
        font-size: 1.3em;
        font-weight: bold;
        margin-bottom: 10px;
        text-align: center;
    }
    
    .first-place .podium-rank {
        color: #ffc107;
    }
    
    .second-place .podium-rank {
        color: #c0c0c0;
    }
    
    .third-place .podium-rank {
        color: #cd7f32;
    }
    
    .podium-team-name {
        font-size: 1.1em;
        font-weight: 600;
        color: #f0f0f0;
        text-align: center;
        margin-bottom: 10px;
    }
    
    .podium-stats {
        display: flex;
        justify-content: space-around;
        font-size: 0.9em;
        color: #888;
        padding-top: 10px;
        border-top: 1px solid #2d2f36;
    }
    
    .podium-stats span {
        color: #00ffc3;
    }
    
    /* Заголовок призовых мест - как у обычного раунда */
    .bracket-round .round-header.podium-header {
        background: rgba(0, 255, 195, 0.1);
        border-color: rgba(0, 255, 195, 0.3);
        color: #00ffc3;
    }
    
    /* Блок призовых мест - ширина по самому широкому элементу */
    .bracket-round.podium-round {
        width: fit-content;
        min-width: auto;
    }
    
    .bracket-round.podium-round .round-header,
    .bracket-round.podium-round .swiss-podium-card {
        width: 100%;
        box-sizing: border-box;
    }
    
    /* ====== МОДАЛЬНОЕ ОКНО ====== */
    
    .result-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.85);
        z-index: 1000;
        justify-content: center;
        align-items: center;
        animation: fadeIn 0.3s ease-in;
    }
    
    .modal-content {
        background: linear-gradient(145deg, #1a1d24, #12141a);
        border: 2px solid #00ffc3;
        border-radius: 10px;
        padding: 25px;
        width: 90%;
        max-width: 400px;
        box-shadow: 0 0 30px rgba(0, 255, 195, 0.3);
        animation: modalSlideIn 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    @keyframes modalSlideIn {
        from { 
            opacity: 0; 
            transform: translateY(-50px) scale(0.9);
        }
        to { 
            opacity: 1; 
            transform: translateY(0) scale(1);
        }
    }
    
    .modal-header {
        color: #00ffc3;
        text-align: center;
        font-size: 1.3em;
        font-weight: bold;
        margin-bottom: 20px;
        padding-bottom: 10px;
        border-bottom: 1px solid #2d2f36;
        text-shadow: 0 0 10px #00ffc3;
    }
    
    .modal-team {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 15px;
        margin-bottom: 10px;
        background: rgba(18, 20, 26, 0.8);
        border: 2px solid #2d2f36;
        border-radius: 6px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .modal-team:hover {
        background: rgba(0, 255, 195, 0.1);
        border-color: rgba(0, 255, 195, 0.5);
    }
    
    .modal-team.selected {
        background: rgba(0, 255, 195, 0.2);
        border-color: #00ffc3;
    }
    
    .modal-team span {
        color: #f0f0f0;
        font-weight: 500;
    }
    
    .score-input {
        width: 60px;
        background: rgba(18, 20, 26, 0.8);
        border: 1px solid #2d2f36;
        border-radius: 4px;
        color: #00ffc3;
        font-weight: bold;
        font-size: 14px;
        padding: 6px 8px;
        text-align: center;
        font-family: 'Orbitron', sans-serif;
        transition: all 0.3s ease;
    }
    
    .score-input:focus {
        outline: none;
        border-color: #00ffc3;
        box-shadow: 0 0 10px rgba(0, 255, 195, 0.3);
    }
    
    .modal-actions {
        display: flex;
        gap: 15px;
        margin-top: 25px;
    }
    
    .modal-btn {
        flex: 1;
        padding: 10px;
        border: none;
        border-radius: 6px;
        font-weight: bold;
        font-size: 14px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-family: 'Orbitron', sans-serif;
        position: relative;
        overflow: hidden;
    }
    
    .modal-btn::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.2);
        transform: translate(-50%, -50%);
        transition: width 0.5s, height 0.5s;
    }
    
    .modal-btn:hover::before {
        width: 300px;
        height: 300px;
    }
    
    .modal-btn.cancel {
        background: rgba(255, 107, 107, 0.1);
        color: #ff6b6b;
        border: 1px solid #ff6b6b;
    }
    
    .modal-btn.cancel:hover {
        background: rgba(255, 107, 107, 0.3);
        border-color: #ff4444;
        transform: translateY(-2px);
    }
    
    .modal-btn.confirm {
        background: linear-gradient(90deg, #00ffc3, #0078ff);
        color: #000;
    }
    
    .modal-btn.confirm:hover {
        background: linear-gradient(90deg, #0078ff, #00ffc3);
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(0, 255, 195, 0.4);
    }
    
    /* ====== АДАПТИВНОСТЬ ====== */
    
    /* ====== DOUBLE ELIMINATION LAYOUT ====== */
    
    .double-elimination-container {
        display: flex;
        flex-direction: column;
        gap: 40px;
        padding: 20px;
    }
    
    .winners-section,
    .losers-section {
        position: relative;
    }
    
    .bracket-section-title {
        text-align: left;
        margin-bottom: 20px;
        margin-left: 50px;
        font-size: 1.3em;
        font-weight: bold;
        padding: 10px 15px;
        border-radius: 8px;
        display: inline-block;
    }
    
    .winners-title {
        color: #00ffc3;
        background: rgba(0, 255, 195, 0.1);
        border: 1px solid rgba(0, 255, 195, 0.3);
    }
    
    .losers-title {
        color: #ff6b6b;
        background: rgba(255, 107, 107, 0.1);
        border: 1px solid rgba(255, 107, 107, 0.3);
    }
    
    .winners-header {
        background: rgba(0, 255, 195, 0.15) !important;
        border-color: rgba(0, 255, 195, 0.3) !important;
    }
    
    .losers-header {
        background: rgba(255, 107, 107, 0.15) !important;
        border-color: rgba(255, 107, 107, 0.3) !important;
    }
    
    /* Выравнивание матчей по вертикали */
    .bracket-round {
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    
    @media (max-width: 768px) {
        .bracket-container-wide {
            padding: 15px;
            margin: 10px;
        }
        
        .tournament-info-header {
            flex-direction: column;
            gap: 15px;
            padding: 15px;
        }
        
        .tournament-stats-compact {
            gap: 20px;
        }
        
        .bracket-scroll-wrapper {
            max-height: 500px;
        }
        
        .tournament-bracket {
            gap: 40px;
            padding: 15px 25px;
        }
        
        .bracket-match {
            padding: 12px;
            margin-bottom: 15px;
        }
        
        .team-name {
            font-size: 13px;
        }
        
        .admin-btn {
            padding: 5px 10px;
            font-size: 11px;
        }
        
        .back-link {
            margin-bottom: 15px;
            padding: 6px 12px;
            font-size: 13px;
        }
    }
    
    @media (max-width: 480px) {
        .tournament-title-section h1 {
            font-size: 1.4em;
        }
        
        .tournament-stats-compact {
            gap: 10px;
        }
        
        .stat-value-compact {
            font-size: 1.3em;
        }
        
        .bracket-match {
            padding: 10px;
        }
        
        .team-name {
            font-size: 12px;
        }
    }
</style>
</head>
<body>

<div class="bracket-container-wide">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <a href="bracket.php" class="back-link">Назад к выбору турнира</a>
        <button onclick="window.location.reload();" class="refresh-btn">Обновить</button>
    </div>
    
    <div class="tournament-info-header">
        <div class="tournament-title-section">
            <h1><?= htmlspecialchars($tournament['tournament_name']) ?></h1>
            <div class="tournament-dates">
                <?= date('d.m.Y', strtotime($tournament['tournament_start'])) ?> - 
                <?= date('d.m.Y', strtotime($tournament['tournament_finish'])) ?>
            </div>
            <div class="tournament-type-info" style="margin-top: 10px; color: #00ffc3; font-size: 0.9em;">
                <?php
                $bracket_type_names = [
                    'single_elimination' => 'Одиночное выбывание',
                    'double_elimination' => 'Двойное выбывание',
                    'swiss_system' => 'Швейцарская система'
                ];
                echo $bracket_type_names[$bracket_type] ?? $bracket_type;
                ?>
                <br>
                <?php
                $seeding_names = [
                    'strong_vs_weak' => 'Сильные vs Слабые',
                    'random' => 'Случайный подбор',
                    'balanced' => 'Сбалансированный',
                    'snake_draft' => 'Змейка'
                ];
                echo $seeding_names[$seeding_algorithm] ?? $seeding_algorithm;
                ?>
            </div>
        </div>
        
        <div class="tournament-stats-compact">
            <div class="stat-compact">
                <span class="stat-value-compact"><?= $bracket['total_teams'] ?? 0 ?></span>
                <span class="stat-label-compact">Команд</span>
            </div>
            <div class="stat-compact">
                <span class="stat-value-compact"><?= $bracket['total_rounds'] ?? 0 ?></span>
                <span class="stat-label-compact">Раундов</span>
            </div>
            <div class="stat-compact">
                <span class="stat-value-compact">
                    <?php
                    $real_matches = 0;
                    foreach ($existing_matches as $match) {
                        if ($match['lose_team_id'] > 0) {
                            $real_matches++;
                        }
                    }
                    echo $real_matches;
                    ?>
                </span>
                <span class="stat-label-compact">Матчей</span>
            </div>
        </div>
    </div>
    
    <?php if (empty($teams)): ?>
        <div class="no-tournaments-msg">
            <p>Для этого турнира еще не созданы команды.</p>
        </div>
    <?php else: ?>
        <?php
        switch ($bracket_type) {
            case 'double_elimination':
                displayDoubleEliminationBracket($bracket, $existing_matches, $team_strength, $teams_by_id, $is_admin);
                break;
            case 'swiss_system':
                displaySwissSystemBracket($bracket, $existing_matches, $team_strength, $teams_by_id, $is_admin);
                break;
            case 'single_elimination':
            default:
                displaySingleEliminationBracket($bracket, $existing_matches, $team_strength, $teams_by_id, $is_admin);
                break;
        }
        ?>
    <?php endif; ?>
</div>
<div id="resultModal" class="result-modal">
    <div class="modal-content">
        <div class="modal-header">Введите результат матча</div>
        <form id="resultForm" method="POST" action="save_match_result.php">
            <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">
            <input type="hidden" id="team1_id" name="team1_id">
            <input type="hidden" id="team2_id" name="team2_id">
            <input type="hidden" id="match_number" name="match_number">
            
            <div id="modalTeam1" class="modal-team">
                <span id="modalTeam1Name"></span>
                <input type="number" id="team1_score" name="team1_score" class="score-input" min="0" max="3" placeholder="0">
            </div>
            
            <div id="modalTeam2" class="modal-team">
                <span id="modalTeam2Name"></span>
                <input type="number" id="team2_score" name="team2_score" class="score-input" min="0" max="3" placeholder="0">
            </div>
            
            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="hideResultModal()">Отмена</button>
                <button type="submit" class="modal-btn confirm">Сохранить результат</button>
            </div>
        </form>
    </div>
</div>

<script>
    function showResultModal(matchNumber, team1Id, team1Name, team2Id, team2Name) {
        document.getElementById('match_number').value = matchNumber;
        document.getElementById('team1_id').value = team1Id;
        document.getElementById('team2_id').value = team2Id;
        document.getElementById('modalTeam1Name').textContent = team1Name;
        document.getElementById('modalTeam2Name').textContent = team2Name;
        document.getElementById('modalTeam1').classList.remove('selected');
        document.getElementById('modalTeam2').classList.remove('selected');
        document.getElementById('team1_score').value = '';
        document.getElementById('team2_score').value = '';
        
        document.getElementById('resultModal').style.display = 'flex';
    }
    
    function hideResultModal() {
        document.getElementById('resultModal').style.display = 'none';
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        const team1Modal = document.getElementById('modalTeam1');
        const team2Modal = document.getElementById('modalTeam2');
        const team1Score = document.getElementById('team1_score');
        const team2Score = document.getElementById('team2_score');
        
        if (team1Modal && team2Modal) {
            team1Modal.addEventListener('click', function() {
                this.classList.add('selected');
                team2Modal.classList.remove('selected');
                team1Score.value = 'Победа';
                team2Score.value = 'Поражение';
            });
            
            team2Modal.addEventListener('click', function() {
                this.classList.add('selected');
                team1Modal.classList.remove('selected');
                team1Score.value = 'Поражение';
                team2Score.value = 'Победа';
            });
        }
        
        document.getElementById('resultModal').addEventListener('click', function(e) {
            if (e.target === this) {
                hideResultModal();
            }
        });
    });
</script>

</body>
</html>
<?php $mysqli->close(); ?>