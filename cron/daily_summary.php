<?php
require_once __DIR__ . '/../config/telegram.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/TelegramBot.php';
require_once __DIR__ . '/../core/User.php';
require_once __DIR__ . '/../bot/scheduler.php';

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
        $scheduler->sendDailySummary($user['telegram_id']);
        $sentCount++;
        sleep(1); // Пауза между отправками
    } catch (\Exception $e) {
        error_log("Ошибка отправки отчета пользователю {$user['telegram_id']}: " . $e->getMessage());
    }
}

// Логируем выполнение
$logMessage = date('Y-m-d H:i:s') . " - Отправлено ежедневных отчетов: $sentCount\n";
file_put_contents(LOG_PATH . 'cron_daily.log', $logMessage, FILE_APPEND);

echo "Отправлено отчетов: $sentCount";
?>