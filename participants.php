<?php 
include 'includes/db.php';
include 'includes/header.php';
require_once "includes/auth.php";

if (!isset($_GET['tournament_id'])) {
    echo "<p class='no-participants-message'>Не указан турнир.</p>";
    exit;
}

$tournament_id = intval($_GET['tournament_id']);

$stmt = $conn->prepare("SELECT tournament_name FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("SELECT participant_nickname, participant_rating FROM participants WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$players = $stmt->get_result();
$stmt->close();

$total_participants = $players->num_rows;
$total_rating = 0;
$min_rating = PHP_INT_MAX;
$max_rating = 0;
$players_data = [];

while($p = $players->fetch_assoc()) {
    $rating = $p['participant_rating'];
    $total_rating += $rating;
    
    if ($rating < $min_rating) {
        $min_rating = $rating;
    }
    
    if ($rating > $max_rating) {
        $max_rating = $rating;
    }
    
    $players_data[] = $p;
}

$average_rating = $total_participants > 0 ? round($total_rating / $total_participants, 1) : 0;
if ($total_participants === 0) {
    $min_rating = 0;
    $max_rating = 0;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Участники турнира - <?= htmlspecialchars($tournament['tournament_name']) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="participants-container">
        <a href="admin_tournaments.php" class="back-link">Вернуться к списку турниров</a>

        <h2>Участники турнира «<?= htmlspecialchars($tournament['tournament_name']) ?>»</h2>

        <?php if ($total_participants > 0): ?>
            <div class="participants-stats">
                <div class="stat-box">
                    <span class="stat-number"><?= $total_participants ?></span>
                    <span class="stat-label">Участников</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number"><?= $average_rating ?></span>
                    <span class="stat-label">Средний рейтинг</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number"><?= $min_rating ?></span>
                    <span class="stat-label">Минимальный рейтинг</span>
                </div>
                <div class="stat-box">
                    <span class="stat-number"><?= $max_rating ?></span>
                    <span class="stat-label">Максимальный рейтинг</span>
                </div>
            </div>

            <div class="table-header-container">
                <table class="table-header">
                    <thead>
                        <tr>
                            <th>Никнейм</th>
                            <th>Рейтинг</th>
                        </tr>
                    </thead>
                </table>
            </div>

            <div class="table-scroll-container">
                <table class="table-body">
                    <tbody>
                        <?php foreach ($players_data as $p): ?>
                            <tr>
                                <td>
                                    <span class="participant-nickname"><?= htmlspecialchars($p['participant_nickname']) ?></span>
                                </td>
                                <td>
                                    <span class="participant-rating"><?= htmlspecialchars($p['participant_rating']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="no-participants-message">Участников пока нет.</p>
        <?php endif; ?>

        <div class="button-container">
            <a href="form_teams.php?tournament_id=<?= $tournament_id ?>" class="show-teams-btn">
                Показать команды
            </a>
        </div>
    </div>
</div>
</body>
</html>
