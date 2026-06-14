<?php 
include 'includes/db.php';
include 'includes/header.php';
require_once "includes/auth.php";

require_login();

if (!isset($_GET['tournament_id'])) {
    echo "<p class='no-participants-message'>Не указан турнир.</p>";
    exit;
}

$tournament_id = intval($_GET['tournament_id']);
$current_user_id = $_SESSION['user_id'] ?? null;

$stmt = $conn->prepare("SELECT tournament_name FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare("
    SELECT 
        p.participant_id,
        p.participant_nickname, 
        p.participant_rating,
        t.team_id,
        t.team_name
    FROM participants p
    LEFT JOIN teams t ON p.tournament_id = t.tournament_id 
        AND (p.participant_id = t.player1_id 
            OR p.participant_id = t.player2_id 
            OR p.participant_id = t.player3_id 
            OR p.participant_id = t.player4_id 
            OR p.participant_id = t.player5_id)
    WHERE p.tournament_id = ?
    ORDER BY p.participant_rating DESC
");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$players = $stmt->get_result();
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
    <style>
        .participant-row-highlight {
            background: rgba(0, 255, 195, 0.1) !important;
            border: 2px solid #00ffc3 !important;
            box-shadow: 0 0 10px rgba(0, 255, 195, 0.3);
        }
        .team-badge {
            display: inline-block;
            padding: 3px 8px;
            background: linear-gradient(90deg, #0078ff, #00ffc3);
            color: #000;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 8px;
        }
        
        /* Фиксируем ширины колонок */
        .table-header th:nth-child(1) {
            width: 40%;
            min-width: 200px;
        }
        .table-header th:nth-child(2) {
            width: 20%;
            min-width: 100px;
            text-align: center;
        }
        .table-header th:nth-child(3) {
            width: 40%;
            min-width: 150px;
            text-align: center;
        }
        
        .table-body td:nth-child(1) {
            width: 40%;
            min-width: 200px;
        }
        .table-body td:nth-child(2) {
            width: 20%;
            min-width: 100px;
            text-align: center;
            font-weight: bold;
            color: #00ffc3;
        }
        .table-body td:nth-child(3) {
            width: 40%;
            min-width: 150px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="participants-container">
        <a href="user_tournaments.php" class="back-link">Вернуться к списку турниров</a>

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
                            <th>Команда</th>
                        </tr>
                    </thead>
                </table>
            </div>

            <div class="table-scroll-container">
                <table class="table-body">
                    <tbody>
                        <?php foreach ($players_data as $p): 
                            $is_current_user = ($p['participant_id'] == $current_participant_id);
                            $row_class = $is_current_user ? 'participant-row-highlight' : '';
                        ?>
                            <tr class="<?= $row_class ?>">
                                <td>
                                    <span class="participant-nickname">
                                        <?= htmlspecialchars($p['participant_nickname']) ?>
                                        <?php if ($is_current_user): ?>
                                            <strong style="color: #00ffc3;">(Вы)</strong>
                                        <?php endif; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="participant-rating"><?= htmlspecialchars($p['participant_rating']) ?></span>
                                </td>
                                <td>
                                    <?php if ($p['team_name']): ?>
                                        <span class="team-badge"><?= htmlspecialchars($p['team_name']) ?></span>
                                    <?php else: ?>
                                        <span style="color: #888;">Без команды</span>
                                    <?php endif; ?>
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
            <a href="user_teams.php?tournament_id=<?= $tournament_id ?>" class="show-teams-btn">
                Показать команды
            </a>
        </div>
    </div>
</div>
</body>
</html>
