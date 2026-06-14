<?php
include 'includes/db.php';
require_once "includes/auth.php";

function redirectWithError($tournament_id, $error_message) {
    header("Location: team_create_manual.php?tournament_id=" . $tournament_id . "&error=" . urlencode($error_message));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectWithError(0, 'Неверный метод запроса.');
}

$tournament_id = intval($_POST['tournament_id'] ?? 0);
$teams = $_POST['teams'] ?? [];

if (!$tournament_id) {
    redirectWithError(0, 'Не указан турнир.');
}

if (empty($teams) || !is_array($teams)) {
    redirectWithError($tournament_id, 'Нет данных для сохранения.');
}

$stmt = $conn->prepare("SELECT tournament_id FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $stmt->close();
    redirectWithError($tournament_id, 'Турнир не существует.');
}
$stmt->close();

$stmt_participants = $conn->prepare("SELECT participant_id, participant_nickname, participant_rating FROM participants WHERE tournament_id=?");
$stmt_participants->bind_param("i", $tournament_id);
$stmt_participants->execute();
$res = $stmt_participants->get_result();
$participants_map = [];
while ($row = $res->fetch_assoc()) {
    $participants_map[$row['participant_id']] = [
        'nickname' => $row['participant_nickname'],
        'rating' => $row['participant_rating']
    ];
}
$stmt_participants->close();

$stmt_tournament = $conn->prepare("SELECT tournament_name FROM tournaments WHERE tournament_id = ?");
$stmt_tournament->bind_param("i", $tournament_id);
$stmt_tournament->execute();
$res = $stmt_tournament->get_result()->fetch_assoc();
$tournament_name = $res['tournament_name'] ?? '';
$stmt_tournament->close();

$all_player_ids = [];
$teams_data = [];

foreach ($teams as $index => $t) {
    $team_name = trim($t['team_name'] ?? '');
    if (empty($team_name)) {
        $team_name = "Команда " . ($index + 1);
    }
    
    $players = $t['players'] ?? [];
    $ratings = $t['ratings'] ?? [];
    
    if (!is_array($players)) {
        redirectWithError($tournament_id, "Неверная структура данных для команды '{$team_name}'.");
    }
    
    for ($i = 1; $i <= 5; $i++) {
        $pid = intval($players[$i] ?? 0);
        if ($pid > 0) {
            $all_player_ids[] = $pid;
        }
    }
    
    $teams_data[] = [
        'team_id' => intval($t['team_id'] ?? 0),
        'team_name' => $team_name,
        'players' => $players,
        'ratings' => $ratings
    ];
}

if (count($all_player_ids) !== count(array_unique($all_player_ids))) {
    $duplicates = array_diff_assoc($all_player_ids, array_unique($all_player_ids));
    $duplicate_ids = array_unique($duplicates);
    
    $duplicate_names = [];
    foreach ($duplicate_ids as $player_id) {
        if (isset($participants_map[$player_id])) {
            $duplicate_names[] = $participants_map[$player_id]['nickname'] . " (ID: $player_id)";
        } else {
            $duplicate_names[] = "ID: $player_id";
        }
    }
    
    redirectWithError($tournament_id, 'Один или несколько игроков выбраны более чем в одной команде: ' . implode(', ', $duplicate_names));
}

$non_existent_players = array_diff($all_player_ids, array_keys($participants_map));
if (!empty($non_existent_players)) {
    redirectWithError($tournament_id, 'Следующие игроки не существуют в турнире: ' . implode(', ', $non_existent_players));
}

$conn->begin_transaction();

try {
    foreach ($teams_data as $index => $team_data) {
        $team_id = $team_data['team_id'];
        $team_name = $team_data['team_name'];
        $players = $team_data['players'];
        $ratings = $team_data['ratings'];
        
        $player_ids = [];
        $player_nicknames = [];
        $player_ratings = [];
        
        for ($i = 1; $i <= 5; $i++) {
            $pid = intval($players[$i] ?? 0);
            $player_ids[] = $pid;
            
            $rating_from_form = intval($ratings[$i] ?? 0);
            
            if ($pid > 0) {
                if (isset($participants_map[$pid])) {
                    $player_nicknames[] = $participants_map[$pid]['nickname'];
                    $player_ratings[] = ($rating_from_form > 0) ? $rating_from_form : $participants_map[$pid]['rating'];
                } else {
                    $player_nicknames[] = '';
                    $player_ratings[] = $rating_from_form;
                }
            } else {
                $player_nicknames[] = '';
                $player_ratings[] = 0;
            }
        }
        
        $has_players = false;
        foreach ($player_ids as $pid) {
            if ($pid > 0) {
                $has_players = true;
                break;
            }
        }
        
        if (!$has_players) {
            throw new Exception("Команда '{$team_name}' не содержит игроков. Минимальное количество игроков: 1.");
        }
        
        if ($team_id > 0) {
            $stmt_check = $conn->prepare("SELECT team_id FROM teams WHERE team_id = ? AND tournament_id = ?");
            $stmt_check->bind_param("ii", $team_id, $tournament_id);
            $stmt_check->execute();
            $stmt_check->store_result();
            $team_exists = ($stmt_check->num_rows > 0);
            $stmt_check->close();
            
            if (!$team_exists) {
                throw new Exception("Команда с ID {$team_id} не существует в этом турнире.");
            }
            
            $sql = "UPDATE teams SET 
                    team_name = ?,
                    player1_id = ?, player1_nickname = ?, player1_rating = ?,
                    player2_id = ?, player2_nickname = ?, player2_rating = ?,
                    player3_id = ?, player3_nickname = ?, player3_rating = ?,
                    player4_id = ?, player4_nickname = ?, player4_rating = ?,
                    player5_id = ?, player5_nickname = ?, player5_rating = ?
                    WHERE team_id = ?";
            
            $stmt_update = $conn->prepare($sql);
            if (!$stmt_update) {
                throw new Exception("Ошибка подготовки UPDATE запроса: " . $conn->error);
            }
            
            $types = 's';
            $types .= str_repeat('isi', 5);
            $types .= 'i';
            
            $params = [$team_name];
            for ($j = 0; $j < 5; $j++) {
                $params[] = $player_ids[$j];
                $params[] = $player_nicknames[$j];
                $params[] = $player_ratings[$j];
            }
            $params[] = $team_id;
            
            $stmt_update->bind_param($types, ...$params);
            
            if (!$stmt_update->execute()) {
                throw new Exception("Ошибка при обновлении команды '{$team_name}': " . $stmt_update->error);
            }
            
            $stmt_update->close();
        } else {
            $sql = "INSERT INTO teams (tournament_id, tournament_name, team_name,
                player1_id, player1_nickname, player1_rating,
                player2_id, player2_nickname, player2_rating,
                player3_id, player3_nickname, player3_rating,
                player4_id, player4_nickname, player4_rating,
                player5_id, player5_nickname, player5_rating)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            
            $stmt_insert = $conn->prepare($sql);
            if (!$stmt_insert) {
                throw new Exception("Ошибка подготовки INSERT запроса: " . $conn->error);
            }
            
            $types = 'iss';
            $types .= str_repeat('isi', 5);
            
            $params = [$tournament_id, $tournament_name, $team_name];
            for ($j = 0; $j < 5; $j++) {
                $params[] = $player_ids[$j];
                $params[] = $player_nicknames[$j];
                $params[] = $player_ratings[$j];
            }
            
            $stmt_insert->bind_param($types, ...$params);
            
            if (!$stmt_insert->execute()) {
                throw new Exception("Ошибка при создании команды '{$team_name}': " . $stmt_insert->error);
            }
            
            $stmt_insert->close();
        }
    }
    
    $conn->commit();
    
    header("Location: form_teams.php?tournament_id=".$tournament_id . "&success=1");
    exit;
    
} catch (Exception $e) {
    $conn->rollback();
    
    $error_message = "Ошибка сохранения: " . $e->getMessage();
    
    redirectWithError($tournament_id, $error_message);
}
?>