<?php
$passwords = [
    'admin' => 'password',
    'testuser' => 'user123'
];

echo "Сгенерированные хеши:\n\n";

foreach ($passwords as $user => $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "Пользователь: $user\n";
    echo "Пароль: $password\n";
    echo "Хеш: $hash\n";
    echo "\n";
}

$admin_hash = password_hash('admin123', PASSWORD_DEFAULT);
$user_hash = password_hash('user123', PASSWORD_DEFAULT);

echo "Удаление существующих тестовых пользователей\n";
echo "DELETE FROM users WHERE nickname IN ('admin', 'testuser');\n\n";

echo "Создание администратора\n";
echo "INSERT INTO users (nickname, password, role) VALUES (\n";
echo "    'admin',\n";
echo "    '$admin_hash',\n";
echo "    'admin'\n";
echo ");\n\n";

echo "Создание обычного пользователя\n";
echo "INSERT INTO users (nickname, password, role) VALUES (\n";
echo "    'testuser',\n";
echo "    '$user_hash',\n";
echo "    'user'\n";
echo ");\n\n";

echo "Проверка\n";
echo "SELECT user_id, nickname, role FROM users WHERE nickname IN ('admin', 'testuser');\n\n";
?>
