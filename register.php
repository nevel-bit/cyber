<?php
include "includes/header.php";
include "includes/db.php";
require_once "includes/auth.php";


$message = "";
$msg_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nickname = trim($_POST["nickname"]);
    $password = $_POST["password"];
    $rating   = intval($_POST["rating"]);

    if ($nickname && $password && $rating >= 1 && $rating <= 5500) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE user_nickname = ?");
        $stmt->bind_param("s", $nickname);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $message = "Такой пользователь уже существует";
            $msg_type = "error";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("INSERT INTO users (user_nickname, user_password, user_rating) VALUES (?, ?, ?)");
            $stmt->bind_param("ssi", $nickname, $password_hash, $rating);

            if ($stmt->execute()) {
                $_SESSION["user_id"] = $conn->insert_id;
                $_SESSION["nickname"] = $nickname;
                $_SESSION["rating"] = $rating;

                $message = "Регистрация успешна";
                $msg_type = "success";

                header("Location: index.php");
                exit;
            } else {
                $message = "Ошибка при регистрации";
                $msg_type = "error";
            }
        }
    } else {
        $message = "Заполните все поля корректно";
        $msg_type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Регистрация</h2>

    <?php if ($message): ?>
        <div class="<?= $msg_type ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
        <label>Имя:
            <input type="text" name="nickname" maxlength="20" required>
        </label>
        <label>Пароль:
            <input type="password" name="password" maxlength="20" required>
        </label>
        <label>Рейтинг:
            <input type="number" name="rating" min="0" max="9999" required>
        </label>
        <button type="submit" name="register">Зарегистрироваться</button>
    </form>
</div>
</body>
</html>
