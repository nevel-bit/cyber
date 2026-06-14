<?php
include 'includes/db.php';
require_once "includes/auth.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Неверный метод запроса.');
}

$tournament_id = intval($_POST['tournament_id'] ?? 0);
$teams = $_POST['teams'] ?? [];

if (!$tournament_id || !$teams) {
    exit('Нет команд для сохранения.');
}

$stmt = $conn->prepare("DELETE FROM teams WHERE tournament_id=?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$stmt->close();

$team_number = 1;
foreach ($teams as $t) {
    $ids = [];
    $nicknames = [];
    $ratings = [];
    for ($i = 0; $i < 5; $i++) {
        $ids[] = intval($t[$i]['id'] ?? 0);
        $nicknames[] = $t[$i]['nickname'] ?? '';
        $ratings[] = floatval($t[$i]['rating'] ?? 0);
    }

    $team_name = "team_$nicknames[0]";
    $team_number++;

    $sql = "INSERT INTO teams (tournament_id, team_name,
            player1_id, player1_nickname, player1_rating,
            player2_id, player2_nickname, player2_rating,
            player3_id, player3_nickname, player3_rating,
            player4_id, player4_nickname, player4_rating,
            player5_id, player5_nickname, player5_rating)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";

    $stmt = $conn->prepare($sql);

    $params = [
        $tournament_id,
        $team_name,
        $ids[0], $nicknames[0], $ratings[0],
        $ids[1], $nicknames[1], $ratings[1],
        $ids[2], $nicknames[2], $ratings[2],
        $ids[3], $nicknames[3], $ratings[3],
        $ids[4], $nicknames[4], $ratings[4]
    ];

    $types = 'is' . str_repeat('isd', 5);

    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $stmt->close();
}

header("Location: form_teams.php?tournament_id=".$tournament_id);
exit;
