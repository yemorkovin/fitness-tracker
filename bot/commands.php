<?php
namespace Bot;

class Commands {
    private $bot;
    private $userModel;
    private $reminderModel;
    private $workoutModel;
    private $nutritionModel;
    
    public function __construct($bot, $userModel, $reminderModel, $workoutModel, $nutritionModel) {
        $this->bot = $bot;
        $this->userModel = $userModel;
        $this->reminderModel = $reminderModel;
        $this->workoutModel = $workoutModel;
        $this->nutritionModel = $nutritionModel;
    }
    
    public function handleCommand($chatId, $command, $params = []) {
        switch($command) {
            case 'weight':
                return $this->handleWeightCommand($chatId, $params);
            case 'water':
                return $this->handleWaterCommand($chatId, $params);
            case 'meal':
                return $this->handleMealCommand($chatId, $params);
            case 'workout':
                return $this->handleWorkoutCommand($chatId, $params);
            case 'stats':
                return $this->handleStatsCommand($chatId);
            default:
                return "Неизвестная команда";
        }
    }
    
    private function handleWeightCommand($chatId, $params) {
        $userId = $this->userModel->getUserIdByTelegramId($chatId);
        
        if (!$userId) {
            return "Сначала зарегистрируйтесь командой /start";
        }
        
        if (empty($params)) {
            return "Укажите вес в формате: /weight 75.5";
        }
        
        $weight = floatval($params[0]);
        if ($weight < 30 || $weight > 300) {
            return "Введите корректный вес (30-300 кг)";
        }
        
        $this->userModel->logWeight($userId, $weight);
        
        // Обновляем вес пользователя
        $this->userModel->updateUserInfo($userId, ['weight' => $weight]);
        
        return "✅ Вес {$weight} кг успешно сохранен!";
    }
    
    private function handleWaterCommand($chatId, $params) {
        $userId = $this->userModel->getUserIdByTelegramId($chatId);
        
        if (!$userId) {
            return "Сначала зарегистрируйтесь командой /start";
        }
        
        $amount = 250; // По умолчанию 250 мл
        if (!empty($params)) {
            $amount = intval($params[0]);
        }
        
        $this->userModel->addWaterIntake($userId, $amount);
        
        // Получаем общее количество воды за сегодня
        $progress = $this->userModel->getUserProgress($userId);
        $totalWater = $progress['today_water'] ?? 0;
        
        $message = "💧 +{$amount} мл воды добавлено!\n";
        $message .= "Всего сегодня: {$totalWater} мл\n";
        
        if ($totalWater >= 2000) {
            $message .= "🎉 Поздравляю! Ты выполнил(а) дневную норму воды!";
        } elseif ($totalWater >= 1500) {
            $message .= "Осталось всего " . (2000 - $totalWater) . " мл!";
        } else {
            $message .= "До цели: " . (2000 - $totalWater) . " мл";
        }
        
        return $message;
    }
    
    private function handleMealCommand($chatId, $params) {
        $userId = $this->userModel->getUserIdByTelegramId($chatId);
        
        if (!$userId) {
            return "Сначала зарегистрируйтесь командой /start";
        }
        
        if (empty($params)) {
            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '🍳 Завтрак', 'callback_data' => 'log_meal_breakfast'],
                        ['text' => '🍱 Обед', 'callback_data' => 'log_meal_lunch']
                    ],
                    [
                        ['text' => '🍽️ Ужин', 'callback_data' => 'log_meal_dinner'],
                        ['text' => '🥗 Перекус', 'callback_data' => 'log_meal_snack']
                    ]
                ]
            ];
            
            $this->bot->sendMessage($chatId, "Выберите тип приема пищи:", $keyboard);
            return;
        }
        
        $mealType = $params[0];
        $mealName = implode(' ', array_slice($params, 1));
        
        if (empty($mealName)) {
            return "Укажите что вы съели: /meal обед курица с гречкой";
        }
        
        // Здесь можно добавить парсинг калорий из названия
        $calories = $this->estimateCalories($mealName);
        
        $this->nutritionModel->logMeal($userId, [
            'type' => $mealType,
            'name' => $mealName,
            'calories' => $calories
        ]);
        
        return "✅ Прием пищи '{$mealName}' записан!\nПримерные калории: {$calories}";
    }
    
    private function handleWorkoutCommand($chatId, $params) {
        $userId = $this->userModel->getUserIdByTelegramId($chatId);
        
        if (!$userId) {
            return "Сначала зарегистрируйтесь командой /start";
        }
        
        if (empty($params)) {
            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '🏋️ Силовая', 'callback_data' => 'log_workout_strength'],
                        ['text' => '🏃 Кардио', 'callback_data' => 'log_workout_cardio']
                    ],
                    [
                        ['text' => '🤸 Круговая', 'callback_data' => 'log_workout_circuit'],
                        ['text' => '🧘 Растяжка', 'callback_data' => 'log_workout_stretch']
                    ]
                ]
            ];
            
            $this->bot->sendMessage($chatId, "Выберите тип тренировки:", $keyboard);
            return;
        }
        
        $workoutType = $params[0];
        $duration = isset($params[1]) ? intval($params[1]) : 60;
        
        $caloriesBurned = $this->estimateCaloriesBurned($workoutType, $duration);
        
        $this->workoutModel->logWorkout($userId, [
            'type' => $workoutType,
            'duration' => $duration,
            'exercises' => "Пользовательская тренировка: {$workoutType}"
        ]);
        
        // Логируем сожженные калории
        $this->userModel->logCalories($userId, $caloriesBurned, 'burned');
        
        return "✅ Тренировка '{$workoutType}' записана!\nПродолжительность: {$duration} мин\nСожжено калорий: ~{$caloriesBurned}";
    }
    
    private function handleStatsCommand($chatId) {
        $userId = $this->userModel->getUserIdByTelegramId($chatId);
        
        if (!$userId) {
            return "Сначала зарегистрируйтесь командой /start";
        }
        
        $progress = $this->userModel->getUserProgress($userId);
        $workoutStats = $this->workoutModel->getWeeklyStats($userId);
        $nutritionStats = $this->nutritionModel->getTodayNutritionStats($userId);
        
        $message = "📊 <b>Ваша статистика:</b>\n\n";
        $message .= "🎯 <b>Цель:</b> {$progress['goal']}\n";
        $message .= "⚖️ <b>Вес:</b> {$progress['current_weight']} кг\n";
        
        if ($progress['last_week_loss'] > 0) {
            $message .= "📉 <b>Изменение за неделю:</b> -" . abs($progress['last_week_loss']) . " кг\n";
        }
        
        $message .= "\n🏋️ <b>Тренировки за неделю:</b>\n";
        $message .= "• Всего тренировок: {$workoutStats['total_workouts']}\n";
        $message .= "• Общее время: {$workoutStats['total_minutes']} мин\n";
        $message .= "• Средняя продолжительность: " . round($workoutStats['avg_duration']) . " мин\n";
        
        $message .= "\n🍽️ <b>Питание сегодня:</b>\n";
        $message .= "• Приемов пищи: {$nutritionStats['eaten_meals']}/{$nutritionStats['total_meals']}\n";
        $message .= "• Калории: {$nutritionStats['total_calories']}\n";
        $message .= "• Белки: " . round($nutritionStats['total_protein']) . "г\n";
        
        $message .= "\n💧 <b>Вода сегодня:</b> {$progress['today_water']}/2000 мл\n";
        
        $balance = $progress['today_calories_consumed'] - $progress['today_calories_burned'];
        $message .= "⚖️ <b>Баланс калорий:</b> {$balance} ккал\n";
        
        if ($balance < 0) {
            $message .= "✅ Вы в дефиците калорий!";
        } else {
            $message .= "⚠️ Вы потребляете больше, чем тратите";
        }
        
        return $message;
    }
    
    private function estimateCalories($mealName) {
        // Простая оценка калорийности по ключевым словам
        $keywords = [
            'курица' => 165, 'рыба' => 120, 'говядина' => 250,
            'гречка' => 130, 'рис' => 130, 'овсянка' => 150,
            'салат' => 50, 'овощи' => 80, 'фрукты' => 60,
            'творог' => 120, 'йогурт' => 100, 'кефир' => 80,
            'яйцо' => 70, 'хлеб' => 250, 'сыр' => 350
        ];
        
        $total = 0;
        foreach ($keywords as $word => $calories) {
            if (stripos($mealName, $word) !== false) {
                $total += $calories;
            }
        }
        
        return $total > 0 ? $total : 300; // Значение по умолчанию
    }
    
    private function estimateCaloriesBurned($workoutType, $duration) {
        // Средние значения расхода калорий в час
        $rates = [
            'strength' => 400,    // Силовая
            'cardio' => 600,      // Кардио
            'circuit' => 700,     // Круговая
            'stretch' => 200,     // Растяжка
            'default' => 500
        ];
        
        $rate = $rates[$workoutType] ?? $rates['default'];
        return round(($rate / 60) * $duration);
    }
}
?>