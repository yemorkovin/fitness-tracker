<?php
require_once __DIR__ . '/../config/telegram.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/TelegramBot.php';
require_once __DIR__ . '/../core/User.php';
require_once __DIR__ . '/../bot/scheduler.php';

// Отправляем только по воскресеньям
if (date('N') != 7) {
    echo "Сегодня не воскресенье, отчет не отправляется";
    exit;
}

// Устанавливаем часовой пояс
date_default_timezone_set('Europe/Moscow');

$bot = new Core\TelegramBot(BOT_TOKEN);
$db = Core\Database::getInstance();
$userModel = new Core\User($db);
$scheduler = new Bot\Scheduler($bot, $userModel, null);

// Получаем всех активных пользователей
$sql = "SELECT telegram_id FROM users WHERE telegram_id IS NOT NULL";
$users = $db->fetchAll($sql);

$sentCount = 0;
foreach ($users as $user) {
    try {
        $scheduler->sendWeeklyReport($user['telegram_id']);
        $sentCount++;
        sleep(2); // Большая пауза для длинных сообщений
    } catch (\Exception $e) {
        error_log("Ошибка отправки недельного отчета пользователю {$user['telegram_id']}: " . $e->getMessage());
    }
}

// Логируем выполнение
$logMessage = date('Y-m-d H:i:s') . " - Отправлено недельных отчетов: $sentCount\n";
file_put_contents(LOG_PATH . 'cron_weekly.log', $logMessage, FILE_APPEND);

echo "Отправлено недельных отчетов: $sentCount";
?>