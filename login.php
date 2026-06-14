<?php
include "includes/header.php";
include "includes/db.php";
require_once "includes/auth.php";


$message = "";
$msg_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nickname = trim($_POST["nickname"]);
    $password = $_POST["password"];

    if ($nickname && $password) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE user_nickname = ?");
        $stmt->bind_param("s", $nickname);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows > 0) {
            $user = $res->fetch_assoc();
            if (password_verify($password, $user['user_password'])) {
                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["nickname"] = $user["user_nickname"];
                $_SESSION["rating"] = $user["user_rating"];
                $_SESSION["role"] = $user["user_role"];

                $message = "Вы успешно вошли";
                $msg_type = "success";

                header("Location: index.php");
                exit;
            } else {
                $message = "Неверное имя или пароль";
                $msg_type = "error";
            }
        } else {
            $message = "Неверное имя или пароль";
            $msg_type = "error";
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
    <title>Вход</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <h2>Вход в аккаунт</h2>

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
        <button type="submit" name="login">Войти</button>
    </form>

    <div style="text-align:center; margin-top:20px;">
        <form action="register.php" method="get">
            <button type="submit">Регистрация</button>
        </form>
    </div>

</div>
</body>
</html>
