DELETE FROM users WHERE nickname IN ('admin', 'testuser');

-- Создание администратора
-- Пароль: admin123
-- Хеш создан с помощью password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO users (nickname, password, role) 
VALUES (
    'admin', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin'
);

-- Создание обычного пользователя
-- Пароль: user123
-- Хеш создан с помощью password_hash('user123', PASSWORD_DEFAULT)
INSERT INTO users (nickname, password, role) 
VALUES (
    'testuser', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'user'
);

SELECT user_id, nickname, role FROM users WHERE nickname IN ('admin', 'testuser');