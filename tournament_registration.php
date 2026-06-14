<?php
include "includes/header.php";
include "includes/db.php";
require_once "includes/auth.php";

require_user();

if (!isset($_SESSION["nickname"])) {
    header("Location: login.php");
    exit;
}

$mysqli = new mysqli("localhost", "root", "", "cyber2");
if ($mysqli->connect_errno) {
    die("Ошибка подключения к БД: " . $mysqli->connect_error);
}

$message = "";
$nickname = $_SESSION["nickname"];

$user_rating = 0;
$stmt = $mysqli->prepare("SELECT user_rating FROM users WHERE user_nickname = ?");
$stmt->bind_param("s", $nickname);
$stmt->execute();
$stmt->bind_result($user_rating);
$stmt->fetch();
$stmt->close();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["tournament_id"])) {
        $tournament_id = intval($_POST["tournament_id"]);
        
        $stmt = $mysqli->prepare("SELECT 1 FROM participants WHERE participant_nickname = ? AND tournament_id = ?");
$stmt->bind_param("si", $nickname, $tournament_id);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = "<div class='error'>Вы уже зарегистрированы в этом турнире</div>";
        } else {
            $stmt->close();

            $stmt = $mysqli->prepare("SELECT tournament_name FROM tournaments WHERE tournament_id = ?");
            $stmt->bind_param("i", $tournament_id);
            $stmt->execute();
            $stmt->bind_result($tournament_name);
            $stmt->fetch();
            $stmt->close();

            $stmt = $mysqli->prepare("INSERT INTO participants (participant_rating, participant_nickname, tournament_id, tournament_name) 
                                      VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isis", $user_rating, $nickname, $tournament_id, $tournament_name);

            if ($stmt->execute()) {
                $message = "<div class='success'>Регистрация на турнире «" . htmlspecialchars($tournament_name) . "» успешна!</div>";
            } else {
                $message = "<div class='error'>Ошибка: " . htmlspecialchars($stmt->error) . "</div>";
            }

            $stmt->close();
        }
    }
}

$tournaments = $mysqli->query("
    SELECT tournament_id, tournament_name, tournament_start, tournament_finish 
    FROM tournaments 
    WHERE tournament_start > CURDATE()  -- Только предстоящие
    ORDER BY tournament_start ASC
");

$tournaments_for_cards = $mysqli->query("
    SELECT 
        t.tournament_id, 
        t.tournament_name, 
        t.tournament_start, 
        t.tournament_finish,
        COUNT(DISTINCT p.participant_id) as registered_count,
        EXISTS(
            SELECT 1 FROM participants p2 
            WHERE p2.tournament_id = t.tournament_id 
            AND p2.participant_nickname = '$nickname'
        ) as is_registered,
        CASE 
            WHEN CURDATE() < t.tournament_start THEN 'upcoming'
            WHEN CURDATE() BETWEEN t.tournament_start AND t.tournament_finish THEN 'ongoing'
            ELSE 'finished'
        END as status
    FROM tournaments t
    LEFT JOIN participants p ON t.tournament_id = p.tournament_id
    WHERE (
        t.tournament_start > CURDATE()  -- Все предстоящие
        OR (
            CURDATE() BETWEEN t.tournament_start AND t.tournament_finish  -- Активные
            AND EXISTS(
                SELECT 1 FROM participants p3 
                WHERE p3.tournament_id = t.tournament_id 
                AND p3.participant_nickname = '$nickname'
            )
        )
    )
    AND t.tournament_finish >= CURDATE()  -- Не показываем завершенные
    GROUP BY t.tournament_id, t.tournament_name, t.tournament_start, t.tournament_finish
    ORDER BY 
        CASE WHEN t.tournament_start > CURDATE() THEN 1 ELSE 2 END,  -- Сначала предстоящие
        t.tournament_start ASC
    LIMIT 6
");

$registered_tournaments = [];
$stmt = $mysqli->prepare("SELECT tournament_id FROM participants WHERE participant_nickname = ?");
$stmt->bind_param("s", $nickname);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $registered_tournaments[] = $row['tournament_id'];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<title>Регистрация на турнир</title>
<link rel="stylesheet" href="style.css">
<style>
.tournament-card-compact {
    display: flex;
    flex-direction: column;
    /* min-height: 300px; Фиксированная минимальная высота */
    justify-content: space-between;
}

.card-content {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.card-footer {
    margin-top: auto;
    padding-top: 15px;
    /* border-top: 1px solid rgba(255, 255, 255, 0.1); */
}

/* СТАТУСЫ РЕГИСТРАЦИИ */
.registration-status {
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 12px 16px;
    border-radius: 8px;
    font-weight: bold;
    font-size: 0.95em;
    text-align: center;
    min-height: 48px;
    box-sizing: border-box;
    transition: all 0.3s ease;
    width: 100%;
}

/* Приглушенный бирюзовый */
.registration-status.registered {
    background: rgba(0, 200, 180, 0.1);
    border: 1px solid rgba(0, 200, 180, 0.3);
    color: #00c8b4;
}

.registration-status.registered::before {
    margin-right: 8px;
    font-weight: bold;
    color: #00c8b4;
}

/* Приглушенный сине-фиолетовый */
.registration-status.participating {
    background: rgba(100, 100, 255, 0.1);
    border: 1px solid rgba(100, 100, 255, 0.3);
    color: #6464ff;
}

.registration-status.participating::before {
    margin-right: 8px;
    color: #6464ff;
}

/* КНОПКА */
.view-btn {
    background: linear-gradient(90deg, #00c8b4, #0066cc);
    color: #000;
    padding: 12px 16px;
    min-height: 48px;
    border-radius: 8px;
    font-size: 0.95em;
    font-weight: bold;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    box-sizing: border-box;
    text-decoration: none;
}

.view-btn:hover {
    background: linear-gradient(90deg, #00b4a0, #0055bb);
    color: #fff;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0, 200, 180, 0.3);
}

/* ФОРМА */
.register-form {
    width: 100%;
}

/* УБЕДИТЕСЬ ЧТО ВСЕ ЭЛЕМЕНТЫ В FOOTER ОДИНАКОВЫЕ */
.card-footer > * {
    width: 100%;
    margin: 0;
}

/* Стиль для карточки когда пользователь уже зарегистрирован */
.tournament-card-compact.registered-card {
    border-color: rgba(0, 200, 180, 0.25);
    background: rgba(30, 40, 42, 0.8);
}

.tournament-card-compact.participating-card {
    border-color: rgba(100, 100, 255, 0.25);
    background: rgba(35, 35, 45, 0.8);
}

/* Обновляем стили для существующих статусов */
.status-upcoming {
    background: rgba(255, 180, 0, 0.2) !important;
    color: #ffb400 !important;
}

.status-ongoing {
    background: rgba(100, 100, 255, 0.2) !important;
    color: #6464ff !important;
}

.status-finished {
    background: rgba(255, 100, 100, 0.2) !important;
    color: #ff6464 !important;
}

/* Кнопки в основной гамме сайта */
.compact-btn {
    background: linear-gradient(90deg, #00c8b4, #0066cc) !important;
    color: #000 !important;
    padding: 14px 20px !important;
    min-height: 48px !important;
    border-radius: 8px !important;
    font-size: 1em !important;
    font-weight: bold !important;
    border: none !important;
    cursor: pointer !important;
    transition: all 0.3s ease !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 100% !important;
    box-sizing: border-box !important;
}

.compact-btn:hover {
    background: linear-gradient(90deg, #00b4a0, #0055bb) !important;
    color: #fff !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 5px 15px rgba(0, 200, 180, 0.3) !important;
}



/* Адаптивность */
@media (max-width: 768px) {
    .tournament-card-compact {
        min-height: 280px;
    }
    
    .registration-status,
    .view-btn {
        padding: 10px 14px;
        font-size: 0.9em;
        min-height: 44px;
    }
    
    .compact-btn {
        padding: 12px 18px !important;
        min-height: 44px !important;
    }
}
</style>
</head>
<body>

<div class="container container-wide">
    <h2>Регистрация на турнир</h2>
    <?= $message ?>
    <div class="compact-form-wrapper">
        <form action="" method="POST" id="mainForm">
            <div class="form-group">
                <label class="form-label" for="tournament">Выберите турнир</label>
                <select name="tournament_id" id="tournament" class="form-select" required>
                    <option value="">Выберите турнир из списка</option>
                    <?php if ($tournaments && $tournaments->num_rows > 0):
                        while($row = $tournaments->fetch_assoc()): 
                            $is_registered = in_array($row['tournament_id'], $registered_tournaments);
                            
                            $tournament_name = htmlspecialchars($row['tournament_name']);
                            if (strlen($tournament_name) > 35) {
                                $tournament_name = mb_strimwidth($tournament_name, 0, 35, '...');
                            }
                    ?>
                        <option value="<?= $row['tournament_id'] ?>" <?= $is_registered ? 'disabled' : '' ?>>
                            <?= $tournament_name ?> 
                            (<?= date('d.m.Y', strtotime($row['tournament_start'])) ?>)
                            <?= $is_registered ? ' (Вы зарегистрированы)' : '' ?>
                        </option>
                    <?php 
                        endwhile;
                    else: ?>
                        <option value="">Нет предстоящих турниров для регистрации</option>
                    <?php endif; ?>
                </select>
            </div>
            
            <button type="submit" class="compact-btn" id="submitBtn">Зарегистрироваться</button>
        </form>
    </div>
    
    <h3 class="section-subtitle">Последние турниры</h3>
    
    <?php 
    $has_tournaments = false;
    $tournaments_data = [];
    
    if ($tournaments_for_cards && $tournaments_for_cards->num_rows > 0) {
        $has_tournaments = true;
        while($tournament = $tournaments_for_cards->fetch_assoc()) {
            $tournaments_data[] = $tournament;
        }
    }
    
    if ($has_tournaments): 
    ?>
        <div class="tournaments-grid">
            <?php foreach ($tournaments_data as $tournament): 
                $is_registered = (bool)$tournament['is_registered'];
                $card_class = '';
                
                $status_class = 'status-' . $tournament['status'];
                $status_text = '';
                switch($tournament['status']) {
                    case 'upcoming':
                        $status_text = 'Предст.';
                        $card_class = $is_registered ? 'registered-card' : '';
                        break;
                    case 'ongoing':
                        $status_text = 'Активен';
                        $card_class = 'participating-card';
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
                <div class="tournament-card-compact <?= $card_class ?>" 
                    data-tournament-id="<?= $tournament['tournament_id'] ?>">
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
                                <span class="stat-value"><?= $tournament['registered_count'] ?></span>
                                <span class="stat-label">Участников</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-footer">
                        <?php if ($tournament['status'] === 'ongoing'): ?>
                            <div class="registration-status participating">
                                Вы уже участвуете
                            </div>
                        <?php elseif ($is_registered): ?>
                            <div class="registration-status registered">
                                Вы зарегистрированы
                            </div>
                        <?php else: ?>
                            <form action="" method="POST" class="register-form">
                                <input type="hidden" name="tournament_id" value="<?= $tournament['tournament_id'] ?>">
                                <button type="submit" class="view-btn">
                                    Зарегистрироваться
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="no-tournaments-msg">
            <p>У вас нет предстоящих турниров для участия.</p>
            <?php 
            $check_upcoming = $mysqli->query("SELECT 1 FROM tournaments WHERE tournament_start > CURDATE() LIMIT 1");
            if ($check_upcoming && $check_upcoming->num_rows > 0): 
            ?>
                <p>В выпадающем списке выше есть предстоящие турниры для регистрации.</p>
            <?php else: ?>
                <p>На данный момент нет предстоящих турниров.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const tournamentCards = document.querySelectorAll('.tournament-card-compact');
    tournamentCards.forEach(card => {
        if (card.querySelector('form')) {
            card.addEventListener('click', function(e) {
                if (e.target.tagName === 'BUTTON' || e.target.tagName === 'FORM' || 
                    e.target.closest('form') || e.target.closest('button')) {
                    return;
                }
                
                const form = this.querySelector('form');
                if (form) {
                    form.submit();
                }
            });
            card.style.cursor = 'pointer';
        }
    });

    const tournamentSelect = document.getElementById('tournament');
    const submitBtn = document.getElementById('submitBtn');
    
    if (tournamentSelect && submitBtn) {
        tournamentSelect.addEventListener('change', function() {
            if (this.value && !this.options[this.selectedIndex].disabled) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Зарегистрироваться';
            } else if (this.value && this.options[this.selectedIndex].disabled) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Вы зарегистрированы';
            } else {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Зарегистрироваться';
            }
        });
        
        if (tournamentSelect.value && !tournamentSelect.options[tournamentSelect.selectedIndex].disabled) {
            submitBtn.disabled = false;
        } else {
            submitBtn.disabled = true;
        }
    }
    
    tournamentSelect?.addEventListener('click', function(e) {
        const option = e.target;
        if (option.disabled && option.value !== '') {
            alert('Вы уже зарегистрированы на этот турнир. Выберите другой турнир.');
        }
    });
});
</script>

</body>
</html>
<?php $mysqli->close(); ?>