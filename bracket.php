<?php
include "includes/header.php";

$mysqli = new mysqli("localhost", "root", "", "cyber2");
if ($mysqli->connect_errno) {
    die("Ошибка подключения к БД: " . $mysqli->connect_error);
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["tournament_id"])) {
    $tournament_id = intval($_POST["tournament_id"]);
    
    $stmt = $mysqli->prepare("SELECT 1 FROM tournaments WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows === 0) {
        $message = "<div class='error'>Выбранный турнир не существует</div>";
    } else {
        $stmt->close();
        header("Location: bracket_view.php?id=" . $tournament_id);
        exit();
    }
}

if (isset($_GET["tournament_id"])) {
    $tournament_id = intval($_GET["tournament_id"]);
    
    $stmt = $mysqli->prepare("SELECT 1 FROM tournaments WHERE tournament_id = ?");
    $stmt->bind_param("i", $tournament_id);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $stmt->close();
        header("Location: bracket_view.php?id=" . $tournament_id);
        exit();
    }
}

$all_tournaments = $mysqli->query("SELECT tournament_id, tournament_name, tournament_start, tournament_finish FROM tournaments ORDER BY tournament_start DESC");

$recent_tournaments_query = "
    SELECT 
        t.tournament_id, 
        t.tournament_name, 
        t.tournament_start, 
        t.tournament_finish,
        COUNT(DISTINCT tm.team_id) as team_count,
        COUNT(DISTINCT m.match_id) as match_count,
        CASE 
            WHEN CURDATE() < t.tournament_start THEN 'upcoming'
            WHEN CURDATE() BETWEEN t.tournament_start AND t.tournament_finish THEN 'ongoing'
            ELSE 'finished'
        END as status
    FROM tournaments t
    LEFT JOIN teams tm ON t.tournament_id = tm.tournament_id
    LEFT JOIN matches m ON t.tournament_id = m.tournament_id
    GROUP BY t.tournament_id, t.tournament_name, t.tournament_start, t.tournament_finish
    ORDER BY t.tournament_start DESC
    LIMIT 6
";
$recent_tournaments = $mysqli->query($recent_tournaments_query);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Турнирные сетки</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container container-wide">
    <h2>Турнирные сетки</h2>
    
    <?= $message ?>
    
    <div class="compact-form-wrapper">
        <form action="" method="POST">
            <div class="form-group">
                <label class="form-label" for="tournament">Выберите турнир</label>
                <select name="tournament_id" id="tournament" class="form-select" required>
                    <option value="">Все турниры</option>
                    <?php 
                    if ($all_tournaments && $all_tournaments->num_rows > 0):
                        while($row = $all_tournaments->fetch_assoc()): 
                            $teams_query = "SELECT COUNT(*) as team_count FROM teams WHERE tournament_id = " . $row['tournament_id'];
                            $teams_result = $mysqli->query($teams_query);
                            $teams_count = $teams_result ? $teams_result->fetch_assoc()['team_count'] : 0;
                            
                            $tournament_name = htmlspecialchars($row['tournament_name']);
                            if (strlen($tournament_name) > 35) {
                                $tournament_name = mb_strimwidth($tournament_name, 0, 35, '...');
                            }
                    ?>
                        <option value="<?= $row['tournament_id'] ?>">
                            <?= $tournament_name ?> 
                            (<?= date('d.m.Y', strtotime($row['tournament_start'])) ?>)
                            - <?= $teams_count ?> ком.
                        </option>
                    <?php 
                        endwhile;
                    endif;
                    ?>
                </select>
            </div>
            <button type="submit" class="compact-btn">Показать сетку</button>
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
                <div class="tournament-card-compact" onclick="window.location.href='?tournament_id=<?= $tournament['tournament_id'] ?>'">
                    <div>
                        <div class="card-header">
                            <h3 class="tournament-name" title="<?= htmlspecialchars($tournament['tournament_name']) ?>">
                                <?= $tournament_name ?>
                            </h3>
                            <span class="tournament-status <?= $status_class ?>"><?= $status_text ?></span>
                        </div>
                        
                        <div class="tournament-dates">
                            <?= date('d.m.Y', strtotime($tournament['tournament_start'])) ?> - 
                            <?= date('d.m.Y', strtotime($tournament['tournament_finish'])) ?>
                        </div>
                        
                        <div class="tournament-stats">
                            <div class="stat-item">
                                <span class="stat-value"><?= $tournament['team_count'] ?></span>
                                <span class="stat-label">Команд</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-value"><?= $tournament['match_count'] ?></span>
                                <span class="stat-label">Матчей</span>
                            </div>
                        </div>
                    </div>
                    
                    <a href="?tournament_id=<?= $tournament['tournament_id'] ?>" class="view-btn">
                        Смотреть сетку
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="no-tournaments-msg">
            <p>Пока нет ни одного турнира.</p>
        </div>
    <?php endif; ?>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const tournamentSelect = document.querySelector('select[name="tournament_id"]');
        if (tournamentSelect) {
            tournamentSelect.addEventListener('change', function() {
                if (this.value) {
                    this.form.submit();
                }
            });
        }
        
        if (tournamentSelect && tournamentSelect.options.length > 1) {
            tournamentSelect.selectedIndex = 1;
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
<?php $mysqli->close(); ?>