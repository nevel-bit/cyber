<?php 
echo "<!-- NEW VERSION LOADED -->";
include "includes/db.php";
include "includes/header.php"; 

$stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM tournaments) as total_tournaments,
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM teams) as total_teams,
        (SELECT COUNT(*) FROM matches WHERE lose_team_id > 0) as total_matches
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

$upcoming_query = "
    SELECT tournament_id, tournament_name, tournament_start, tournament_finish
    FROM tournaments
    WHERE tournament_start >= CURDATE()
    ORDER BY tournament_start ASC
    LIMIT 3
";
$upcoming_result = $conn->query($upcoming_query);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Киберспортивные турниры CS2</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .container-home {
            max-width: 1200px !important;
            width: 100% !important;
            padding: 40px 20px !important;
        }
        
        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #1a1d24 0%, #2d2f36 100%);
            padding: 80px 20px;
            text-align: center;
            border-radius: 12px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(0, 255, 195, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 50%, rgba(0, 120, 255, 0.1) 0%, transparent 50%);
            pointer-events: none;
        }
        
        .hero-content {
            position: relative;
            z-index: 1;
        }
        
        .hero h1 {
            font-size: 48px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #00ffc3 0%, #0078ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .hero p {
            font-size: 20px;
            color: #b0b0b0;
            margin-bottom: 30px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .hero-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-primary, .btn-secondary {
            padding: 15px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #00ffc3 0%, #00cc9a 100%);
            color: #1a1d24;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 255, 195, 0.3);
        }
        
        .btn-secondary {
            background: transparent;
            border: 2px solid #00ffc3;
            color: #00ffc3;
        }
        
        .btn-secondary:hover {
            background: rgba(0, 255, 195, 0.1);
            transform: translateY(-2px);
        }
        
        /* Stats Section */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: #2d2f36;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            border: 1px solid #3a3d45;
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            border-color: #00ffc3;
            box-shadow: 0 8px 20px rgba(0, 255, 195, 0.2);
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: 700;
            color: #00ffc3;
            margin-bottom: 10px;
        }
        
        .stat-label {
            font-size: 16px;
            color: #b0b0b0;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        /* Features Section */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .feature-card {
            background: #2d2f36;
            padding: 30px;
            border-radius: 12px;
            border: 1px solid #3a3d45;
            transition: all 0.3s ease;
        }
        
        .feature-card:hover {
            border-color: #00ffc3;
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 40px;
            margin-bottom: 15px;
        }
        
        .feature-card h3 {
            color: #00ffc3;
            margin-bottom: 10px;
            font-size: 20px;
        }
        
        .feature-card p {
            color: #b0b0b0;
            line-height: 1.6;
        }
        
        /* Tournaments Section */
        .tournaments-section {
            margin-bottom: 40px;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }
        
        .section-header h2 {
            font-size: 32px;
            color: #f0f0f0;
        }
        
        .view-all-link {
            color: #00ffc3;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .view-all-link:hover {
            color: #00cc9a;
        }
        
        .tournament-card {
            background: #2d2f36;
            padding: 25px;
            border-radius: 12px;
            border: 1px solid #3a3d45;
            margin-bottom: 15px;
            transition: all 0.3s ease;
        }
        
        .tournament-card:hover {
            border-color: #00ffc3;
            transform: translateX(5px);
        }
        
        .tournament-card h3 {
            color: #f0f0f0;
            margin-bottom: 10px;
            font-size: 22px;
        }
        
        .tournament-dates {
            color: #b0b0b0;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .tournament-dates span {
            color: #00ffc3;
            font-weight: 600;
        }
        
        .no-tournaments {
            text-align: center;
            padding: 40px;
            color: #b0b0b0;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 32px;
            }
            
            .hero p {
                font-size: 16px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .features-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container container-home">
        <div class="hero">
            <div class="hero-content">
                <h1>🎮 Киберспортивные турниры CS2</h1>
                <p>Платформа для организации и проведения киберспортивных турниров</p>
                <div class="hero-buttons">
                    <?php if (isset($_SESSION['nickname'])): ?>
                        <!-- <a href="participants.php" class="btn-primary">Мои турниры</a>
                        <?php if (is_admin()): ?>
                            <a href="admin_tournaments.php" class="btn-secondary">Управление турнирами</a>
                        <?php endif; ?> -->
                    <?php else: ?>
                        <a href="login.php" class="btn-primary">Войти</a>
                        <a href="login.php" class="btn-secondary">Регистрация</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_tournaments']; ?></div>
                <div class="stat-label">Турниров</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                <div class="stat-label">Игроков</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_teams']; ?></div>
                <div class="stat-label">Команд</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_matches']; ?></div>
                <div class="stat-label">Матчей</div>
            </div>
        </div>
        
        <h2 style="text-align: center; margin-bottom: 30px; font-size: 32px;">Возможности платформы</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🏆</div>
                <h3>Турнирные сетки</h3>
                <p>Форматы турниров на любой вкус: одиночное выбывание, двойное выбывание, швейцарская система</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">⚙️</div>
                <h3>Честный подбор противников</h3>
                <p>Испытай себя против сильных оппонентов или опробуй сбалансированный подбор команд</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Продвинутая аналитика</h3>
                <p>Индивидуальная статистика и расчет Impact Rating для оценки полезности игроков</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">⚡</div>
                <h3>Простота использования</h3>
                <p>Быстрая регистрация на турниры и удобный интерфейс</p>
            </div>
        </div>
        
        <!-- Upcoming Tournaments Section -->
        <!-- <div class="tournaments-section">
            <div class="section-header">
                <h2>Ближайшие турниры</h2>
                <a href="participants.php" class="view-all-link">Все турниры →</a>
            </div>
            
            <?php if ($upcoming_result->num_rows > 0): ?>
                <?php while ($tournament = $upcoming_result->fetch_assoc()): ?>
                    <div class="tournament-card">
                        <h3><?php echo htmlspecialchars($tournament['tournament_name']); ?></h3>
                        <div class="tournament-dates">
                            <span>Начало:</span> <?php echo date('d.m.Y', strtotime($tournament['tournament_start'])); ?>
                            &nbsp;&nbsp;|&nbsp;&nbsp;
                            <span>Окончание:</span> <?php echo date('d.m.Y', strtotime($tournament['tournament_finish'])); ?>
                        </div>
                        <a href="participants.php" class="btn-secondary" style="display: inline-block; padding: 10px 20px; font-size: 14px;">
                            Зарегистрироваться
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-tournaments">
                    <p>На данный момент нет запланированных турниров</p>
                    <?php if (is_admin()): ?>
                        <a href="create_tournament.php" class="btn-primary" style="margin-top: 20px;">Создать турнир</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div> -->
    </div>
</body>
</html>
