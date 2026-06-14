<?php
session_start();
require_once 'includes/db.php';

if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'admin') {
    header('Location: login.php');
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $tournament_id = (int)$_POST['tournament_id'];
    $winner_id = (int)$_POST['winner_id'];
    $team1_id = (int)$_POST['team1_id'];
    $team2_id = (int)$_POST['team2_id'];
    
    $loser_id = ($winner_id == $team1_id) ? $team2_id : $team1_id;
    
    $winner_name = $_POST['winner_id'] == $team1_id ? $_POST['team1_name'] : $_POST['team2_name'];
    $loser_name = $_POST['winner_id'] == $team1_id ? $_POST['team2_name'] : $_POST['team1_name'];
    
    $tournament_query = "SELECT tournament_name FROM tournaments WHERE tournament_id = ?";
    $tournament_stmt = $conn->prepare($tournament_query);
    $tournament_stmt->bind_param("i", $tournament_id);
    $tournament_stmt->execute();
    $tournament_result = $tournament_stmt->get_result();
    $tournament = $tournament_result->fetch_assoc();
    
    $insert_query = "INSERT INTO matches (tournament_id, tournament_name, win_team_id, win_team_name, lose_team_id, lose_team_name) 
                     VALUES (?, ?, ?, ?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_query);
    $insert_stmt->bind_param("isisis", 
        $tournament_id,
        $tournament['tournament_name'],
        $winner_id,
        $winner_name,
        $loser_id,
        $loser_name
    );
    
    if($insert_stmt->execute()) {
        $_SESSION['success'] = "Результат матча успешно сохранен!";
    } else {
        $_SESSION['error'] = "Ошибка при сохранении результата: " . $conn->error;
    }
    
    header("Location: bracket.php?id=" . $tournament_id);
    exit();
}
?>