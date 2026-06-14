<?php
include 'includes/db.php';
require_once "includes/auth.php";

function redirectWithError($tournament_id, $team_id, $error_message) {
    header("Location: edit_single_team.php?tournament_id=" . $tournament_id . "&team_id=" . $team_id . "&error=" . urlencode($error_message));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Неверный метод запроса.');
}

$tournament_id = intval($_POST['tournament_id'] ?? 0);
$team_id = intval($_POST['team_id'] ?? 0);
$team_name = trim($_POST['team_name'] ?? '');
$players = $_POST['players'] ?? [];
$player_names = $_POST['player_names'] ?? [];
$ratings = $_POST['ratings'] ?? [];

if (!$tournament_id || !$team_id) {
    exit('Не указан турнир или команда.');
}

if (empty($team_name)) {
    $team_name = "Команда";
}

if (empty($players) || !is_array($players)) {
    redirectWithError($tournament_id, $team_id, 'Нет данных об игроках.');
}

$stmt = $conn->prepare("SELECT team_id FROM teams WHERE team_id = ? AND tournament_id = ?");
$stmt->bind_param("ii", $team_id, $tournament_id);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows === 0) {
    $stmt->close();
    redirectWithError($tournament_id, $team_id, 'Команда не существует в этом турнире.');
}
$stmt->close();

$player_ids = [];
for ($i = 1; $i <= 5; $i++) {
    $pid = intval($players[$i] ?? 0);
    if ($pid > 0) {
        $player_ids[] = $pid;
    }
}

if (count($player_ids) !== count(array_unique($player_ids))) {
    redirectWithError($tournament_id, $team_id, 'Один игрок выбран в нескольких позициях команды.');
}

$has_players = false;
foreach ($player_ids as $pid) {
    if ($pid > 0) {
        $has_players = true;
        break;
    }
}

if (!$has_players) {
    redirectWithError($tournament_id, $team_id, 'Команда должна содержать хотя бы одного игрока.');
}

$stmt_tournament = $conn->prepare("SELECT tournament_name FROM tournaments WHERE tournament_id = ?");
$stmt_tournament->bind_param("i", $tournament_id);
$stmt_tournament->execute();
$res = $stmt_tournament->get_result()->fetch_assoc();
$tournament_name = $res['tournament_name'] ?? '';
$stmt_tournament->close();

$player_data = [];
for ($i = 1; $i <= 5; $i++) {
    $pid = intval($players[$i] ?? 0);
    $pname = $player_names[$i] ?? '';
    $prating = intval($ratings[$i] ?? 0);
    
    $player_data[] = [
        'id' => $pid,
        'name' => $pname,
        'rating' => $prating
    ];
}

try {
    $sql = "UPDATE teams SET 
            team_name = ?,
            tournament_name = ?,
            player1_id = ?, player1_nickname = ?, player1_rating = ?,
            player2_id = ?, player2_nickname = ?, player2_rating = ?,
            player3_id = ?, player3_nickname = ?, player3_rating = ?,
            player4_id = ?, player4_nickname = ?, player4_rating = ?,
            player5_id = ?, player5_nickname = ?, player5_rating = ?
            WHERE team_id = ? AND tournament_id = ?";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Ошибка подготовки запроса: " . $conn->error);
    }
    
    $types = "ss";
    $params = [$team_name, $tournament_name];
    
    for ($i = 0; $i < 5; $i++) {
        $types .= "isd";
        $params[] = $player_data[$i]['id'];
        $params[] = $player_data[$i]['name'];
        $params[] = $player_data[$i]['rating'];
    }
    
    $types .= "ii";
    $params[] = $team_id;
    $params[] = $tournament_id;
    
    $stmt->bind_param($types, ...$params);
    
    if (!$stmt->execute()) {
        throw new Exception("Ошибка при обновлении команды: " . $stmt->error);
    }
    
    $stmt->close();
    
    header("Location: edit_single_team.php?tournament_id=" . $tournament_id . "&team_id=" . $team_id . "&success=1");
    exit;
    
} catch (Exception $e) {
    redirectWithError($tournament_id, $team_id, $e->getMessage());
}
?>