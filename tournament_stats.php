<?php
include "includes/header.php";

$mysqli = new mysqli("localhost", "root", "", "cyber2");
if ($mysqli->connect_errno) {
    die("Ошибка подключения к БД: " . $mysqli->connect_error);
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["compare_enabled"]) && $_POST["compare_enabled"] === "1" && 
        isset($_POST["compare_tournament2"]) && !empty($_POST["compare_tournament2"])) {
        
        $tournament1_id = intval($_POST["tournament_id"]);
        $tournament2_id = intval($_POST["compare_tournament2"]);
        
        if ($tournament1_id === $tournament2_id) {
            $message = "<div class='error'>Нельзя сравнить турнир с самим собой</div>";
        } else {
            $stmt = $mysqli->prepare("SELECT 1 FROM tournaments WHERE tournament_id IN (?, ?)");
            $stmt->bind_param("ii", $tournament1_id, $tournament2_id);
            $stmt->execute();
            $stmt->store_result();
            
            if ($stmt->num_rows === 2) {
                $stmt->close();
                header("Location: tournament_stats_view.php?id=" . $tournament1_id . "&id2=" . $tournament2_id);
                exit();
            } else {
                $message = "<div class='error'>Один из выбранных турниров не существует</div>";
            }
        }
    }
    elseif (isset($_POST["tournament_id"]) && !empty($_POST["tournament_id"])) {
        $tournament_id = intval($_POST["tournament_id"]);
        
        $stmt = $mysqli->prepare("SELECT 1 FROM tournaments WHERE tournament_id = ?");
        $stmt->bind_param("i", $tournament_id);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows === 0) {
            $message = "<div class='error'>Выбранный турнир не существует</div>";
        } else {
            $stmt->close();
            header("Location: tournament_stats_view.php?id=" . $tournament_id);
            exit();
        }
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
        header("Location: tournament_stats_view.php?id=" . $tournament_id);
        exit();
    }
}

$all_tournaments = $mysqli->query("
    SELECT 
        t.tournament_id, 
        t.tournament_name, 
        t.tournament_start, 
        t.tournament_finish 
    FROM tournaments t
    ORDER BY t.tournament_start DESC
");

$recent_tournaments_query = "
    SELECT 
        t.tournament_id, 
        t.tournament_name, 
        t.tournament_start, 
        t.tournament_finish,
        COUNT(DISTINCT p.participant_id) as participant_count,
        COUNT(DISTINCT tm.team_id) as team_count,
        COUNT(DISTINCT m.match_id) as match_count,
        CASE 
            WHEN CURDATE() < t.tournament_start THEN 'upcoming'
            WHEN CURDATE() BETWEEN t.tournament_start AND t.tournament_finish THEN 'ongoing'
            ELSE 'finished'
        END as status
    FROM tournaments t
    LEFT JOIN participants p ON t.tournament_id = p.tournament_id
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
<title>Статистика турниров</title>
<link rel="stylesheet" href="style.css">
<style>
.compare-toggle-wrapper {
    margin-bottom: 15px;
    padding: 8px 12px;
    background: rgba(30, 30, 40, 0.5);
    border-radius: 8px;
    border: 1px solid  #2d2f36;
}

.compare-toggle {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
}

.compare-toggle input[type="checkbox"] {
    display: none;
}

.toggle-slider {
    position: relative;
    width: 40px;
    height: 20px;
    background: rgba(80, 80, 100, 0.8);
    border-radius: 10px;
    transition: all 0.3s ease;
}

.toggle-slider:before {
    content: '';
    position: absolute;
    width: 16px;
    height: 16px;
    background: #fff;
    border-radius: 50%;
    top: 2px;
    left: 2px;
    transition: all 0.3s ease;
}

.compare-toggle input[type="checkbox"]:checked + .toggle-slider {
    background: linear-gradient(90deg, #00ffc3, #0078ff);
}

.compare-toggle input[type="checkbox"]:checked + .toggle-slider:before {
    transform: translateX(20px);
}

.toggle-label {
    color: #fff;
    font-weight: bold;
    font-size: 0.85em;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    flex: 1;
}

.compare-option {
    display: none;
    animation: fadeIn 0.3s ease;
}

.compare-option.show {
    display: block;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Убираем автоматическую отправку формы при выборе из select */
.form-select {
    pointer-events: auto !important;
}

/* Исправляем кнопку статистики на карточках */
.tournament-card-compact .card-footer {
    margin-top: 15px;
    padding-top: 15px;
    border-top: 1px solid  #2d2f36;
    text-align: center;
}

.view-btn {
    display: inline-block !important;
    width: auto !important;
    min-width: 140px !important;
    padding: 8px 16px !important;
    background: linear-gradient(90deg, #00ffc3, #0078ff);
    color: #000 !important;
    border: none;
    border-radius: 6px;
    font-size: 0.85em !important;
    font-weight: bold !important;
    text-align: center;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.3s ease;
    margin: 0 auto !important;
}

.view-btn:hover {
    background: linear-gradient(90deg, #00e6b0, #0066cc);
    color: #fff !important;
    transform: translateY(-2px);
    box-shadow: 0 5px 10px rgba(0, 255, 195, 0.3);
}

/* Делаем кнопку поменьше */
.compact-btn {
    padding: 12px 20px !important;
    font-size: 0.95em !important;
}

/* Убираем выравнивание для label чтобы они были одинаковой ширины */
.form-label {
    display: block;
    margin-bottom: 8px;
    color: #00ffc3;
    font-weight: bold;
    font-size: 0.9em;
    text-transform: uppercase;
    letter-spacing: 1px;
    width: 100%;
}

/* Основное исправление для одинаковой ширины выпадающих списков */
.compact-form-wrapper .form-group {
    width: 100%;
}

/* Оба select должны занимать 100% ширины своего родительского контейнера */
.compact-form-wrapper select.form-select,
.compact-form-wrapper #tournament,
.compact-form-wrapper #compare_tournament2 {
    width: 100%;
    box-sizing: border-box;
    display: block;
}

/* Контейнер формы должен оставаться в границах родительского контейнера */
.compact-form-wrapper {
    background: rgba(30, 30, 40, 0.8);
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 30px;
    /* border: 1px solid rgba(0, 120, 255, 0.2); */
    max-width: 100%;
    box-sizing: border-box;
}

/* Контейнер для второго списка должен быть 100% ширины */
.compare-option {
    width: 100%;
}

/* Контейнер формы должен оставаться в пределах основного контейнера */
.container.container-wide .compact-form-wrapper {
    max-width: 100%;
}

/* Меньший шрифт для опций в выпадающем списке */
.form-select option {
    font-size: 0.9em;
    padding: 8px;
}

/* Убедимся, что сами select имеют одинаковые стили */
#tournament, #compare_tournament2 {
    padding: 12px 15px;
    background: rgba(20, 20, 30, 0.9);
    border: 1px solid  #2d2f36;
    border-radius: 6px;
    color: #fff;
    font-size: 1em;
    font-family: 'Orbitron', sans-serif;
    transition: all 0.3s ease;
}

#tournament:focus, #compare_tournament2:focus {
    outline: none;
    border-color: #00ffc3;
    box-shadow: 0 0 10px rgba(0, 255, 195, 0.3);
}
</style>
</head>
<body>

<div class="container container-wide">
    <h2>Статистика турниров</h2>
    <?= $message ?>
    <div class="compact-form-wrapper">
        <form action="" method="POST" id="tournamentForm">
            <div class="form-group">
                <label class="form-label" for="tournament">Выберите турнир</label>
                <select name="tournament_id" id="tournament" class="form-select" required>
                    <option value="">Все турниры</option>
                    <?php 
                    if ($all_tournaments && $all_tournaments->num_rows > 0):
                        while($row = $all_tournaments->fetch_assoc()): 
                            $participants_query = "SELECT COUNT(*) as participant_count FROM participants WHERE tournament_id = " . $row['tournament_id'];
                            $participants_result = $mysqli->query($participants_query);
                            $participants_count = $participants_result ? $participants_result->fetch_assoc()['participant_count'] : 0;
                            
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
                            - <?= $participants_count ?> уч., <?= $teams_count ?> ком.
                        </option>
                    <?php 
                        endwhile;
                    endif;
                    ?>
                </select>
            </div>
            
            <div class="compare-toggle-wrapper">
                <div class="compare-toggle" onclick="toggleCompare()">
                    <input type="checkbox" id="compare_enabled" name="compare_enabled" value="1">
                    <span class="toggle-slider"></span>
                    <span class="toggle-label">Сравнить с другим турниром</span>
                </div>
            </div>
            
            <div class="compare-option" id="compare_option">
                <div class="form-group">
                    <label class="form-label" for="compare_tournament2">Выберите турнир для сравнения</label>
                    <select name="compare_tournament2" id="compare_tournament2" class="form-select">
                        <option value="">Выберите второй турнир</option>
                        <?php 
                        if ($all_tournaments && $all_tournaments->num_rows > 0):
                            $all_tournaments->data_seek(0); // Сброс указателя
                            while($row = $all_tournaments->fetch_assoc()): 
                                $participants_query = "SELECT COUNT(*) as participant_count FROM participants WHERE tournament_id = " . $row['tournament_id'];
                                $participants_result = $mysqli->query($participants_query);
                                $participants_count = $participants_result ? $participants_result->fetch_assoc()['participant_count'] : 0;
                                
                                $teams_query = "SELECT COUNT(*) as team_count FROM teams WHERE tournament_id = " . $row['tournament_id'];
                                $teams_result = $mysqli->query($teams_query);
                                $teams_count = $teams_result ? $teams_result->fetch_assoc()['team_count'] : 0;
                                
                                $tournament_name = htmlspecialchars($row['tournament_name']);
                                if (strlen($tournament_name) > 35) {
                                    $tournament_name = mb_strimwidth($tournament_name, 0, 35, '...');
                                }
                        ?>
                            <option value="<?= $row['tournament_id'] ?>" data-tournament-id="<?= $row['tournament_id'] ?>">
                                <?= $tournament_name ?> 
                                (<?= date('d.m.Y', strtotime($row['tournament_start'])) ?>)
                                - <?= $participants_count ?> уч., <?= $teams_count ?> ком.
                            </option>
                        <?php 
                            endwhile;
                        endif;
                        ?>
                    </select>
                </div>
            </div>
            
            <button type="submit" class="compact-btn" id="submitBtn">Показать статистику</button>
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
                    <div class="card-content">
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
                                <span class="stat-label">Участников</span>
                            </div>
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
                    
                    <div class="card-footer">
                        <a href="?tournament_id=<?= $tournament['tournament_id'] ?>" class="view-btn">
                            Статистика
                        </a>
                    </div>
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
    const tournamentSelect = document.getElementById('tournament');
    const compareTournament2 = document.getElementById('compare_tournament2');
    const compareCheckbox = document.getElementById('compare_enabled');
    const compareOption = document.getElementById('compare_option');
    const submitBtn = document.getElementById('submitBtn');
    
    const originalOptions = [];
    if (compareTournament2) {
        for (let i = 0; i < compareTournament2.options.length; i++) {
            originalOptions.push({
                value: compareTournament2.options[i].value,
                text: compareTournament2.options[i].text,
                dataset: compareTournament2.options[i].dataset.tournamentId
            });
        }
    }
    
    function updateSecondDropdown() {
        if (!tournamentSelect || !compareTournament2) return;
        
        const selectedTournamentId = tournamentSelect.value;
        
        compareTournament2.innerHTML = '<option value="">-- Выберите второй турнир --</option>';
        
        originalOptions.forEach(option => {
            if (option.value !== "" && option.value !== selectedTournamentId) {
                const newOption = document.createElement('option');
                newOption.value = option.value;
                newOption.textContent = option.text;
                newOption.dataset.tournamentId = option.dataset;
                compareTournament2.appendChild(newOption);
            }
        });
    }
    
    window.toggleCompare = function() {
        compareCheckbox.checked = !compareCheckbox.checked;
        
        if (compareCheckbox.checked) {
            compareOption.classList.add('show');
            submitBtn.textContent = 'Сравнить турниры';
            updateSecondDropdown();
        } else {
            compareOption.classList.remove('show');
            submitBtn.textContent = 'Показать статистику';
            if (compareTournament2) {
                compareTournament2.value = '';
            }
        }
    };
    
    if (tournamentSelect) {
        tournamentSelect.addEventListener('change', function() {
            if (compareCheckbox.checked) {
                updateSecondDropdown();
                if (compareTournament2) {
                    compareTournament2.value = '';
                }
            }
        });
    }
    
    if (tournamentSelect) {
        tournamentSelect.addEventListener('change', function() {
            return false;
        });
    }
    
    const tournamentCards = document.querySelectorAll('.tournament-card-compact');
    tournamentCards.forEach(card => {
        card.addEventListener('click', function(e) {
            if (e.target.tagName === 'A' || e.target.closest('a')) {
                return;
            }
            window.location.href = this.querySelector('a').href;
        });
    });
    
    const tournamentForm = document.getElementById('tournamentForm');
    tournamentForm.addEventListener('submit', function(e) {
        const compareEnabled = compareCheckbox.checked;
        
        if (compareEnabled) {
            if (!tournamentSelect.value || !compareTournament2.value) {
                e.preventDefault();
                alert('Для сравнения необходимо выбрать оба турнира');
                return false;
            }
            
            if (tournamentSelect.value === compareTournament2.value) {
                e.preventDefault();
                alert('Выберите разные турниры для сравнения');
                return false;
            }
        } else {
            if (!tournamentSelect.value) {
                e.preventDefault();
                alert('Выберите турнир для просмотра статистики');
                return false;
            }
        }
    });
    
    if (compareTournament2) {
        compareTournament2.addEventListener('change', function() {
            if (compareCheckbox.checked && this.value && tournamentSelect.value) {
                submitBtn.textContent = 'Сравнить турниры';
            }
        });
    }
    
    if (compareCheckbox.checked) {
        updateSecondDropdown();
    }
});
</script>

</body>
</html>
<?php $mysqli->close(); ?>