<?php
include 'includes/db.php';
include 'includes/header.php';
require_once "includes/auth.php";

if (!isset($_POST['tournament_id'])) {
    echo "<p class='no-teams-message'>Не указан турнир.</p>";
    exit;
}

$tournament_id = intval($_POST['tournament_id']);

$stmt = $conn->prepare("SELECT tournament_name FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$tournament_name = $res['tournament_name'] ?? "Tournament";
$stmt->close();

$stmt = $conn->prepare("SELECT participant_id, participant_nickname, participant_rating FROM participants WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$result = $stmt->get_result();
$players = [];

while ($row = $result->fetch_assoc()) {
    $players[] = [
        'id'       => $row['participant_id'],
        'nickname' => $row['participant_nickname'],
        'rating'   => $row['participant_rating'],
    ];
}
$stmt->close();

if (count($players) === 0) {
    echo "<p class='no-teams-message'>Нет участников для формирования команд.</p>";
    exit;
}

usort($players, fn($a, $b) => $b['rating'] <=> $a['rating']);

$team_size = 5;
$teams = [];
$team_number = 1;

foreach ($players as $player) {
    $teams[$team_number][] = $player;
    if (count($teams[$team_number]) === $team_size) {
        $team_number++;
    }
}

$leftover = [];
$last = $team_number;
if (isset($teams[$last]) && count($teams[$last]) < $team_size) {
    $leftover = $teams[$last];
    unset($teams[$last]);
}

$total_players = count($players);
$total_teams = count($teams);
$players_in_teams = $total_teams * $team_size;
$players_left = count($leftover);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Автоматическое формирование команд - <?= htmlspecialchars($tournament_name); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="auto-teams-container">
        <a href="form_teams.php?tournament_id=<?= $tournament_id ?>" class="back-link">Вернуться к списку команд</a>
        <h2>Автоматически сформированные команды для турнира «<?= htmlspecialchars($tournament_name); ?>»</h2>

        <div class="formation-stats">
            <div class="formation-stat">
                <span class="stat-value-large"><?= $total_players ?></span>
                <span class="stat-label-large">Всего участников</span>
            </div>
            <div class="formation-stat">
                <span class="stat-value-large"><?= $total_teams ?></span>
                <span class="stat-label-large">Сформировано команд</span>
            </div>
            <div class="formation-stat">
                <span class="stat-value-large"><?= $players_left ?></span>
                <span class="stat-label-large">Игроков без команды</span>
            </div>
        </div>



        <div class="teams-scroll-wrapper">
            <div class="auto-teams-grid">
                <?php foreach ($teams as $num => $team): 
                    $team_ratings = array_column($team, 'rating');
                    $avg_rating = round(array_sum($team_ratings) / count($team_ratings), 1);
                ?>
                    <div class="auto-team-card">
                        <div class="auto-team-header">
                            <h3 class="auto-team-title">Команда <?= $num ?></h3>
                            <div class="team-avg-rating">Средний: <?= $avg_rating ?></div>
                        </div>
                        
                        <table class="auto-team-table">
                            <thead>
                                <tr>
                                    <th>Игрок</th>
                                    <th>Рейтинг</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($team as $player): 
                                    $strength_class = 'player-low';
                                    if ($player['rating'] >= 2000) $strength_class = 'player-high';
                                    elseif ($player['rating'] >= 1500) $strength_class = 'player-medium';
                                ?>
                                    <tr>
                                        <td>
                                            <span class="player-strength-indicator <?= $strength_class ?>"></span>
                                            <?= htmlspecialchars($player['nickname']) ?>
                                        </td>
                                        <td>
                                            <strong><?= htmlspecialchars($player['rating']) ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="save-form-container">            
            <form action="save_auto_teams.php" method="post" onsubmit="return confirm('Сохранить сформированные составы команд?');">
                <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">

                <?php
                foreach ($teams as $t_num => $t) {
                    foreach ($t as $i => $pl) {
                        echo "<input type='hidden' name='teams[$t_num][$i][id]' value='{$pl['id']}'>";
                        echo "<input type='hidden' name='teams[$t_num][$i][nickname]' value='{$pl['nickname']}'>";
                        echo "<input type='hidden' name='teams[$t_num][$i][rating]' value='{$pl['rating']}'>";
                    }
                }

                foreach ($leftover as $i => $lo) {
                    echo "<input type='hidden' name='leftover[$i][id]' value='{$lo['id']}'>";
                    echo "<input type='hidden' name='leftover[$i][nickname]' value='{$lo['nickname']}'>";
                    echo "<input type='hidden' name='leftover[$i][rating]' value='{$lo['rating']}'>";
                }
                ?>

                <button type="submit" class="save-teams-btn">Сохранить составы команд</button>
            </form>
        </div>

        <?php if (count($leftover) > 0): ?>
            <div class="leftover-players-container">
                <h4 class="leftover-title">Игроки без команды (<?= count($leftover) ?> чел.)</h4>
                <div class="leftover-players">
                    <?php foreach ($leftover as $player): ?>
                        <div class="leftover-player">
                            <?= htmlspecialchars($player['nickname']) ?>
                            <span class="leftover-rating">(<?= $player['rating'] ?>)</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>