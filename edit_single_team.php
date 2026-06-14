<?php
include 'includes/db.php';
include 'includes/header.php';
require_once "includes/auth.php";

if (!isset($_GET['tournament_id']) || !isset($_GET['team_id'])) {
    echo "<p class='no-teams-message'>Не указан турнир или команда.</p>";
    exit;
}

$tournament_id = intval($_GET['tournament_id']);
$team_id = intval($_GET['team_id']);

$stmt = $conn->prepare("SELECT tournament_name FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$tournament_name = $res['tournament_name'] ?? "Tournament";
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM teams WHERE team_id = ? AND tournament_id = ?");
$stmt->bind_param("ii", $team_id, $tournament_id);
$stmt->execute();
$res = $stmt->get_result();
$team_data = $res->fetch_assoc();
$stmt->close();

if (!$team_data) {
    echo "<p class='no-teams-message'>Команда не найдена.</p>";
    exit;
}

$stmt = $conn->prepare("SELECT participant_id, participant_nickname, participant_rating FROM participants WHERE tournament_id = ? ORDER BY participant_rating DESC");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$res = $stmt->get_result();
$participants = [];
while ($row = $res->fetch_assoc()) {
    $participants[] = $row;
}
$stmt->close();

$stmt = $conn->prepare("SELECT 
    player1_id, player2_id, player3_id, player4_id, player5_id 
    FROM teams 
    WHERE tournament_id = ? AND team_id != ?");
$stmt->bind_param("ii", $tournament_id, $team_id);
$stmt->execute();
$res = $stmt->get_result();
$used_players = [];
while ($row = $res->fetch_assoc()) {
    for ($i = 1; $i <= 5; $i++) {
        $player_id = $row["player{$i}_id"];
        if ($player_id > 0) {
            $used_players[$player_id] = true;
        }
    }
}
$stmt->close();

$team_players = [
    1 => ['id' => $team_data['player1_id'], 'nickname' => $team_data['player1_nickname'], 'rating' => $team_data['player1_rating']],
    2 => ['id' => $team_data['player2_id'], 'nickname' => $team_data['player2_nickname'], 'rating' => $team_data['player2_rating']],
    3 => ['id' => $team_data['player3_id'], 'nickname' => $team_data['player3_nickname'], 'rating' => $team_data['player3_rating']],
    4 => ['id' => $team_data['player4_id'], 'nickname' => $team_data['player4_nickname'], 'rating' => $team_data['player4_rating']],
    5 => ['id' => $team_data['player5_id'], 'nickname' => $team_data['player5_nickname'], 'rating' => $team_data['player5_rating']],
];

$team_total_rating = 0;
$player_count = 0;
foreach ($team_players as $player) {
    if (!empty($player['id'])) {
        $player_count++;
        $team_total_rating += intval($player['rating'] ?? 0);
    }
}
$team_avg_rating = ($player_count > 0) ? intval(round($team_total_rating / $player_count)) : 0;

$available_players = [];
$total_participants = count($participants);
$available_count = 0;

foreach ($participants as $p) {
    $pid = $p['participant_id'];
    if (!isset($used_players[$pid])) {
        $is_in_current_team = false;
        foreach ($team_players as $player) {
            if ($player['id'] == $pid) {
                $is_in_current_team = true;
                break;
            }
        }
        
        if (!$is_in_current_team) {
            $available_players[$pid] = $p;
            $available_count++;
        }
    }
}

$used_count = $total_participants - $available_count;

$error_message = $_GET['error'] ?? '';
$success_message = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование команды - <?= htmlspecialchars($team_data['team_name']); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>    
    /* Контейнер страницы редактирования одной команды */
    .single-team-edit-container {
        background: linear-gradient(145deg, #1a1d24, #12141a);
        border: 2px solid #2d2f36;
        border-radius: 12px;
        padding: 25px;
        margin: 20px auto;
        max-width: 800px;
    }
    
    .single-team-edit-container h2 {
        text-align: center;
        color: #00ffc3;
        text-shadow: 0 0 8px #00ffc3;
        margin-bottom: 30px;
        font-size: 1.6em;
        padding-bottom: 15px;
        border-bottom: 2px solid #2d2f36;
    }
    
    /* Ссылка назад */
    .back-link {
        display: inline-flex;
        align-items: center;
        margin-bottom: 20px;
        color: #00ffc3;
        text-decoration: none;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.3s ease;
        padding: 8px 15px;
        background: rgba(0, 255, 195, 0.1);
        border: 1px solid rgba(0, 255, 195, 0.3);
        border-radius: 6px;
    }
    
    .back-link:hover {
        color: #fff;
        background: rgba(0, 255, 195, 0.2);
        border-color: #00ffc3;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(0, 255, 195, 0.2);
    }
    
    .back-link::before {
        content: "←";
        margin-right: 8px;
        font-weight: bold;
    }
    
    /* Статистика команды */
    .team-stats-container {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 15px;
        margin-bottom: 30px;
        padding: 15px;
        background: rgba(18, 20, 26, 0.8);
        border-radius: 8px;
        border: 1px solid #2d2f36;
    }
    
    .team-stat {
        text-align: center;
        padding: 10px;
    }
    
    .team-stat-value {
        color: #00ffc3;
        font-weight: bold;
        font-size: 1.8em;
        display: block;
        line-height: 1;
    }
    
    .team-stat-label {
        color: #888;
        font-size: 0.9em;
        margin-top: 5px;
    }
    
    /* Сообщения об ошибках/успехе */
    .error-message {
        color: #ff6b6b;
        background: rgba(255, 107, 107, 0.1);
        border: 2px solid #ffc107;
        padding: 15px;
        border-radius: 8px;
        margin: 20px 0;
    }
    
    .success-message {
        color: #4CAF50;
        background: rgba(76, 175, 80, 0.1);
        border: 2px solid #4CAF50;
        padding: 15px;
        border-radius: 8px;
        margin: 20px 0;
    }
    
    /* Карточка команды */
    .manual-team-card {
        background: linear-gradient(145deg, rgba(26, 29, 36, 0.9), rgba(18, 20, 26, 0.9));
        border: 2px solid #2d2f36;
        border-radius: 10px;
        padding: 20px;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        margin-bottom: 25px;
    }
    
    .manual-team-card:hover {
        border-color: #00ffc3;
        box-shadow: 0 0 20px rgba(0, 255, 195, 0.2);
    }
    
    /* Заголовок карточки команды */
    .manual-team-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #2d2f36;
    }
    
    /* Поле ввода названия команды */
    .manual-team-title-input {
        background: transparent;
        border: 1px solid #2d2f36;
        border-radius: 5px;
        color: #00ffc3;
        font-size: 1.3em;
        font-weight: bold;
        padding: 8px 12px;
        width: 70%;
        font-family: 'Orbitron', sans-serif;
        transition: all 0.3s ease;
    }
    
    .manual-team-title-input:focus {
        outline: none;
        border-color: #00ffc3;
        box-shadow: 0 0 10px rgba(0, 255, 195, 0.3);
    }
    
    .manual-team-title-input::placeholder {
        color: #666;
    }
    
    /* Сила команды */
    .manual-team-strength {
        background: rgba(0, 255, 195, 0.1);
        border: 1px solid #00ffc3;
        border-radius: 20px;
        padding: 4px 12px;
        color: #00ffc3;
        font-weight: bold;
        font-size: 12px;
        white-space: nowrap;
    }
    
    /* Валидация команды */
    .team-validation {
        font-size: 11px;
        margin: 5px 0 15px 0;
        padding: 4px 10px;
        border-radius: 15px;
        display: inline-block;
        font-weight: 500;
    }
    
    .team-validation.error {
        color: #ff6b6b;
        background: rgba(255, 107, 107, 0.15);
        border: 1px solid rgba(255, 107, 107, 0.3);
    }
    
    .team-validation.success {
        color: #4CAF50;
        background: rgba(76, 175, 80, 0.15);
        border: 1px solid rgba(76, 175, 80, 0.3);
    }
    
    /* Таблица игроков */
    .manual-team-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }
    
    .manual-team-table thead {
        background: rgba(0, 255, 195, 0.05);
    }
    
    .manual-team-table th {
        padding: 8px 10px;
        text-align: left;
        color: #00ffc3;
        font-weight: bold;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 1px solid #2d2f36;
    }
    
    .manual-team-table td {
        padding: 8px 10px;
        color: #f0f0f0;
        font-size: 13px;
        border-bottom: 1px solid rgba(45, 47, 54, 0.3);
    }
    
    .manual-team-table tr:last-child td {
        border-bottom: none;
    }
    
    /* Стили для select и input внутри таблицы */
    .player-select {
        width: 100%;
        background: rgba(18, 20, 26, 0.8);
        border: 1px solid #2d2f36;
        border-radius: 4px;
        color: #f0f0f0;
        padding: 6px 8px;
        font-size: 13px;
        font-family: 'Orbitron', sans-serif;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .player-select:focus {
        outline: none;
        border-color: #00ffc3;
        box-shadow: 0 0 8px rgba(0, 255, 195, 0.2);
    }
    
    .player-select option {
        background: #12141a;
        color: #f0f0f0;
    }
    
    .player-select option:disabled {
        color: #666;
        background: #1a1d24;
    }
    
    .player-rating-input {
        width: 100%;
        background: rgba(18, 20, 26, 0.5);
        border: 1px solid #2d2f36;
        border-radius: 4px;
        color: #f0f0f0;
        padding: 6px 8px;
        font-size: 13px;
        font-family: 'Orbitron', sans-serif;
        text-align: center;
    }
    
    /* Форма сохранения */
    .manual-save-form-container {
        text-align: center;
        margin-top: 30px;
        padding: 20px;
        background: rgba(0, 255, 195, 0.05);
        border: 2px solid #2d2f36;
        border-radius: 10px;
    }
    
    .save-hint {
        color: #888;
        font-size: 14px;
        margin-bottom: 15px;
        font-style: italic;
    }
    
    /* Кнопки действий */
    .action-buttons {
        display: flex;
        gap: 15px;
        justify-content: center;
        margin-top: 20px;
    }
    
    /* Кнопка сохранения */
    .manual-save-btn {
        display: inline-block;
        padding: 12px 30px;
        background: linear-gradient(90deg, #00ffc3, #0078ff);
        color: #000;
        border: none;
        border-radius: 8px;
        font-weight: bold;
        font-size: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-family: 'Orbitron', sans-serif;
        min-width: 200px;
        box-shadow: 0 4px 10px rgba(0, 255, 195, 0.2);
    }
    
    .manual-save-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 255, 195, 0.4);
        color: #fff;
    }
    
    /* Кнопка отмены */
    .manual-cancel-btn {
        display: inline-block;
        padding: 12px 30px;
        background: rgba(255, 107, 107, 0.1);
        color: #ff6b6b;
        border: 2px solid #ff6b6b;
        border-radius: 8px;
        font-weight: bold;
        font-size: 15px;
        cursor: pointer;
        transition: all 0.3s ease;
        font-family: 'Orbitron', sans-serif;
        text-decoration: none;
        text-align: center;
        min-width: 200px;
    }
    
    .manual-cancel-btn:hover {
        background: rgba(255, 107, 107, 0.2);
        color: #fff;
        transform: translateY(-2px);
    }
    
    /* Свободные участники */
    .free-players-container {
        margin-top: 30px;
        padding: 20px;
        background: rgba(255, 193, 7, 0.05);
        border: 2px solid #ffc107;
        border-radius: 10px;
    }
    
    .free-players-title {
        color: #ffc107;
        text-align: center;
        margin-bottom: 15px;
        font-size: 1.2em;
        font-weight: bold;
    }
    
    .free-players-list {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        justify-content: center;
    }
    
    .free-player {
        background: rgba(255, 193, 7, 0.1);
        border: 1px solid rgba(255, 193, 7, 0.3);
        border-radius: 20px;
        padding: 6px 12px;
        color: #ffc107;
        font-size: 13px;
        font-weight: 500;
    }
    
    .free-player-rating {
        margin-left: 5px;
        color: rgb(252, 252, 252);
        font-weight: bold;
    }
    
    /* Подсказка */
    .edit-hint {
        color: #888;
        font-size: 13px;
        margin-top: 15px;
        text-align: center;
        font-style: italic;
        padding: 10px;
        background: rgba(18, 20, 26, 0.5);
        border-radius: 6px;
        border: 1px solid #2d2f36;
    }
    
    /* Адаптивность */
    @media (max-width: 768px) {
        .single-team-edit-container {
            padding: 20px;
            margin: 15px;
        }
        
        .single-team-edit-container h2 {
            font-size: 1.4em;
        }
        
        .team-stats-container {
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            padding: 12px;
        }
        
        .manual-team-card {
            padding: 15px;
        }
        
        .manual-team-header {
            flex-direction: column;
            align-items: stretch;
            gap: 10px;
        }
        
        .manual-team-title-input {
            width: 100%;
            font-size: 1.2em;
        }
        
        .manual-team-strength {
            align-self: flex-start;
            margin-left: 0;
        }
        
        .action-buttons {
            flex-direction: column;
            gap: 10px;
        }
        
        .manual-save-btn,
        .manual-cancel-btn {
            width: 100%;
            min-width: auto;
        }
        
        .manual-save-form-container,
        .free-players-container {
            padding: 15px;
        }
        
        .manual-save-btn {
            padding: 10px 25px;
            font-size: 14px;
        }
    }
    
    @media (max-width: 480px) {
        .single-team-edit-container h2 {
            font-size: 1.3em;
        }
        
        .team-stats-container {
            grid-template-columns: 1fr;
        }
        
        .manual-team-title-input {
            font-size: 1.1em;
        }
        
        .free-player {
            font-size: 12px;
            padding: 5px 10px;
        }
    }
    </style>
</head>
<body>
    <div class="single-team-edit-container">
        <a href="form_teams.php?tournament_id=<?= $tournament_id ?>" class="back-link">Вернуться к списку команд</a>
        
        <h2>Редактирование команды для турнира «<?= htmlspecialchars($tournament_name) ?>»</h2>

        <div id="js-validation-errors" class="error-message" style="display: none;"></div>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message">
                <strong>Ошибка:</strong> <?= htmlspecialchars(urldecode($error_message)) ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="success-message">
                <strong>Успех!</strong> Команда успешно обновлена.
            </div>
        <?php endif; ?>

        <div class="team-stats-container">
            <div class="team-stat">
                <span class="team-stat-value"><?= $total_participants ?></span>
                <span class="team-stat-label">Всего участников</span>
            </div>
            <div class="team-stat">
                <span class="team-stat-value"><?= $used_count ?></span>
                <span class="team-stat-label">Распределено</span>
            </div>
            <div class="team-stat">
                <span class="team-stat-value"><?= $available_count ?></span>
                <span class="team-stat-label">Свободных</span>
            </div>
        </div>

        <form action="save_single_team.php" method="post" id="single-team-form">
            <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">
            <input type="hidden" name="team_id" value="<?= $team_id ?>">
            <div class="manual-team-card">
                <div class="manual-team-header">
                    <input type="text" 
                           name="team_name" 
                           value="<?= htmlspecialchars($team_data['team_name']) ?>" 
                           placeholder="Название команды"
                           class="manual-team-title-input"
                           id="team_name_input">
                    <div class="manual-team-strength">Средний: <span id="team_strength_display"><?= $team_avg_rating ?></span></div>
                </div>
                <table class="manual-team-table">
                    <thead>
                        <tr>
                            <th>Игрок</th>
                            <th style="width: 90px;">Рейтинг</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php for ($pos = 1; $pos <= 5; $pos++): 
                            $selected_id = $team_players[$pos]['id'] ?? '';
                            $selected_rating = $team_players[$pos]['rating'] ?? '';
                            $selected_nickname = $team_players[$pos]['nickname'] ?? '';
                        ?>
                            <tr>
                                <td>
                                    <select class="player-select" 
                                            name="players[<?= $pos ?>]" 
                                            data-pos="<?= $pos ?>"
                                            id="player_select_<?= $pos ?>">
                                        <option value="">— Выберите игрока —</option>
                                        <?php foreach ($participants as $p): 
                                            $pid = $p['participant_id'];
                                            $label = htmlspecialchars($p['participant_nickname'] . " (" . $p['participant_rating'] . ")");
                                            $sel = ($pid == $selected_id) ? 'selected' : '';
                                            
                                            $disabled = '';
                                            if ($pid != $selected_id && isset($used_players[$pid])) {
                                                $disabled = 'disabled';
                                            }
                                        ?>
                                            <option value="<?= $pid ?>" <?= $sel ?> <?= $disabled ?> data-rating="<?= $p['participant_rating'] ?>" data-nickname="<?= htmlspecialchars($p['participant_nickname']) ?>">
                                                <?= $label ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="hidden" 
                                           name="player_names[<?= $pos ?>]" 
                                           value="<?= htmlspecialchars($selected_nickname) ?>"
                                           id="player_name_<?= $pos ?>">
                                </td>
                                <td>
                                    <input type="text" 
                                           class="player-rating-input" 
                                           value="<?= htmlspecialchars($selected_rating) ?>" 
                                           id="player_rating_<?= $pos ?>"
                                           readonly>
                                    <input type="hidden" 
                                           name="ratings[<?= $pos ?>]" 
                                           value="<?= $selected_rating ?>"
                                           id="rating_input_<?= $pos ?>">
                                </td>
                            </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="action-buttons">
                <button type="submit" class="manual-save-btn" id="save-button">Сохранить изменения</button>
                <a href="form_teams.php?tournament_id=<?= $tournament_id ?>" class="manual-cancel-btn">Отмена</a>
            </div>
        </form>
        
        <?php if ($available_count > 0): ?>
            <div class="free-players-container">
                <h4 class="free-players-title">Свободные участники (<?= $available_count ?> чел.)</h4>
                <div class="free-players-list">
                    <?php foreach ($available_players as $player): ?>
                        <div class="free-player">
                            <?= htmlspecialchars($player['participant_nickname']) ?>
                            <span class="free-player-rating">(<?= $player['participant_rating'] ?>)</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function(){
    const participants = <?= json_encode(array_column($participants, 'participant_rating', 'participant_id'), JSON_UNESCAPED_UNICODE) ?>;
    const participantsNicknames = <?= json_encode(array_column($participants, 'participant_nickname', 'participant_id'), JSON_UNESCAPED_UNICODE) ?>;
    const usedPlayers = <?= json_encode(array_keys($used_players), JSON_UNESCAPED_UNICODE) ?>;

    function updatePlayerRating(selectEl, pos) {
        const selectedValue = selectEl.value;
        const selectedOption = selectEl.options[selectEl.selectedIndex];
        
        const ratingDisplay = document.getElementById(`player_rating_${pos}`);
        const ratingInput = document.getElementById(`rating_input_${pos}`);
        const playerNameInput = document.getElementById(`player_name_${pos}`);
        
        if (selectedValue && participants[selectedValue]) {
            const playerRating = selectedOption.getAttribute('data-rating') || participants[selectedValue];
            const playerNickname = selectedOption.getAttribute('data-nickname') || participantsNicknames[selectedValue] || '';
            
            ratingDisplay.value = playerRating;
            ratingInput.value = playerRating;
            playerNameInput.value = playerNickname;
        } else {
            ratingDisplay.value = '';
            ratingInput.value = '';
            playerNameInput.value = '';
        }
        
        updateTeamStrength();
        updateTeamValidation();
        refreshDisables();
    }

    function updateTeamStrength() {
        const strengthElement = document.getElementById('team_strength_display');
        if (!strengthElement) return;
        
        let totalStrength = 0;
        let playerCount = 0;
        
        for (let pos = 1; pos <= 5; pos++) {
            const ratingInput = document.getElementById(`rating_input_${pos}`);
            if (ratingInput && ratingInput.value) {
                totalStrength += parseFloat(ratingInput.value) || 0;
                playerCount++;
            }
        }
        
        const avgStrength = playerCount > 0 ? Math.round(totalStrength / playerCount) : 0;
        strengthElement.textContent = avgStrength;
    }

    function updateTeamValidation() {
        const validationElement = document.getElementById('team-validation');
        if (!validationElement) return;
        
        let playerCount = 0;
        
        for (let pos = 1; pos <= 5; pos++) {
            const select = document.getElementById(`player_select_${pos}`);
            if (select && select.value) {
                playerCount++;
            }
        }
        
        if (playerCount > 0) {
            validationElement.innerHTML = `<span class="success">✓ Игроков: ${playerCount}/5</span>`;
            validationElement.className = "team-validation success";
        } else {
            validationElement.innerHTML = `<span class="error">⚠ Команда пуста</span>`;
            validationElement.className = "team-validation error";
        }
    }

    function refreshDisables() {
        const allSelects = Array.from(document.querySelectorAll('.player-select'));
        const selectedPlayers = {};
        
        allSelects.forEach(s => {
            Array.from(s.options).forEach(opt => {
                if (opt.value) {
                    opt.disabled = false;
                    
                    if (usedPlayers.includes(parseInt(opt.value)) && opt.value !== s.value) {
                        opt.disabled = true;
                    }
                }
            });
        });
        
        allSelects.forEach(s => {
            if (s.value) {
                selectedPlayers[s.value] = true;
            }
        });
        
        Object.keys(selectedPlayers).forEach(playerId => {
            allSelects.forEach(s => {
                if (s.value === playerId) return;
                
                Array.from(s.options).forEach(opt => {
                    if (opt.value === playerId) {
                        opt.disabled = true;
                    }
                });
            });
        });
    }

    function validateForm() {
        const errorMessages = [];
        const teamName = document.getElementById('team_name_input').value.trim();
        let hasPlayers = false;
        
        if (!teamName) {
            errorMessages.push('Введите название команды');
        }
        
        for (let pos = 1; pos <= 5; pos++) {
            const select = document.getElementById(`player_select_${pos}`);
            if (select && select.value) {
                hasPlayers = true;
                break;
            }
        }
        
        if (!hasPlayers) {
            errorMessages.push('Выберите хотя бы одного игрока для команды');
        }
        
        const selectedPlayers = {};
        for (let pos = 1; pos <= 5; pos++) {
            const select = document.getElementById(`player_select_${pos}`);
            if (select && select.value) {
                if (selectedPlayers[select.value]) {
                    const playerName = participantsNicknames[select.value] || `Игрок ID: ${select.value}`;
                    errorMessages.push(`Игрок "${playerName}" выбран в нескольких позициях`);
                }
                selectedPlayers[select.value] = true;
            }
        }
        
        return errorMessages;
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.player-select').forEach(s => {
            const pos = s.dataset.pos;
            updatePlayerRating(s, pos);
        });
        
        updateTeamValidation();
        
        refreshDisables();
    });

    document.addEventListener('change', function(e){
        if (e.target && e.target.classList.contains('player-select')) {
            const pos = e.target.dataset.pos;
            updatePlayerRating(e.target, pos);
        }
    });

    document.getElementById('single-team-form').addEventListener('submit', function(e) {
        const errors = validateForm();
        
        if (errors.length > 0) {
            e.preventDefault();
            
            const errorContainer = document.getElementById('js-validation-errors');
            errorContainer.innerHTML = '<strong>Ошибки валидации:</strong><ul>' + 
                errors.map(error => `<li>${error}</li>`).join('') + 
                '</ul>';
            errorContainer.style.display = 'block';
            
            errorContainer.scrollIntoView({ behavior: 'smooth' });
            return false;
        }
        
        const errorContainer = document.getElementById('js-validation-errors');
        if (errorContainer) {
            errorContainer.style.display = 'none';
        }
    });

})();
</script>
</body>
</html>
<?php
if (isset($conn)) {
    $conn->close();
}
?>