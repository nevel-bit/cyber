<?php 
include 'includes/db.php';
include 'includes/header.php';
require_once "includes/auth.php";

require_login();

$current_user_id = $_SESSION['user_id'] ?? null;

$query = $conn->query("SELECT tournament_id, tournament_name, tournament_start, tournament_finish FROM tournaments ORDER BY tournament_start DESC");
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Список турниров</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="tournament-list-container">
        <h2>Список турниров</h2>

        <?php if ($query->num_rows === 0): ?>
            <p class="no-tournaments-message">Турниров пока нет.</p>
        <?php else: ?>
            <div class="tournament-table-header-container">
                <table class="tournament-table-header">
                    <thead>
                        <tr>
                            <th>Название</th>
                            <th>Дата начала</th>
                            <th>Дата окончания</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                </table>
            </div>
            <div class="tournament-scroll-container">
                <table class="tournament-table-body">
                    <tbody>
                        <?php while ($row = $query->fetch_assoc()): 
                            $current_date = date('Y-m-d');
                            $status_class = '';
                            if ($current_date < $row['tournament_start']) {
                                $status_class = 'status-upcoming';
                            } elseif ($current_date > $row['tournament_finish']) {
                                $status_class = 'status-finished';
                            } else {
                                $status_class = 'status-active';
                            }
                        ?>
                            <tr>
                                <td>
                                    <div class="tournament-name-container">
                                        <span class="tournament-title" title="<?= htmlspecialchars($row['tournament_name']) ?>">
                                            <?= htmlspecialchars($row['tournament_name']) ?>
                                        </span>
                                        <span class="tournament-status <?= $status_class ?>">
                                            <?php 
                                            if ($status_class == 'status-upcoming') echo 'Предстоящий';
                                            elseif ($status_class == 'status-finished') echo 'Завершен';
                                            else echo 'Активен';
                                            ?>
                                        </span>
                                    </div>
                                </td>
                                <td class="date-cell"><?= date('d.m.Y', strtotime($row['tournament_start'])) ?></td>
                                <td class="date-cell"><?= date('d.m.Y', strtotime($row['tournament_finish'])) ?></td>
                                <td>
                                    <a href="user_participants.php?tournament_id=<?= $row['tournament_id'] ?>" class="tournament-action-btn">
                                        Состав участников
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
