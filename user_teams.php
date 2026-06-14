<?php 
include 'includes/db.php';
include 'includes/header.php';
require_once "includes/auth.php";

require_login();

if (!isset($_GET['tournament_id'])) {
    echo "<p class='no-teams-message'>Не указан турнир.</p>";
    exit;
}

$tournament_id = intval($_GET['tournament_id']);
$current_user_id = $_SESSION['user_id'] ?? null;

$tournament = $conn->query("SELECT tournament_name FROM tournaments WHERE tournament_id = $tournament_id")->fetch_assoc();
$tournament_name = $tournament['tournament_name'] ?? "Tournament";

$stmt = $conn->prepare("SELECT * FROM teams WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$result = $stmt->get_result();
$saved_teams = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$current_participant_id = null;
if ($current_user_id) {
    $stmt = $conn->prepare("SELECT participant_id FROM participants WHERE tournament_id = ? AND participant_nickname = ?");
    $current_nickname = $_SESSION['nickname'] ?? '';
    $stmt->bind_param("is", $tournament_id, $current_nickname);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $current_participant_id = $row['participant_id'];
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Команды турнира - <?= htmlspecialchars($tournament_name); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .team-card-highlight {
            border: 3px solid #00ffc3 !important;
            background: linear-gradient(145deg, rgba(0, 255, 195, 0.05), rgba(0, 120, 255, 0.05));
        }
        .player-row-highlight {
            background: rgba(0, 255, 195, 0.15) !important;
            font-weight: bold;
        }
        .team-card a {
            pointer-events: none; 
        }
        .edit-indicator {
            display: none;
        }
    </style>
</head>
<body>
    <div class="teams-formation-container">
        <a href="user_tournaments.php" class="back-link">Вернуться к списку турниров</a>

        <h2 class="neon-title">Команды турнира «<?= htmlspecialchars($tournament_name); ?>»</h2>
        <?php if (count($saved_teams) > 0): ?>
            <div class="teams-display-container">
                
                <div class="teams-scroll-container">
                    <div class="teams-grid">
                        <?php foreach ($saved_teams as $team):
                             
                            $team_strength = $team['player1_rating'] + $team['player2_rating'] + 
                                            $team['player3_rating'] + $team['player4_rating'] + 
                                            $team['player5_rating'];
                            $team_avg = round($team_strength / 5, 1);

                            $is_user_team = false;
                            if ($current_participant_id) {
                                if ($team['player1_id'] == $current_participant_id ||
                                    $team['player2_id'] == $current_participant_id ||
                                    $team['player3_id'] == $current_participant_id ||
                                    $team['player4_id'] == $current_participant_id ||
                                    $team['player5_id'] == $current_participant_id) {
                                    $is_user_team = true;
                                }
                            }

                            $card_class = $is_user_team ? 'team-card team-card-highlight' : 'team-card';
                        ?>
                            <div class="<?= $card_class ?>">
                                <div class="team-card-header">
                                    <h3 class="team-card-title">
                                        <?= htmlspecialchars($team['team_name']) ?>
                                        <?php if ($is_user_team): ?>
                                            <span style="color: #00ffc3; font-size: 0.9em;"></span>
                                        <?php endif; ?>
                                    </h3>
                                    <div class="team-strength">Средний: <?= $team_avg ?></div>
                                </div>
                                
                                <table class="team-players-table">
                                    <thead>
                                        <tr>
                                            <th>Игрок</th>
                                            <th>Рейтинг</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $players = [
                                            ['id' => $team['player1_id'], 'nickname' => $team['player1_nickname'], 'rating' => $team['player1_rating']],
                                            ['id' => $team['player2_id'], 'nickname' => $team['player2_nickname'], 'rating' => $team['player2_rating']],
                                            ['id' => $team['player3_id'], 'nickname' => $team['player3_nickname'], 'rating' => $team['player3_rating']],
                                            ['id' => $team['player4_id'], 'nickname' => $team['player4_nickname'], 'rating' => $team['player4_rating']],
                                            ['id' => $team['player5_id'], 'nickname' => $team['player5_nickname'], 'rating' => $team['player5_rating']]
                                        ];
                                        
                                        foreach ($players as $player):
                                            $is_current_player = ($player['id'] == $current_participant_id);
                                            $row_class = $is_current_player ? 'player-row-highlight' : '';
                                        ?>
                                        <tr class="<?= $row_class ?>">
                                            <td class="player-nickname">
                                                <?= htmlspecialchars($player['nickname']) ?>
                                                <?php if ($is_current_player): ?>
                                                    <strong style="color: #00ffc3;"></strong>
                                                <?php endif; ?>
                                            </td>
                                            <td class="player-rating"><?= $player['rating'] ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <p class="no-teams-message">Команды еще не сформированы.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
