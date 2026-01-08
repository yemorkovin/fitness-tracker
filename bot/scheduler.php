<?php
namespace Bot;

class Scheduler {
    private $bot;
    private $userModel;
    private $reminderModel;
    
    public function __construct($bot, $userModel, $reminderModel) {
        $this->bot = $bot;
        $this->userModel = $userModel;
        $this->reminderModel = $reminderModel;
    }
    
    public function sendDailySummary($chatId) {
        $userId = $this->userModel->getUserIdByTelegramId($chatId);
        
        if (!$userId) {
            return false;
        }
        
        $progress = $this->userModel->getUserProgress($userId);
        $dayOfWeek = $this->getRussianDayOfWeek(date('N'));
        
        $message = "📋 <b>Итоги дня " . date('d.m.Y') . " ({$dayOfWeek}):</b>\n\n";
        
        // Прогресс по воде
        $waterPercentage = min(100, round(($progress['today_water'] / 2000) * 100));
        $waterBar = $this->generateProgressBar($waterPercentage);
        $message .= "💧 <b>Вода:</b> {$progress['today_water']}/2000 мл\n{$waterBar}\n\n";
        
        // Калории
        $calorieBalance = $progress['today_calories_consumed'] - $progress['today_calories_burned'];
        $message .= "🔥 <b>Сожжено калорий:</b> {$progress['today_calories_burned']}\n";
        $message .= "🍽️ <b>Потреблено калорий:</b> {$progress['today_calories_consumed']}\n";
        $message .= "⚖️ <b>Баланс:</b> {$calorieBalance} ккал\n\n";
        
        // Мотивация
        if ($calorieBalance < -500) {
            $message .= "🎉 Отличный результат! Большой дефицит калорий!\n";
        } elseif ($calorieBalance < 0) {
            $message .= "✅ Хорошо! Вы в дефиците калорий.\n";
        } else {
            $message .= "⚠️ Старайтесь создать дефицит калорий завтра.\n";
        }
        
        if ($waterPercentage >= 100) {
            $message .= "💪 Отлично с водой! Продолжайте в том же духе!\n";
        }
        
        $message .= "\nЗавтра новый день! Вы справитесь! 💫";
        
        $this->bot->sendMessage($chatId, $message);
        return true;
    }
    
    public function sendWeeklyReport($chatId) {
        $userId = $this->userModel->getUserIdByTelegramId($chatId);
        
        if (!$userId) {
            return false;
        }
        
        // Получаем данные за неделю
        $weeklyData = $this->getWeeklyData($userId);
        
        $message = "📈 <b>Еженедельный отчет (" . date('d.m.Y') . "):</b>\n\n";
        
        // Изменение веса
        if ($weeklyData['weight_change'] != 0) {
            $changeText = $weeklyData['weight_change'] > 0 ? 
                "📈 +{$weeklyData['weight_change']} кг" : 
                "📉 " . $weeklyData['weight_change'] . " кг";
            $message .= "⚖️ <b>Изменение веса:</b> {$changeText}\n\n";
        }
        
        // Тренировки
        $message .= "🏋️ <b>Тренировки:</b>\n";
        $message .= "• За неделю: {$weeklyData['workouts_count']} тренировок\n";
        $message .= "• Общее время: {$weeklyData['total_workout_minutes']} минут\n";
        $message .= "• Сожжено калорий: {$weeklyData['calories_burned']}\n\n";
        
        // Средние показатели
        $message .= "📊 <b>Средние показатели в день:</b>\n";
        $message .= "• Калории: " . round($weeklyData['avg_daily_calories']) . " ккал\n";
        $message .= "• Вода: " . round($weeklyData['avg_daily_water']) . " мл\n";
        $message .= "• Время активности: " . round($weeklyData['avg_daily_activity']) . " мин\n\n";
        
        // Рекомендации
        $message .= $this->getWeeklyRecommendations($weeklyData);
        
        $this->bot->sendMessage($chatId, $message);
        return true;
    }
    
    public function sendMotivation($chatId) {
        $motivations = [
            "💪 Каждый шаг приближает тебя к цели!",
            "🔥 Сегодня ты стал(а) лучше, чем вчера!",
            "🚀 Помни, почему ты начал(а)!",
            "🌟 Ты можешь больше, чем думаешь!",
            "🌈 Трудности временны, результат постоянен!",
            "🎯 Не сдавайся! Ты уже на полпути!",
            "✨ Каждая тренировка делает тебя сильнее!",
            "🌱 Маленькие шаги приводят к большим изменениям!"
        ];
        
        $randomMotivation = $motivations[array_rand($motivations)];
        $this->bot->sendMessage($chatId, $randomMotivation);
    }
    
    private function getWeeklyData($userId) {
        // Здесь должна быть логика получения данных за неделю
        // Для примера возвращаем заглушку
        return [
            'weight_change' => -1.5,
            'workouts_count' => 4,
            'total_workout_minutes' => 240,
            'calories_burned' => 2400,
            'avg_daily_calories' => 1800,
            'avg_daily_water' => 1750,
            'avg_daily_activity' => 34
        ];
    }
    
    private function getWeeklyRecommendations($data) {
        $recommendations = [];
        
        if ($data['weight_change'] > 0) {
            $recommendations[] = "• Увеличьте дефицит калорий на 200-300 ккал";
        } elseif ($data['weight_change'] < -2) {
            $recommendations[] = "• Отличный результат! Продолжайте в том же духе";
        }
        
        if ($data['workouts_count'] < 3) {
            $recommendations[] = "• Старайтесь тренироваться минимум 3 раза в неделю";
        }
        
        if ($data['avg_daily_water'] < 1500) {
            $recommendations[] = "• Увеличьте потребление воды до 2 литров в день";
        }
        
        if ($data['avg_daily_activity'] < 30) {
            $recommendations[] = "• Добавьте больше активности в течение дня";
        }
        
        if (empty($recommendations)) {
            return "🎉 Отличная неделя! Вы на правильном пути!";
        }
        
        return "💡 <b>Рекомендации на следующую неделю:</b>\n" . implode("\n", $recommendations);
    }
    
    private function generateProgressBar($percentage, $length = 10) {
        $filled = round(($percentage / 100) * $length);
        $empty = $length - $filled;
        
        $bar = '';
        for ($i = 0; $i < $filled; $i++) {
            $bar .= '▓';
        }
        for ($i = 0; $i < $empty; $i++) {
            $bar .= '░';
        }
        
        return $bar . " {$percentage}%";
    }
    
    private function getRussianDayOfWeek($dayNumber) {
        $days = [
            1 => 'Понедельник',
            2 => 'Вторник',
            3 => 'Среда',
            4 => 'Четверг',
            5 => 'Пятница',
            6 => 'Суббота',
            7 => 'Воскресенье'
        ];
        
        return $days[$dayNumber] ?? 'Понедельник';
    }
}
?>