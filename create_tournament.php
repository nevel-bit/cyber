<?php
include "includes/header.php";
include "includes/db.php";
require_once "includes/auth.php";

require_admin();

$message = "";
$msg_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name = trim($_POST["tournament_name"]);
    $start = $_POST["tournament_start"];
    $finish = $_POST["tournament_finish"];
    $bracket_type = $_POST["bracket_type"] ?? 'single_elimination';
    $seeding_algorithm = $_POST["seeding_algorithm"] ?? 'strong_vs_weak';

    if ($name && $start && $finish) {
        if ($finish < $start) {
            $message = "Дата окончания не может быть раньше даты начала";
            $msg_type = "error";
        } else {
            $stmt = $conn->prepare("SELECT 1 FROM tournaments WHERE tournament_name = ?");
            $stmt->bind_param("s", $name);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $message = "Турнир с таким названием уже существует";
                $msg_type = "error";
                $stmt->close();
            } else {
                $stmt->close();
                $stmt = $conn->prepare("INSERT INTO tournaments (tournament_name, tournament_start, tournament_finish, bracket_type, seeding_algorithm) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssss", $name, $start, $finish, $bracket_type, $seeding_algorithm);

                if ($stmt->execute()) {
                    $message = "Турнир успешно создан";
                    $msg_type = "success";
                } else {
                    $message = "Ошибка при создании турнира: " . htmlspecialchars($stmt->error);
                    $msg_type = "error";
                }
                $stmt->close();
            }
        }
    } else {
        $message = "Заполните все поля";
        $msg_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Создание турнира</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="tournament-form-container">
        <h2>Создание турнира</h2>

        <?php if ($message): ?>
            <div class="<?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
            <label>Название турнира:
                <input type="text" name="tournament_name" maxlength="30" required>
            </label>
            <label>Дата начала турнира:
                <input type="date" name="tournament_start" required>
            </label>
            <label>Дата окончания турнира:
                <input type="date" name="tournament_finish" required>
            </label>
            
            <label>Тип турнирной сетки:
                <select name="bracket_type" required style="width: 100%;">
                    <option value="single_elimination">Одиночное выбывание</option>
                    <option value="double_elimination">Двойное выбывание</option>
                    <option value="swiss_system">Швейцарская система</option>
                </select>
            </label>
            
            <label>Алгоритм подбора команд:
                <select name="seeding_algorithm" required style="width: 100%;">
                    <option value="strong_vs_weak">Сильные против слабых</option>
                    <option value="balanced">Сбалансированный</option>
                </select>
            </label>
            
            <button type="submit">Создать турнир</button>
        </form>
    </div>
</div>
</body>
</html>