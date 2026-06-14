<?php

require_once "includes/db.php";
require_once "includes/auth.php";

require_admin();

$stats_file = __DIR__ . "/stats/stats.json";
$migrated_count = 0;
$errors = [];

echo "<!DOCTYPE html>
<html lang='ru'>
<head>
    <meta charset='UTF-8'>
    <title>Миграция статистики</title>
    <link rel='stylesheet' href='style.css'>
    <style>
        .migration-log {
            max-width: 1200px;
            margin: 40px auto;
            padding: 30px;
            background: #1a1d24;
            border-radius: 12px;
        }
        .success { color: #00ffc3; }
        .error { color: #ff4444; }
        .info { color: #888; }
        .progress { 
            margin: 20px 0; 
            padding: 10px; 
            background: rgba(0, 255, 195, 0.1); 
            border-radius: 6px; 
        }
    </style>
</head>
<body>
<div class='migration-log'>
    <h2>Миграция статистики из JSON в БД</h2>
";

if (!file_exists($stats_file)) {
    echo "<p class='error'>Файл stats.json не найден: $stats_file</p>";
    echo "</div></body></html>";
    exit;
}

// Чтение JSON
$json_data = file_get_contents($stats_file);
$tournaments_data = json_decode($json_data, true);

if (!$tournaments_data) {
    echo "<p class='error'>Ошибка парсинга JSON: " . json_last_error_msg() . "</p>";
    echo "</div></body></html>";
    exit;
}

echo "<p class='info'>Файл загружен: " . count($tournaments_data) . " турниров</p>";

$conn->begin_transaction();

try {
    foreach ($tournaments_data as $tournament) {
        $tournament_id = $tournament['tournament_id'];
        $tournament_name = $tournament['tournament_name'];
        
        echo "<div class='progress'>";
        echo "<h3>🏆 Турнир: $tournament_name (ID: $tournament_id)</h3>";
        
        if (!isset($tournament['matches']) || empty($tournament['matches'])) {
            echo "<p class='info'>Нет матчей для миграции</p>";
            echo "</div>";
            continue;
        }
        
        foreach ($tournament['matches'] as $match) {
            $match_id = $match['match_id'];
            $duration = $match['duration_minutes'];
            $win_team = $match['win_team_name'];
            $lose_team = $match['lose_team_name'];
            
            echo "<p class='info'>⚽ Матч #$match_id: $win_team vs $lose_team</p>";
            
            $check_match = $conn->prepare("SELECT match_id FROM matches WHERE match_id = ?");
            $check_match->bind_param("i", $match_id);
            $check_match->execute();
            $check_match->store_result();
            
            if ($check_match->num_rows == 0) {
                echo "<p class='error'>Матч #$match_id не найден в таблице matches, пропускаем</p>";
                $check_match->close();
                continue;
            }
            $check_match->close();
            
            $stmt_details = $conn->prepare("
                INSERT INTO match_details (match_id, duration_minutes, parsed_at)
                VALUES (?, ?, NOW())
                ON DUPLICATE KEY UPDATE 
                    duration_minutes = VALUES(duration_minutes),
                    parsed_at = NOW()
            ");
            $stmt_details->bind_param("ii", $match_id, $duration);
            
            if ($stmt_details->execute()) {
                echo "<p class='success'>Детали матча сохранены</p>";
            } else {
                echo "<p class='error'>Ошибка сохранения деталей: " . $stmt_details->error . "</p>";
                $errors[] = "Match #$match_id details: " . $stmt_details->error;
            }
            $stmt_details->close();
            
            if (isset($match['player_stats']) && !empty($match['player_stats'])) {
                $stmt_stats = $conn->prepare("
                    INSERT INTO match_player_stats (
                        match_id, participant_id, participant_nickname,
                        kills, deaths, kd_ratio, avg_damage, utility_damage, hs_percent
                    ) VALUES (?, ?, ?, 0, 0, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        kd_ratio = VALUES(kd_ratio),
                        avg_damage = VALUES(avg_damage),
                        utility_damage = VALUES(utility_damage),
                        hs_percent = VALUES(hs_percent)
                ");
                
                foreach ($match['player_stats'] as $player) {
                    $participant_id = $player['participant_id'];
                    $nickname = $player['participant_nickname'];
                    $kd = $player['kd'];
                    $avg = $player['avg'];
                    $udmg = $player['udmg'];
                    $hs = $player['hs%'];
                    
                    $stmt_stats->bind_param(
                        "iisddii",
                        $match_id,
                        $participant_id,
                        $nickname,
                        $kd,
                        $avg,
                        $udmg,
                        $hs
                    );
                    
                    if ($stmt_stats->execute()) {
                        $migrated_count++;
                    } else {
                        echo "<p class='error'>Ошибка для игрока $nickname: " . $stmt_stats->error . "</p>";
                        $errors[] = "Player $nickname in match #$match_id: " . $stmt_stats->error;
                    }
                }
                
                $stmt_stats->close();
                echo "<p class='success'>Статистика " . count($match['player_stats']) . " игроков сохранена</p>";
            }
        }
        
        echo "</div>";
    }
    
    $conn->commit();
    
    echo "<div class='progress'>";
    echo "<h3 class='success'>Миграция завершена успешно!</h3>";
    echo "<p>Всего мигрировано записей: <strong>$migrated_count</strong></p>";
    
    if (!empty($errors)) {
        echo "<h4 class='error'>Ошибки:</h4>";
        echo "<ul>";
        foreach ($errors as $error) {
            echo "<li class='error'>$error</li>";
        }
        echo "</ul>";
    }
    echo "</div>";
    
} catch (Exception $e) {
    $conn->rollback();
    echo "<p class='error'>Критическая ошибка: " . $e->getMessage() . "</p>";
    echo "<p class='error'>Транзакция отменена</p>";
}

echo "
    <p><a href='admin_tournaments.php' style='color: #00ffc3;'>← Вернуться к управлению турнирами</a></p>
</div>
</body>
</html>";

$conn->close();
?>
