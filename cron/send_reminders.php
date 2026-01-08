<?php
require_once __DIR__ . '/../config/telegram.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/TelegramBot.php';
require_once __DIR__ . '/../models/Reminder.php';

// Устанавливаем часовой пояс
date_default_timezone_set('Europe/Moscow');

$bot = new Core\TelegramBot(BOT_TOKEN);
$db = new Core\Database();
$reminderModel = new Models\Reminder($db);

// Получаем текущее время
$currentTime = date('H:i');
$currentDayOfWeek = date('N'); // 1-7, где 1=ПН

// Получаем все активные напоминания на это время
$reminders = $reminderModel->getRemindersForTime($currentTime, $currentDayOfWeek);

foreach ($reminders as $reminder) {
    // Проверяем, не отправляли ли уже сегодня
    $lastSent = strtotime($reminder['last_sent'] ?? '2000-01-01');
    $today = strtotime('today');
    
    if ($lastSent < $today) {
        // Отправляем напоминание
        $bot->sendReminder(
            $reminder['telegram_id'],
            $reminder['reminder_type'],
            $reminder['message']
        );
        
        // Обновляем время отправки
        $reminderModel->updateLastSent($reminder['id']);
        
        // Пауза между отправками
        sleep(1);
    }
}

// Логируем выполнение
file_put_contents(__DIR__ . '/reminder_log.txt', 
    date('Y-m-d H:i:s') . " - Отправлено " . count($reminders) . " напоминаний\n", 
    FILE_APPEND
);

echo "Напоминания отправлены: " . count($reminders);
?>