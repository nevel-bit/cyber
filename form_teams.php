<?php 
include 'includes/db.php';
include 'includes/header.php';
require_once "includes/auth.php";

if (!isset($_GET['tournament_id'])) {
    echo "<p class='no-teams-message'>Не указан турнир.</p>";
    exit;
}

$tournament_id = intval($_GET['tournament_id']);

$tournament = $conn->query("SELECT tournament_name FROM tournaments WHERE tournament_id = $tournament_id")->fetch_assoc();
$tournament_name = $tournament['tournament_name'] ?? "Tournament";

$stmt = $conn->prepare("SELECT * FROM teams WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$result = $stmt->get_result();
$saved_teams = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Формирование команд - <?= htmlspecialchars($tournament_name); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="teams-formation-container">
        <a href="admin_tournaments.php?" class="back-link">Вернуться к списку турниров</a>

        <h2 class="neon-title">Формирование команд для турнира «<?= htmlspecialchars($tournament_name); ?>»</h2>

        <div class="formation-options">
            <form action="team_create_auto.php" method="post" class="formation-form">
                <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">
                <button type="submit" class="formation-btn">Автоматически</button>
            </form>

            <form action="team_create_manual.php" method="get" class="formation-form">
                <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">
                <button type="submit" class="formation-btn">Вручную</button>
            </form>
        </div>

        <?php if (count($saved_teams) > 0): ?>
            <div class="teams-display-container">
                <h3>Сформированные команды</h3>
                
                <div class="teams-scroll-container">
                    <div class="teams-grid">
                        <?php foreach ($saved_teams as $team):
                             
                            $team_strength = $team['player1_rating'] + $team['player2_rating'] + 
                                            $team['player3_rating'] + $team['player4_rating'] + 
                                            $team['player5_rating'];
                            $team_avg = round($team_strength / 5, 1);

                        ?>
                            <a href="edit_single_team.php?tournament_id=<?= $tournament_id ?>&team_id=<?= $team['team_id'] ?>" 
                               class="team-card"
                               title="Нажмите для редактирования состава команды">
                                <div class="team-card-header">
                                    <h3 class="team-card-title">
                                        <?= htmlspecialchars($team['team_name']) ?>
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
                                        <tr>
                                            <td class="player-nickname"><?= htmlspecialchars($team['player1_nickname']) ?></td>
                                            <td class="player-rating"><?= $team['player1_rating'] ?></td>
                                        </tr>
                                        <tr>
                                            <td class="player-nickname"><?= htmlspecialchars($team['player2_nickname']) ?></td>
                                            <td class="player-rating"><?= $team['player2_rating'] ?></td>
                                        </tr>
                                        <tr>
                                            <td class="player-nickname"><?= htmlspecialchars($team['player3_nickname']) ?></td>
                                            <td class="player-rating"><?= $team['player3_rating'] ?></td>
                                        </tr>
                                        <tr>
                                            <td class="player-nickname"><?= htmlspecialchars($team['player4_nickname']) ?></td>
                                            <td class="player-rating"><?= $team['player4_rating'] ?></td>
                                        </tr>
                                        <tr>
                                            <td class="player-nickname"><?= htmlspecialchars($team['player5_nickname']) ?></td>
                                            <td class="player-rating"><?= $team['player5_rating'] ?></td>
                                        </tr>
                                    </tbody>
                                </table>
                                <div class="edit-indicator">Нажмите для редактирования →</div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <p class="no-teams-message">Команды еще не сформированы. Выберите способ формирования выше.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>