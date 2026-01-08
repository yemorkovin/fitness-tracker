<?php
require_once __DIR__ . '/../config/telegram.php';
require_once __DIR__ . '/../config/database.php';

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Фитнес Трекер - Telegram Bot</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
            color: white;
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        
        .header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .card h2 {
            color: #667eea;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .card h2 i {
            font-size: 1.5rem;
        }
        
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .feature {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            transition: transform 0.3s;
        }
        
        .feature:hover {
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
        }
        
        .feature h3 {
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .bot-link {
            display: inline-block;
            background: #25D366;
            color: white;
            padding: 15px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-size: 1.2rem;
            font-weight: bold;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .bot-link:hover {
            background: #128C7E;
            transform: scale(1.05);
        }
        
        .bot-link i {
            margin-right: 10px;
        }
        
        .command-list {
            list-style: none;
            margin-top: 20px;
        }
        
        .command-list li {
            padding: 10px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
        }
        
        .command {
            font-family: monospace;
            background: #f1f3f4;
            padding: 2px 6px;
            border-radius: 4px;
        }
        
        .description {
            color: #666;
        }
        
        .status {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
        }
        
        .status-online {
            background: #d4edda;
            color: #155724;
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .stat {
            text-align: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: #666;
            margin-top: 5px;
        }
        
        @media (max-width: 600px) {
            .container {
                padding: 15px;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🏋️ Фитнес Трекер Бот</h1>
            <p>Ваш персональный помощник в похудении и тренировках</p>
        </div>
        
        <div class="card">
            <h2>🤖 О боте</h2>
            <p>Этот Telegram бот поможет вам следовать программе тренировок и питания для эффективного похудения. Он будет отправлять напоминания, отслеживать ваш прогресс и мотивировать!</p>
            
            <a href="https://t.me/<?php echo BOT_USERNAME; ?>" class="bot-link" target="_blank">
                <i>🤖</i> Начать использовать бота
            </a>
        </div>
        
        <div class="card">
            <h2>⭐ Основные функции</h2>
            <div class="features">
                <div class="feature">
                    <div class="feature-icon">⏰</div>
                    <h3>Умные напоминания</h3>
                    <p>Напоминания о тренировках, приемах пищи и воде</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">📊</div>
                    <h3>Отслеживание прогресса</h3>
                    <p>Статистика по весу, калориям и тренировкам</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">🍽️</div>
                    <h3>План питания</h3>
                    <p>Готовые программы питания на каждый день</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">🏋️</div>
                    <h3>Тренировки</h3>
                    <p>Программы тренировок для разных уровней</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2>📋 Доступные команды</h2>
            <ul class="command-list">
                <li>
                    <span class="command">/start</span>
                    <span class="description">Начать работу с ботом</span>
                </li>
                <li>
                    <span class="command">/setup</span>
                    <span class="description">Настроить программу</span>
                </li>
                <li>
                    <span class="command">/today</span>
                    <span class="description">План на сегодня</span>
                </li>
                <li>
                    <span class="command">/progress</span>
                    <span class="description">Мой прогресс</span>
                </li>
                <li>
                    <span class="command">/weight [кг]</span>
                    <span class="description">Записать вес</span>
                </li>
                <li>
                    <span class="command">/water [мл]</span>
                    <span class="description">Добавить выпитую воду</span>
                </li>
                <li>
                    <span class="command">/stats</span>
                    <span class="description">Подробная статистика</span>
                </li>
                <li>
                    <span class="command">/help</span>
                    <span class="description">Помощь по командам</span>
                </li>
            </ul>
        </div>
        
        <div class="card">
            <h2>📊 Статистика системы</h2>
            <?php
            try {
                $db = new PDO(
                    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
                    DB_USER,
                    DB_PASS
                );
                
                // Получаем статистику
                $usersCount = $db->query("SELECT COUNT(*) as count FROM users")->fetch()['count'];
                $workoutsCount = $db->query("SELECT COUNT(*) as count FROM workouts WHERE is_completed = 1")->fetch()['count'];
                $remindersSent = $db->query("SELECT COUNT(*) as count FROM reminders WHERE last_sent IS NOT NULL")->fetch()['count'];
                $activeUsers = $db->query("SELECT COUNT(DISTINCT user_id) as count FROM progress WHERE date >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetch()['count'];
                
            } catch (PDOException $e) {
                $usersCount = $workoutsCount = $remindersSent = $activeUsers = 0;
            }
            ?>
            <div class="stats">
                <div class="stat">
                    <div class="stat-number"><?php echo $usersCount; ?></div>
                    <div class="stat-label">Пользователей</div>
                </div>
                <div class="stat">
                    <div class="stat-number"><?php echo $workoutsCount; ?></div>
                    <div class="stat-label">Тренировок</div>
                </div>
                <div class="stat">
                    <div class="stat-number"><?php echo $remindersSent; ?></div>
                    <div class="stat-label">Напоминаний</div>
                </div>
                <div class="stat">
                    <div class="stat-number"><?php echo $activeUsers; ?></div>
                    <div class="stat-label">Активных</div>
                </div>
            </div>
            
            <div style="margin-top: 20px; padding: 15px; background: #d4edda; border-radius: 10px;">
                <span class="status status-online">✅ Система работает</span>
                <p style="margin-top: 10px; color: #155724;">Бот активен и готов к работе. Последнее обновление: <?php echo date('d.m.Y H:i'); ?></p>
            </div>
        </div>
    </div>
</body>
</html>