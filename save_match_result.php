<?php
session_start();

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$mysqli = new mysqli("localhost", "root", "", "cyber2");
if ($mysqli->connect_errno) {
    die("Ошибка подключения к БД: " . $mysqli->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $tournament_id = intval($_POST['tournament_id']);
    $team1_id = intval($_POST['team1_id']);
    $team2_id = intval($_POST['team2_id']);
    $team1_score = intval($_POST['team1_score']);
    $team2_score = intval($_POST['team2_score']);
    $match_number = intval($_POST['match_number']);
    
    if ($team1_score > $team2_score) {
        $winner_id = $team1_id;
        $loser_id = $team2_id;
        $winner_score = $team1_score;
        $loser_score = $team2_score;
    } else {
        $winner_id = $team2_id;
        $loser_id = $team1_id;
        $winner_score = $team2_score;
        $loser_score = $team1_score;
    }
    
    $team1_query = "SELECT team_name FROM teams WHERE team_id = ?";
    $team1_stmt = $mysqli->prepare($team1_query);
    $team1_stmt->bind_param("i", $team1_id);
    $team1_stmt->execute();
    $team1_result = $team1_stmt->get_result();
    $team1_name = $team1_result->fetch_assoc()['team_name'];
    
    $team2_query = "SELECT team_name FROM teams WHERE team_id = ?";
    $team2_stmt = $mysqli->prepare($team2_query);
    $team2_stmt->bind_param("i", $team2_id);
    $team2_stmt->execute();
    $team2_result = $team2_stmt->get_result();
    $team2_name = $team2_result->fetch_assoc()['team_name'];
    
    $winner_name = $winner_id == $team1_id ? $team1_name : $team2_name;
    $loser_name = $loser_id == $team1_id ? $team1_name : $team2_name;
    
    $tournament_query = "SELECT tournament_name FROM tournaments WHERE tournament_id = ?";
    $tournament_stmt = $mysqli->prepare($tournament_query);
    $tournament_stmt->bind_param("i", $tournament_id);
    $tournament_stmt->execute();
    $tournament_result = $tournament_stmt->get_result();
    $tournament_name = $tournament_result->fetch_assoc()['tournament_name'];
    
    $insert_stmt = $mysqli->prepare(
        "INSERT INTO matches (tournament_id, tournament_name, win_team_id, win_team_name, lose_team_id, lose_team_name) 
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    $insert_stmt->bind_param("isisis", 
        $tournament_id,
        $tournament_name,
        $winner_id,
        $winner_name,
        $loser_id,
        $loser_name
    );
    
    if ($insert_stmt->execute()) {
        $_SESSION['success'] = "Результат матча успешно сохранен!";
    } else {
        $_SESSION['error'] = "Ошибка при сохранении результата";
    }
    $insert_stmt->close();
    
    header("Location: bracket_view.php?id=" . $tournament_id);
    exit();
}

header("Location: bracket.php");
exit();
?>