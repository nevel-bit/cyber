<?php
include "includes/header.php";

$mysqli = new mysqli("localhost", "root", "", "cyber2");
if ($mysqli->connect_errno) {
    die("Ошибка подключения к БД: " . $mysqli->connect_error);
}

$selected_tournament = null;
$tournament_participants = [];
$selected_tournament_id = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["tournament_id"])) {
        $tournament_id = intval($_POST["tournament_id"]);
        $selected_tournament_id = $tournament_id;
        
        $stmt = $mysqli->prepare("SELECT tournament_id, tournament_name, tournament_start, tournament_finish FROM tournaments WHERE tournament_id = ?");
        $stmt->bind_param("i", $tournament_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $selected_tournament = $result->fetch_assoc();
        $stmt->close();
        
        if ($selected_tournament) {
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
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $tournament_participants[] = $row;
            }
            $stmt->close();
        }
    }
}

$all_tournaments = $mysqli->query("
    SELECT t.tournament_id, t.tournament_name, t.tournament_start, t.tournament_finish,
           COUNT(DISTINCT p.participant_id) as player_count
    FROM tournaments t
    LEFT JOIN participants p ON t.tournament_id = p.tournament_id
    WHERE EXISTS (
        SELECT 1 FROM teams WHERE tournament_id = t.tournament_id
    )
    AND p.participant_id IN (
        SELECT player1_id FROM teams WHERE tournament_id = t.tournament_id
        UNION
        SELECT player2_id FROM teams WHERE tournament_id = t.tournament_id
        UNION
        SELECT player3_id FROM teams WHERE tournament_id = t.tournament_id
        UNION
        SELECT player4_id FROM teams WHERE tournament_id = t.tournament_id
        UNION
        SELECT player5_id FROM teams WHERE tournament_id = t.tournament_id
    )
    GROUP BY t.tournament_id, t.tournament_name, t.tournament_start, t.tournament_finish
    HAVING player_count > 0
    ORDER BY t.tournament_start DESC
");

$recent_tournaments_query = "
    SELECT 
        t.tournament_id, 
        t.tournament_name, 
        t.tournament_start, 
        t.tournament_finish,
        COUNT(DISTINCT p.participant_id) as participant_count,
        COUNT(DISTINCT m.match_id) as match_count,
        CASE 
            WHEN CURDATE() < t.tournament_start THEN 'upcoming'
            WHEN CURDATE() BETWEEN t.tournament_start AND t.tournament_finish THEN 'ongoing'
            ELSE 'finished'
        END as status
    FROM tournaments t
    LEFT JOIN participants p ON t.tournament_id = p.tournament_id
    LEFT JOIN matches m ON t.tournament_id = m.tournament_id
    WHERE EXISTS (
        SELECT 1 FROM teams WHERE tournament_id = t.tournament_id
    )
    AND p.participant_id IN (
        SELECT player1_id FROM teams WHERE tournament_id = t.tournament_id
        UNION
        SELECT player2_id FROM teams WHERE tournament_id = t.tournament_id
        UNION
        SELECT player3_id FROM teams WHERE tournament_id = t.tournament_id
        UNION
        SELECT player4_id FROM teams WHERE tournament_id = t.tournament_id
        UNION
        SELECT player5_id FROM teams WHERE tournament_id = t.tournament_id
    )
    GROUP BY t.tournament_id, t.tournament_name, t.tournament_start, t.tournament_finish
    HAVING participant_count > 0
    ORDER BY t.tournament_start DESC
    LIMIT 6
";
$recent_tournaments = $mysqli->query($recent_tournaments_query);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Статистика игроков</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container container-wide">
    <h2>Статистика игроков</h2>
    <div class="compact-form-wrapper">
        <form action="player_stats_view.php" method="GET" id="statsForm">
            <div class="form-group">
                <label class="form-label" for="tournament">Выберите турнир</label>
                <select name="tournament_id" id="tournament" class="form-select" required>
                    <option value="">Выберите турнир</option>
                    <?php 
                    if ($all_tournaments && $all_tournaments->num_rows > 0):
                        while($row = $all_tournaments->fetch_assoc()): 
                            $is_selected = ($selected_tournament_id && $selected_tournament_id == $row['tournament_id']);
                            $selected = $is_selected ? 'selected' : '';
                            
                            $tournament_name = htmlspecialchars($row['tournament_name']);
                            if (strlen($tournament_name) > 35) {
                                $tournament_name = mb_strimwidth($tournament_name, 0, 35, '...');
                            }
                    ?>
                        <option value="<?= $row['tournament_id'] ?>" <?= $selected ?>>
                            <?= $tournament_name ?> 
                            (<?= date('d.m.Y', strtotime($row['tournament_start'])) ?>)
                            - <?= $row['player_count'] ?> игр.
                        </option>
                    <?php 
                        endwhile;
                    else: ?>
                        <option value="">Нет турниров с игроками в командах</option>
                    <?php endif; ?>
                </select>
            </div>
            
            <?php if (!empty($tournament_participants)): ?>
            <div class="form-group">
                <label class="form-label" for="participant">Выберите игрока</label>
                <select name="participant_id" id="participant" class="form-select" required>
                    <option value="">-- Выберите игрока --</option>
                    <?php foreach ($tournament_participants as $participant): 
                        $selected = (isset($_POST['participant_id']) && $_POST['participant_id'] == $participant['participant_id']) ? 'selected' : '';
                    ?>
                        <option value="<?= $participant['participant_id'] ?>" <?= $selected ?>>
                            <?= htmlspecialchars($participant['participant_nickname']) ?> (Рейтинг: <?= $participant['participant_rating'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
            
            <button type="submit" class="compact-btn" <?= empty($tournament_participants) ? 'disabled' : '' ?>>Посмотреть статистику</button>
        </form>
    </div>
    
    <?php if ($recent_tournaments && $recent_tournaments->num_rows > 0): ?>
        <h3 class="section-subtitle">Последние турниры</h3>
        
        <div class="tournaments-grid">
            <?php while($tournament = $recent_tournaments->fetch_assoc()): 
                $status_class = 'status-' . $tournament['status'];
                $status_text = '';
                switch($tournament['status']) {
                    case 'upcoming':
                        $status_text = 'Предст.';
                        break;
                    case 'ongoing':
                        $status_text = 'Активен';
                        break;
                    case 'finished':
                        $status_text = 'Заверш.';
                        break;
                }
                
                $tournament_name = htmlspecialchars($tournament['tournament_name']);
                if (strlen($tournament_name) > 35) {
                    $tournament_name = mb_strimwidth($tournament_name, 0, 35, '...');
                }
            ?>
                <div class="tournament-card-compact">
                    <div>
                        <div class="card-header">
                            <h3 class="tournament-name" title="<?= htmlspecialchars($tournament['tournament_name']) ?>">
                                <?= $tournament_name ?>
                            </h3>
                            <span class="tournament-status <?= $status_class ?>"><?= $status_text ?></span>
                        </div>
                        
                        <div class="tournament-dates">
                            <span></span>
                            <?= date('d.m.Y', strtotime($tournament['tournament_start'])) ?> - 
                            <?= date('d.m.Y', strtotime($tournament['tournament_finish'])) ?>
                        </div>
                        
                        <div class="tournament-stats">
                            <div class="stat-item">
                                <span class="stat-value"><?= $tournament['participant_count'] ?></span>
                                <span class="stat-label">Игроков</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-value"><?= $tournament['match_count'] ?></span>
                                <span class="stat-label">Матчей</span>
                            </div>
                        </div>
                    </div>
                    
                    <a href="participants_view.php?tournament_id=<?= $tournament['tournament_id'] ?>" class="view-btn">
                        Смотреть участников
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="no-tournaments-msg">
            <p>Пока нет турниров с игроками в командах.</p>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tournamentSelect = document.getElementById('tournament');
    if (tournamentSelect) {
        tournamentSelect.addEventListener('change', function() {
            if (this.value) {
                this.form.action = 'player_stats.php';
                this.form.method = 'POST';
                this.form.submit();
            }
        });
    }
    
    if (tournamentSelect && tournamentSelect.options.length > 1 && !tournamentSelect.value) {
        // tournamentSelect.selectedIndex = 1;
    }
    
    const tournamentCards = document.querySelectorAll('.tournament-card-compact');
    tournamentCards.forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.tagName === 'A') {
                return;
            }
            window.location.href = this.querySelector('a').href;
        });
    });
});
</script>

</body>
</html>
<?php 
$mysqli->close();
?>