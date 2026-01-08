<?php
require_once __DIR__ . '/../config/telegram.php';
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/TelegramBot.php';
require_once __DIR__ . '/../core/User.php';
require_once __DIR__ . '/../models/Reminder.php';

$bot = new Core\TelegramBot(BOT_TOKEN);
$db = new Core\Database();
$userModel = new Core\User($db);
$reminderModel = new Models\Reminder($db);

// Получаем данные от Telegram
$update = json_decode(file_get_contents('php://input'), true);

if (isset($update['message'])) {
    $chatId = $update['message']['chat']['id'];
    $messageText = $update['message']['text'] ?? '';
    $firstName = $update['message']['chat']['first_name'] ?? '';
    
    // Обработка команд
    switch($messageText) {
        case '/start':
            $welcome = "Привет, $firstName! 👋\n\n";
            $welcome .= "Я твой персональный фитнес-помощник!\n";
            $welcome .= "Я буду напоминать тебе о:\n";
            $welcome .= "• 🏋️ Тренировках\n• 🍽️ Приемах пищи\n• 💧 Воде\n• 😴 Сне\n\n";
            $welcome .= "Доступные команды:\n";
            $welcome .= "/setup - Настроить программу\n";
            $welcome .= "/today - Что делать сегодня\n";
            $welcome .= "/progress - Мой прогресс\n";
            $welcome .= "/reminders - Управление напоминаниями\n";
            $welcome .= "/help - Помощь";
            
            // Сохраняем пользователя
            $userModel->registerUser([
                'telegram_id' => $chatId,
                'username' => $update['message']['chat']['username'] ?? '',
                'first_name' => $firstName,
                'last_name' => $update['message']['chat']['last_name'] ?? ''
            ]);
            
            $bot->sendMessage($chatId, $welcome);
            break;
            
        case '/setup':
            $keyboard = [
                'keyboard' => [
                    [['text' => '🏃 Начинающий', 'callback_data' => 'level_beginner']],
                    [['text' => '💪 Продвинутый', 'callback_data' => 'level_intermediate']],
                    [['text' => '🏆 Профи', 'callback_data' => 'level_advanced']]
                ],
                'resize_keyboard' => true,
                'one_time_keyboard' => true
            ];
            
            $bot->sendMessage($chatId, "Выбери свой уровень подготовки:", $keyboard);
            break;
            
        case '/today':
            $today = date('l');
            $russianDays = [
                'Monday' => 'Понедельник',
                'Tuesday' => 'Вторник',
                'Wednesday' => 'Среда',
                'Thursday' => 'Четверг',
                'Friday' => 'Пятница',
                'Saturday' => 'Суббота',
                'Sunday' => 'Воскресенье'
            ];
            
            $day = $russianDays[$today] ?? 'Понедельник';
            $userId = $userModel->getUserIdByTelegramId($chatId);
            
            if ($userId) {
                // Получаем план на сегодня
                $workout = $reminderModel->getTodayWorkout($userId, $day);
                $nutrition = $reminderModel->getTodayNutrition($userId, $day);
                
                $message = "📅 <b>План на сегодня ($day):</b>\n\n";
                
                if ($workout) {
                    $message .= "🏋️ <b>Тренировка в {$workout['scheduled_time']}:</b>\n";
                    $message .= $workout['exercises'] . "\n\n";
                }
                
                if ($nutrition) {
                    $message .= "🍽️ <b>Питание:</b>\n";
                    foreach($nutrition as $meal) {
                        $status = $meal['is_eaten'] ? '✅' : '⏳';
                        $message .= "$status {$meal['meal_type']} в {$meal['scheduled_time']}: {$meal['meal_name']}\n";
                    }
                }
                
                $message .= "\n💧 <b>Вода:</b> 8 стаканов (2 литра)\n";
                $message .= "😴 <b>Сон:</b> 7-8 часов\n";
                $message .= "\nУдачи! Ты сможешь! 💪";
            } else {
                $message = "Сначала пройди настройку командой /setup";
            }
            
            $bot->sendMessage($chatId, $message);
            break;
            
        case '/reminders':
            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '➕ Добавить напоминание', 'callback_data' => 'add_reminder'],
                        ['text' => '📋 Мои напоминания', 'callback_data' => 'list_reminders']
                    ],
                    [
                        ['text' => '🔕 Отключить на сегодня', 'callback_data' => 'disable_today'],
                        ['text' => '⚙️ Настроить время', 'callback_data' => 'set_times']
                    ]
                ]
            ];
            
            $bot->sendMessage($chatId, "Управление напоминаниями:", $keyboard);
            break;
            
        case '/progress':
            $userId = $userModel->getUserIdByTelegramId($chatId);
            
            if ($userId) {
                $progress = $userModel->getUserProgress($userId);
                
                $message = "📊 <b>Твой прогресс:</b>\n\n";
                $message .= "🎯 Цель: {$progress['goal']}\n";
                $message .= "⚖️ Вес: {$progress['current_weight']} кг\n";
                $message .= "📏 Рост: {$progress['height']} см\n";
                $message .= "🎂 Возраст: {$progress['age']}\n\n";
                
                if ($progress['last_week_loss'] > 0) {
                    $message .= "📉 <b>За неделю:</b> -{$progress['last_week_loss']} кг\n";
                }
                
                $message .= "\n🔥 Сегодня сожжено: {$progress['today_calories_burned']} ккал\n";
                $message .= "🍽️ Потреблено: {$progress['today_calories_consumed']} ккал\n";
                $message .= "💧 Выпито воды: {$progress['today_water']} мл\n\n";
                
                $message .= "Продолжай в том же духе! 💪";
            } else {
                $message = "Сначала пройди настройку командой /setup";
            }
            
            $bot->sendMessage($chatId, $message);
            break;
            
        default:
            // Обработка текстовых ответов
            if (strpos($messageText, '🏃 Начинающий') !== false) {
                $userId = $userModel->getUserIdByTelegramId($chatId);
                
                if ($userId) {
                    // Устанавливаем программу для начинающих
                    $userModel->setupProgram($userId, 'beginner', $defaultReminders);
                    
                    $message = "🎉 Отлично! Программа для начинающих настроена!\n\n";
                    $message .= "📅 <b>Расписание на неделю:</b>\n";
                    $message .= "ПН: Силовая + Кардио (18:00)\n";
                    $message .= "ВТ: Кардио (утро/вечер)\n";
                    $message .= "СР: Силовая + Кардио (18:00)\n";
                    $message .= "ЧТ: Активный отдых\n";
                    $message .= "ПТ: Круговая + ВИИТ (18:00)\n";
                    $message .= "СБ: Активное кардио\n";
                    $message .= "ВС: Отдых\n\n";
                    $message .= "🍽️ <b>Питание:</b> 4 приема пищи в день\n";
                    $message .= "💧 <b>Вода:</b> 8 напоминаний в день\n\n";
                    $message .= "Первое напоминание придет завтра утром!";
                    
                    $bot->sendMessage($chatId, $message);
                }
            }
            break;
    }
}

// Обработка callback-запросов (нажатия на кнопки)
if (isset($update['callback_query'])) {
    $callback = $update['callback_query'];
    $chatId = $callback['message']['chat']['id'];
    $data = $callback['data'];
    
    $userId = $userModel->getUserIdByTelegramId($chatId);
    
    switch($data) {
        case 'workout_done':
            // Отмечаем тренировку выполненной
            $reminderModel->markWorkoutDone($userId);
            $bot->sendMessage($chatId, "✅ Отлично! Тренировка отмечена как выполненная!\n\n🔥 Ты сжег примерно 400-600 ккал!");
            break;
            
        case 'water_250':
            // Добавляем выпитую воду
            $userModel->addWaterIntake($userId, 250);
            $bot->sendMessage($chatId, "💧 +250 мл воды добавлено!\nПродолжай в том же духе!");
            break;
            
        case 'meal_eaten':
            // Отмечаем прием пищи
            $reminderModel->markMealEaten($userId);
            $bot->sendMessage($chatId, "✅ Прием пищи отмечен!\nНе забудь записать калории, если нужно.");
            break;
            
        case 'list_reminders':
            // Показываем напоминания пользователя
            $reminders = $reminderModel->getUserReminders($userId);
            
            if (empty($reminders)) {
                $message = "У тебя пока нет активных напоминаний.\nДобавь их командой /setup";
            } else {
                $message = "📋 <b>Твои напоминания:</b>\n\n";
                foreach($reminders as $reminder) {
                    $icon = $this->getReminderIcon($reminder['reminder_type']);
                    $status = $reminder['is_active'] ? '✅' : '🔕';
                    $message .= "$status $icon {$reminder['scheduled_time']} - {$reminder['message']}\n";
                }
            }
            
            $bot->sendMessage($chatId, $message);
            break;
    }
    
    // Ответ на callback
    $bot->request('answerCallbackQuery', [
        'callback_query_id' => $callback['id']
    ]);
}

function getReminderIcon($type) {
    $icons = [
        'workout' => '🏋️',
        'nutrition' => '🍽️',
        'water' => '💧',
        'sleep' => '😴'
    ];
    
    return $icons[$type] ?? '⏰';
}
?>