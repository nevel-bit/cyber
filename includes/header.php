<?php
require_once "includes/auth.php";
?>

<header>
    <nav class="main-nav">
        <div class="nav-left">
            <a href="index.php" class="nav-logo">Главная</a>
        </div>

        <div class="nav-right">
            <?php if (is_logged_in()): ?>
                <a href="bracket.php" class="nav-link">Турнирные сетки</a>

                <?php if (is_user()): ?>
                    <a href="player_stats.php" class="nav-link">Статистика игроков</a>
                    <a href="tournament_registration.php" class="nav-link">Регистрация на турнире</a>
                    <a href="user_tournaments.php" class="nav-link">Турниры</a>
                <?php endif; ?>

                <?php if (is_admin()): ?>
                    <a href="tournament_stats.php" class="nav-link">Статистика турниров</a>
                    <a href="create_tournament.php" class="nav-link">Создать турнир</a>
                    <a href="admin_tournaments.php" class="nav-link">Турниры</a>
                <?php endif; ?>

                <div class="user-menu">
                    <button class="user-btn">
                        <?php 
                            if (is_admin()) {
                                echo "Администратор";
                            } elseif (is_user()) {
                                echo "Пользователь";
                            } else {
                                echo "Гость";
                            }
                        ?>
                    <div class="user-dropdown">
                        <div class="user-nick"><?= htmlspecialchars($_SESSION["nickname"]) ?></div>
                        <a href="logout.php" class="logout-btn">Выйти</a>
                    </div>
                </div>

            <?php else: ?>
                <a href="login.php" class="login-btn">Вход</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<script>
const userBtn = document.querySelector('.user-btn');
const userDropdown = document.querySelector('.user-dropdown');

if(userBtn && userDropdown) {
    let isHovering = false;

    const showDropdown = () => userDropdown.style.display = 'block';
    const hideDropdown = () => userDropdown.style.display = 'none';

    userBtn.addEventListener('mouseenter', () => { isHovering = true; showDropdown(); });
    userBtn.addEventListener('mouseleave', () => { 
        isHovering = false; 
        setTimeout(() => { if(!isHovering) hideDropdown(); }, 100);
    });

    userDropdown.addEventListener('mouseenter', () => { isHovering = true; });
    userDropdown.addEventListener('mouseleave', () => { 
        isHovering = false; 
        setTimeout(() => { if(!isHovering) hideDropdown(); }, 100);
    });
}
</script>
