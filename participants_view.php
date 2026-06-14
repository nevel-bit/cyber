<?php 
include 'includes/header.php';

$mysqli = new mysqli("localhost", "root", "", "cyber2");
if ($mysqli->connect_errno) {
    die("Ошибка подключения к БД: " . $mysqli->connect_error);
}

if (!isset($_GET['tournament_id'])) {
    echo "<p class='no-participants-message'>Не указан турнир.</p>";
    exit;
}

$tournament_id = intval($_GET['tournament_id']);

$stmt = $mysqli->prepare("SELECT tournament_name, tournament_start, tournament_finish FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$tournament = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$tournament) {
    echo "<p class='no-participants-message'>Турнир не найден.</p>";
    exit;
}

$stmt = $mysqli->prepare("
    SELECT DISTINCT p.participant_id, p.participant_nickname, p.participant_rating 
    FROM participants p 
    JOIN teams t ON (
        p.participant_id = t.player1_id 
        OR p.participant_id = t.player2_id
        OR p.participant_id = t.player3_id
        OR p.participant_id = t.player4_id
        OR p.participant_id = t.player5_id
    )
    WHERE p.tournament_id = ? 
    AND t.tournament_id = ?
    ORDER BY p.participant_rating DESC
");
$stmt->bind_param("ii", $tournament_id, $tournament_id);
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
<style>
.action-btn {
    display: inline-block;
    padding: 6px 12px;
    background: linear-gradient(90deg, #00ffc3, #0078ff);
    color: #000;
    text-decoration: none;
    border-radius: 6px;
    font-weight: bold;
    font-size: 12px;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
    font-family: 'Orbitron', sans-serif;
    min-width: 120px;
    text-align: center;
    white-space: nowrap;
}

.action-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 0 10px #00ffc3;
    color: #fff;
}

/* Гарантируем, что таблица не будет слишком узкой */
.table-header-container {
    min-width: 700px; /* Минимальная ширина для заголовка */
}

.table-scroll-container {
    min-width: 700px; /* Минимальная ширина для тела */
    overflow-x: auto; /* Прокрутка если не помещается */
}

/* Процентные ширины с резервированием места */
.table-header th:nth-child(1) { /* Никнейм */
    width: 55%;
    min-width: 250px;
}

.table-header th:nth-child(2) { /* Рейтинг */
    width: 20%;
    min-width: 100px;
    text-align: center;
    padding-left: 30px;
    padding-right: 30px;
}

.table-header th:nth-child(3) { /* Действие */
    width: 25%;
    min-width: 150px;
    text-align: center;
    padding-left: 20px;
    padding-right: 20px;
}

/* Для ячеек тела */
.table-body td:nth-child(1) { /* Никнейм */
    width: 55%;
    min-width: 250px;
}

.table-body td:nth-child(2) { /* Рейтинг */
    width: 20%;
    min-width: 100px;
    text-align: center;
    font-weight: bold;
    color: #00ffc3;
    padding-left: 30px;
    padding-right: 30px;
}

.table-body td:nth-child(3) { /* Действие */
    width: 25%;
    min-width: 150px;
    text-align: center;
    padding-left: 20px;
    padding-right: 20px;
}

.participant-nickname {
    word-break: break-word;
    display: inline-block;
}

.back-link {
    display: inline-block;
    margin-bottom: 20px;
    color: #00ffc3;
    text-decoration: none;
    font-weight: bold;
    transition: all 0.3s ease;
}

.back-link:hover {
    text-shadow: 0 0 5px #00ffc3;
}
</style>
</head>
<body>
<div class="container container-wide">
    <a href="player_stats.php" class="back-link">Вернуться к выбору турнира</a>
    
    <div class="participants-container">
        <h2>Участники турнира «<?= htmlspecialchars($tournament['tournament_name']) ?>»</h2>

        <?php if ($total_participants > 0): ?>
            <div class="table-header-container">
                <table class="table-header">
                    <thead>
                        <tr>
                            <th>Никнейм</th>
                            <th>Рейтинг</th>
                            <th>Действие</th>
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
                                <td style="padding-left: 0px;">
                                    <span class="participant-rating"><?= htmlspecialchars($p['participant_rating']) ?></span>
                                </td>
                                <td>
                                    <a href="player_stats_view.php?tournament_id=<?= $tournament_id ?>&participant_id=<?= $p['participant_id'] ?>" class="action-btn">
                                        Статистика
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="no-participants-message">В этом турнире нет участников в командах.</p>
        <?php endif; ?>

        
    </div>
</div>
</body>
</html>
<?php 
$mysqli->close();
?>