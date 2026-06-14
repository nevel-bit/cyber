<?php
include 'includes/db.php';
include 'includes/header.php';
require_once "includes/auth.php";

if (!isset($_GET['tournament_id'])) {
    echo "<p class='no-teams-message'>Не указан турнир.</p>";
    exit;
}
$tournament_id = intval($_GET['tournament_id']);

$stmt = $conn->prepare("SELECT tournament_name FROM tournaments WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$tournament_name = $res['tournament_name'] ?? "Tournament";
$stmt->close();

$stmt = $conn->prepare("SELECT participant_id, participant_nickname, participant_rating FROM participants WHERE tournament_id = ?");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$res = $stmt->get_result();
$participants = [];
while ($row = $res->fetch_assoc()) {
    $participants[] = $row;
}
$stmt->close();

$total_participants = count($participants);

if ($total_participants === 0) {
    echo "<p class='no-teams-message'>Нет участников в турнире — сначала добавьте участников.</p>";
    exit;
}

$stmt = $conn->prepare("SELECT * FROM teams WHERE tournament_id = ? ORDER BY team_id ASC");
$stmt->bind_param("i", $tournament_id);
$stmt->execute();
$res = $stmt->get_result();
$saved_teams = [];
while ($row = $res->fetch_assoc()) {
    $saved = [
        'team_id' => $row['team_id'],
        'team_name' => $row['team_name'],
        'players' => [
            1 => ['id' => $row['player1_id'], 'nickname' => $row['player1_nickname'], 'rating' => $row['player1_rating']],
            2 => ['id' => $row['player2_id'], 'nickname' => $row['player2_nickname'], 'rating' => $row['player2_rating']],
            3 => ['id' => $row['player3_id'], 'nickname' => $row['player3_nickname'], 'rating' => $row['player3_rating']],
            4 => ['id' => $row['player4_id'], 'nickname' => $row['player4_nickname'], 'rating' => $row['player4_rating']],
            5 => ['id' => $row['player5_id'], 'nickname' => $row['player5_nickname'], 'rating' => $row['player5_rating']],
        ],
    ];
    $saved_teams[] = $saved;
}
$stmt->close();

$default_teams_count = 2;
$team_size = 5;
if (count($saved_teams) === 0) {
    for ($i = 1; $i <= $default_teams_count; $i++) {
        $saved_teams[] = [
            'team_id' => null,
            'team_name' => "Команда $i",
            'players' => array_fill(1, $team_size, ['id' => '', 'nickname' => '', 'rating' => '']),
        ];
    }
}

$participants_map = [];
$participants_by_id = [];
foreach ($participants as $p) {
    $participants_map[$p['participant_id']] = $p;
    $participants_by_id[$p['participant_id']] = $p['participant_nickname'] . " (" . $p['participant_rating'] . ")";
}

$total_teams = count($saved_teams);
$used_players = [];
$available_players = $participants_by_id;

foreach ($saved_teams as $team) {
    foreach ($team['players'] as $player) {
        if (!empty($player['id'])) {
            $used_players[$player['id']] = true;
            unset($available_players[$player['id']]);
        }
    }
}
$used_count = count($used_players);
$available_count = count($available_players);

$error_message = $_GET['error'] ?? '';
$success_message = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Ручное формирование команд - <?= htmlspecialchars($tournament_name); ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
    
    /* Контейнер страницы ручного формирования */
    .manual-teams-container {
        background: linear-gradient(145deg, #1a1d24, #12141a);
        border: 2px solid #2d2f36;
        border-radius: 12px;
        padding: 25px;
        margin: 20px auto;
        max-width: 1000px;
    }
    
    .manual-teams-container h2 {
        text-align: center;
        color: #00ffc3;
        text-shadow: 0 0 8px #00ffc3;
        margin-bottom: 30px;
        font-size: 1.6em;
        padding-bottom: 15px;
        border-bottom: 2px solid #2d2f36;
    }
    
    /* Статистика формирования */
    .manual-formation-stats {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 15px;
        margin-bottom: 30px;
        padding: 15px;
        background: rgba(18, 20, 26, 0.8);
        border-radius: 8px;
        border: 1px solid #2d2f36;
    }
    
    .manual-formation-stat {
        text-align: center;
        padding: 10px;
    }
    
    .manual-stat-value {
        color: #00ffc3;
        font-weight: bold;
        font-size: 1.8em;
        display: block;
        line-height: 1;
    }
    
    .manual-stat-label {
        color: #888;
        font-size: 0.9em;
        margin-top: 5px;
    }
    
    /* Сообщения об ошибках */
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
    
    /* Контейнер для сетки команд с вертикальным скроллом */
    .manual-teams-scroll-wrapper {
        max-height: 500px;
        overflow-y: auto;
        margin-bottom: 30px;
        border: 1px solid #2d2f36;
        border-radius: 8px;
        background: rgba(18, 20, 26, 0.5);
        padding: 5px;
    }
    
    /* Стилизация скроллбара */
    .manual-teams-scroll-wrapper::-webkit-scrollbar {
        width: 8px;
    }
    
    .manual-teams-scroll-wrapper::-webkit-scrollbar-track {
        background: #12141a;
        border-radius: 4px;
    }
    
    .manual-teams-scroll-wrapper::-webkit-scrollbar-thumb {
        background: linear-gradient(180deg, #00ffc3, #0078ff);
        border-radius: 4px;
    }
    
    /* Сетка команд внутри скролл-контейнера - 2 КОЛОНКИ */
    .manual-teams-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        padding-right: 5px;
    }
    
    @media (max-width: 768px) {
        .manual-teams-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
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
        min-height: 300px;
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
    
    /* Форма сохранения - ТЕПЕРЬ СВЕРХУ */
    .manual-save-form-container {
        text-align: center;
        margin-bottom: 30px;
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
    
    /* Блок свободных участников - ТЕПЕРЬ СНИЗУ */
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
        color:rgb(252, 252, 252);
        font-weight: bold;
    }
    
    /* Скрытые поля формы */
    .form-data-container {
        display: none;
    }
    
    /* Адаптивность */
    @media (max-width: 768px) {
        .manual-teams-container {
            padding: 20px;
            margin: 15px;
        }
        
        .manual-teams-container h2 {
            font-size: 1.4em;
        }
        
        .manual-formation-stats {
            grid-template-columns: 1fr;
            gap: 10px;
            padding: 12px;
        }
        
        .manual-teams-scroll-wrapper {
            max-height: 400px;
        }
        
        .manual-teams-grid {
            grid-template-columns: 1fr;
            gap: 15px;
        }
        
        .manual-team-card {
            padding: 15px;
            min-height: 280px;
        }
        
        .manual-team-title-input {
            font-size: 1.2em;
            width: 65%;
        }
        
        .manual-save-form-container,
        .free-players-container {
            padding: 15px;
        }
        
        .manual-save-btn {
            min-width: 180px;
            padding: 10px 25px;
            font-size: 14px;
        }
    }
    
    @media (max-width: 480px) {
        .manual-teams-container h2 {
            font-size: 1.3em;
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
    <div class="manual-teams-container">
        <a href="form_teams.php?tournament_id=<?= $tournament_id ?>" class="back-link">Вернуться к списку команд</a>

        <h2>Ручное формирование команд для турнира «<?= htmlspecialchars($tournament_name) ?>»</h2>

        <div id="js-validation-errors" class="error-message" style="display: none;"></div>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message">
                <strong>Ошибка:</strong> <?= htmlspecialchars(urldecode($error_message)) ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success_message)): ?>
            <div class="success-message">
                <strong>Успех!</strong> Команды успешно сохранены.
            </div>
        <?php endif; ?>

        <div class="manual-formation-stats">
            <div class="manual-formation-stat">
                <span class="manual-stat-value"><?= $total_participants ?></span>
                <span class="manual-stat-label">Всего участников</span>
            </div>
            <div class="manual-formation-stat">
                <span class="manual-stat-value"><?= $total_teams ?></span>
                <span class="manual-stat-label">Команд</span>
            </div>
            <div class="manual-formation-stat">
                <span class="manual-stat-value"><?= $available_count ?></span>
                <span class="manual-stat-label">Свободных игроков</span>
            </div>
        </div>

        <div class="manual-teams-scroll-wrapper">
            <div class="manual-teams-grid">
                <?php foreach ($saved_teams as $t_index => $team): 
                    $display_index = $t_index + 1;
                    $team_total_rating = 0;
                    $player_count = 0;
                    foreach ($team['players'] as $player) {
                        if (!empty($player['id'])) {
                            $player_count++;
                            $team_total_rating += intval($player['rating'] ?? 0);
                        }
                    }
                    $team_avg_rating = ($player_count > 0) ? intval(round($team_total_rating / $player_count)) : 0;
                ?>
                    <div class="manual-team-card" data-team-index="<?= $t_index ?>">
                        <div class="form-data-container">
                            <input type="hidden" 
                                name="teams[<?= $t_index ?>][team_id]" 
                                value="<?= $team['team_id'] ?? '' ?>" 
                                id="team_id_<?= $t_index ?>">
                            <input type="hidden" 
                                   name="teams[<?= $t_index ?>][team_name]" 
                                   value="<?= htmlspecialchars($team['team_name']) ?>" 
                                   id="team_name_<?= $t_index ?>">
                            
                            <?php for ($pos = 1; $pos <= $team_size; $pos++): 
                                $selected_id = $team['players'][$pos]['id'] ?? '';
                                $selected_rating = $team['players'][$pos]['rating'] ?? '';
                            ?>
                                <input type="hidden" 
                                       name="teams[<?= $t_index ?>][players][<?= $pos ?>]" 
                                       value="<?= $selected_id ?>"
                                       id="player_<?= $t_index ?>_<?= $pos ?>">
                                <input type="hidden" 
                                       name="teams[<?= $t_index ?>][ratings][<?= $pos ?>]" 
                                       value="<?= $selected_rating ?>"
                                       id="rating_<?= $t_index ?>_<?= $pos ?>">
                            <?php endfor; ?>
                        </div>
                        
                        <div class="manual-team-header">
                            <input type="text" 
                                   value="<?= htmlspecialchars($team['team_name']) ?>" 
                                   placeholder="Название команды"
                                   class="manual-team-title-input"
                                   data-team-index="<?= $t_index ?>">
                            <div class="manual-team-strength">Средний: <span id="strength_<?= $t_index ?>"><?= $team_avg_rating ?></span></div>
                        </div>
                        
                        
                        
                        <table class="manual-team-table">
                            <thead>
                                <tr>
                                    <th>Игрок</th>
                                    <th style="width: 90px;">Рейтинг</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($pos = 1; $pos <= $team_size; $pos++): 
                                    $selected_id = $team['players'][$pos]['id'] ?? '';
                                    $selected_rating = $team['players'][$pos]['rating'] ?? '';
                                ?>
                                    <tr>
                                        <td>
                                            <select class="player-select" 
                                                    data-team="<?= $t_index ?>" 
                                                    data-pos="<?= $pos ?>"
                                                    data-selected="<?= $selected_id ?>">
                                                <option value="">— Выберите игрока —</option>
                                                <?php foreach ($participants as $p): 
                                                    $pid = $p['participant_id'];
                                                    $label = htmlspecialchars($p['participant_nickname'] . " (" . $p['participant_rating'] . ")");
                                                    $sel = ($pid == $selected_id) ? 'selected' : '';
                                                ?>
                                                    <option value="<?= $pid ?>" <?= $sel ?>>
                                                        <?= $label ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="text" 
                                                   class="player-rating-input" 
                                                   value="<?= htmlspecialchars($selected_rating) ?>" 
                                                   readonly>
                                        </td>
                                    </tr>
                                <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="manual-save-form-container">
            <form action="save_manual_teams.php" method="post" id="manual-teams-form">
                <input type="hidden" name="tournament_id" value="<?= $tournament_id ?>">
                <button type="submit" class="manual-save-btn" id="save-button">Сохранить составы команд</button>
            </form>
        </div>                           
        <?php if ($available_count > 0): ?>
            <div class="free-players-container">
                <h4 class="free-players-title">Свободные участники (<?= $available_count ?> чел.)</h4>
                <div class="free-players-list">
                    <?php foreach ($available_players as $id => $player_info): 
                        $player = $participants_map[$id];
                    ?>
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

    function updateRating(selectEl) {
        const teamIndex = selectEl.dataset.team;
        const pos = selectEl.dataset.pos;
        const selectedValue = selectEl.value;
        
        const tr = selectEl.closest('tr');
        if (!tr) return;
        
        const ratingInput = tr.querySelector('.player-rating-input');
        if (ratingInput) {
            ratingInput.value = selectedValue ? (participants[selectedValue] ?? '') : '';
        }
        
        const playerHiddenInput = document.getElementById(`player_${teamIndex}_${pos}`);
        const ratingHiddenInput = document.getElementById(`rating_${teamIndex}_${pos}`);
        
        if (playerHiddenInput) {
            playerHiddenInput.value = selectedValue;
        }
        if (ratingHiddenInput) {
            ratingHiddenInput.value = selectedValue ? (participants[selectedValue] ?? '') : '';
        }
        
        updateTeamStrength(teamIndex);
        updateTeamValidation(teamIndex);
        refreshDisables();
    }

    function updateTeamStrength(teamIndex) {
        const strengthElement = document.getElementById(`strength_${teamIndex}`);
        if (!strengthElement) return;
        
        let totalStrength = 0;
        let playerCount = 0;
        
        for (let pos = 1; pos <= 5; pos++) {
            const ratingHiddenInput = document.getElementById(`rating_${teamIndex}_${pos}`);
            if (ratingHiddenInput && ratingHiddenInput.value) {
                totalStrength += parseFloat(ratingHiddenInput.value) || 0;
                playerCount++;
            }
        }
        
        const avgStrength = playerCount > 0 ? Math.round(totalStrength / playerCount) : 0;
        strengthElement.textContent = avgStrength;
    }

    function updateTeamValidation(teamIndex) {
        const validationElement = document.getElementById(`team-validation-${teamIndex}`);
        if (!validationElement) return;
        
        let playerCount = 0;
        
        for (let pos = 1; pos <= 5; pos++) {
            const playerHiddenInput = document.getElementById(`player_${teamIndex}_${pos}`);
            if (playerHiddenInput && playerHiddenInput.value) {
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

    function updateTeamName(teamIndex) {
        const nameInput = document.querySelector(`.manual-team-title-input[data-team-index="${teamIndex}"]`);
        const hiddenNameInput = document.getElementById(`team_name_${teamIndex}`);
        
        if (nameInput && hiddenNameInput) {
            const teamName = nameInput.value.trim();
            if (teamName) {
                hiddenNameInput.value = teamName;
            } else {
                hiddenNameInput.value = `Команда ${parseInt(teamIndex) + 1}`;
                nameInput.value = `Команда ${parseInt(teamIndex) + 1}`;
            }
        }
    }

    function getAllSelectedPlayers() {
        const allSelects = Array.from(document.querySelectorAll('.player-select'));
        const selectedPlayers = {};
        
        allSelects.forEach(s => {
            const teamIndex = s.dataset.team;
            const playerId = s.value;
            const pos = s.dataset.pos;
            
            if (playerId) {
                if (!selectedPlayers[playerId]) {
                    selectedPlayers[playerId] = [];
                }
                selectedPlayers[playerId].push({
                    teamIndex: teamIndex,
                    pos: pos,
                    element: s
                });
            }
        });
        
        return selectedPlayers;
    }

    function refreshDisables() {
        const allSelects = Array.from(document.querySelectorAll('.player-select'));
        const selectedPlayers = getAllSelectedPlayers();
        
        allSelects.forEach(s => {
            Array.from(s.options).forEach(opt => {
                if (opt.value) {
                    opt.disabled = false;
                }
            });
        });
        
        Object.keys(selectedPlayers).forEach(playerId => {
            const selections = selectedPlayers[playerId];
            
            selections.forEach(selection => {
                const currentSelect = selection.element;
                const currentTeam = selection.teamIndex;
                const currentPos = selection.pos;
                
                allSelects.forEach(s => {
                    if (s === currentSelect) return;
                    
                    Array.from(s.options).forEach(opt => {
                        if (opt.value === playerId) {
                            opt.disabled = true;
                        }
                    });
                });
            });
        });
        
        allSelects.forEach(s => {
            const currentTeam = s.dataset.team;
            const currentValue = s.value;
            const currentPos = s.dataset.pos;
            
            const teamPlayers = [];
            for (let pos = 1; pos <= 5; pos++) {
                if (pos.toString() === currentPos) continue;
                
                const playerInput = document.getElementById(`player_${currentTeam}_${pos}`);
                if (playerInput && playerInput.value) {
                    teamPlayers.push(playerInput.value);
                }
            }
            
            Array.from(s.options).forEach(opt => {
                if (opt.value && opt.value !== currentValue && teamPlayers.includes(opt.value)) {
                    opt.disabled = true;
                }
            });
        });
    }

    function validateAllTeams() {
        const errorMessages = [];
        const teamCards = document.querySelectorAll('.manual-team-card');
        let totalPlayers = 0;
        
        const selectedPlayers = getAllSelectedPlayers();
        Object.keys(selectedPlayers).forEach(playerId => {
            const selections = selectedPlayers[playerId];
            if (selections.length > 1) {
                const playerName = participantsNicknames[playerId] || `Игрок ID: ${playerId}`;
                const locations = selections.map(s => `Команда ${parseInt(s.teamIndex) + 1}, позиция ${s.pos}`).join(', ');
                errorMessages.push(`Игрок "${playerName}" выбран в нескольких местах: ${locations}`);
            }
        });
        
        teamCards.forEach(card => {
            const teamIndex = card.dataset.teamIndex;
            let teamPlayerCount = 0;
            
            for (let pos = 1; pos <= 5; pos++) {
                const playerInput = document.getElementById(`player_${teamIndex}_${pos}`);
                if (playerInput && playerInput.value) {
                    teamPlayerCount++;
                    totalPlayers++;
                }
            }
            
            if (teamPlayerCount === 0) {
                const teamNameInput = document.querySelector(`.manual-team-title-input[data-team-index="${teamIndex}"]`);
                const teamName = teamNameInput ? teamNameInput.value.trim() : `Команда ${parseInt(teamIndex) + 1}`;
                errorMessages.push(`Команда "${teamName}" не имеет игроков`);
            }
        });
        
        if (totalPlayers === 0) {
            errorMessages.push('Не распределено ни одного игрока');
        }
        
        return errorMessages;
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.player-select').forEach(s => {
            updateRating(s);
        });
        
        document.querySelectorAll('.manual-team-title-input').forEach(input => {
            const teamIndex = input.dataset.teamIndex;
            updateTeamName(teamIndex);
        });
        
        document.querySelectorAll('.manual-team-card').forEach(card => {
            const teamIndex = card.dataset.teamIndex;
            updateTeamValidation(teamIndex);
        });
        
        refreshDisables();
    });

    document.addEventListener('change', function(e){
        if (e.target && e.target.classList.contains('player-select')) {
            updateRating(e.target);
        }
        
        if (e.target && e.target.classList.contains('manual-team-title-input')) {
            const teamIndex = e.target.dataset.teamIndex;
            updateTeamName(teamIndex);
        }
    });

    document.getElementById('manual-teams-form').addEventListener('submit', function(e) {
        document.querySelectorAll('.manual-team-title-input').forEach(input => {
            const teamIndex = input.dataset.teamIndex;
            updateTeamName(teamIndex);
        });
        
        const form = this;
        
        const hiddenFields = document.querySelectorAll('.form-data-container input');
        hiddenFields.forEach(field => {
            if (!form.querySelector(`[name="${field.name}"]`)) {
                const clone = field.cloneNode(true);
                form.appendChild(clone);
            }
        });
        
        const errors = validateAllTeams();
        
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
        
        document.querySelectorAll('.player-select option:disabled').forEach(function(opt){
            opt.disabled = false;
        });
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