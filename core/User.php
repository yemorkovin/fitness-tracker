<?php
namespace Core;

class User {
    private $db;
    
    public function __construct(Database $db) {
        $this->db = $db;
    }
    
    public function registerUser($userData) {
        $sql = "INSERT INTO users (telegram_id, username, first_name, last_name) 
                VALUES (:telegram_id, :username, :first_name, :last_name)
                ON DUPLICATE KEY UPDATE 
                username = VALUES(username),
                first_name = VALUES(first_name),
                last_name = VALUES(last_name)";
        
        return $this->db->query($sql, [
            ':telegram_id' => $userData['telegram_id'],
            ':username' => $userData['username'],
            ':first_name' => $userData['first_name'],
            ':last_name' => $userData['last_name']
        ]);
    }
    
    public function getUserIdByTelegramId($telegramId) {
        $sql = "SELECT id FROM users WHERE telegram_id = :telegram_id";
        $result = $this->db->fetch($sql, [':telegram_id' => $telegramId]);
        return $result ? $result['id'] : null;
    }
    
    public function updateUserInfo($userId, $data) {
        $fields = [];
        $params = [':id' => $userId];
        
        if (isset($data['weight'])) {
            $fields[] = 'weight = :weight';
            $params[':weight'] = $data['weight'];
        }
        if (isset($data['height'])) {
            $fields[] = 'height = :height';
            $params[':height'] = $data['height'];
        }
        if (isset($data['age'])) {
            $fields[] = 'age = :age';
            $params[':age'] = $data['age'];
        }
        if (isset($data['goal'])) {
            $fields[] = 'goal = :goal';
            $params[':goal'] = $data['goal'];
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        return $this->db->query($sql, $params);
    }
    
    public function setupProgram($userId, $programLevel, $defaultReminders) {
        $this->db->beginTransaction();
        
        try {
            // Устанавливаем цель пользователя
            $this->updateUserInfo($userId, ['goal' => 'Похудение (' . $programLevel . ')']);
            
            // Добавляем стандартные напоминания
            foreach ($defaultReminders as $reminder) {
                $this->addReminder($userId, $reminder);
            }
            
            // Добавляем тренировочную программу
            $this->addWorkoutProgram($userId, $programLevel);
            
            // Добавляем план питания
            $this->addNutritionProgram($userId, $programLevel);
            
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
    
    private function addReminder($userId, $reminderData) {
        $sql = "INSERT INTO reminders (user_id, reminder_type, message, scheduled_time, days_of_week) 
                VALUES (:user_id, :type, :message, :time, :days)";
        
        return $this->db->query($sql, [
            ':user_id' => $userId,
            ':type' => $reminderData['type'],
            ':message' => $reminderData['message'],
            ':time' => $reminderData['time'],
            ':days' => $reminderData['days'] ?? '1,2,3,4,5,6,7'
        ]);
    }
    
    private function addWorkoutProgram($userId, $programLevel) {
        global $workoutPrograms;
        
        if (!isset($workoutPrograms[$programLevel])) {
            return false;
        }
        
        $program = $workoutPrograms[$programLevel];
        
        foreach ($program as $day => $workout) {
            $sql = "INSERT INTO workouts (user_id, day_of_week, workout_type, exercises, scheduled_time) 
                    VALUES (:user_id, :day, :type, :exercises, :time)";
            
            $this->db->query($sql, [
                ':user_id' => $userId,
                ':day' => $day,
                ':type' => $workout['type'],
                ':exercises' => $workout['exercises'],
                ':time' => $workout['time']
            ]);
        }
        
        return true;
    }
    
    private function addNutritionProgram($userId, $programLevel) {
        global $nutritionPrograms;
        
        if (!isset($nutritionPrograms[$programLevel])) {
            return false;
        }
        
        $program = $nutritionPrograms[$programLevel];
        
        foreach ($program as $day => $meals) {
            foreach ($meals as $mealType => $meal) {
                $sql = "INSERT INTO nutrition (user_id, day_of_week, meal_type, meal_name, scheduled_time) 
                        VALUES (:user_id, :day, :meal_type, :meal_name, :time)";
                
                $this->db->query($sql, [
                    ':user_id' => $userId,
                    ':day' => $day,
                    ':meal_type' => $mealType,
                    ':meal_name' => $meal['meal'],
                    ':time' => $meal['time']
                ]);
            }
        }
        
        return true;
    }
    
    public function addWaterIntake($userId, $amount) {
        $today = date('Y-m-d');
        
        // Проверяем, есть ли уже запись на сегодня
        $sql = "SELECT id FROM progress WHERE user_id = :user_id AND date = :date";
        $existing = $this->db->fetch($sql, [
            ':user_id' => $userId,
            ':date' => $today
        ]);
        
        if ($existing) {
            // Обновляем существующую запись
            $sql = "UPDATE progress SET water_intake = water_intake + :amount WHERE id = :id";
            return $this->db->query($sql, [
                ':amount' => $amount,
                ':id' => $existing['id']
            ]);
        } else {
            // Создаем новую запись
            $sql = "INSERT INTO progress (user_id, date, water_intake) 
                    VALUES (:user_id, :date, :amount)";
            return $this->db->query($sql, [
                ':user_id' => $userId,
                ':date' => $today,
                ':amount' => $amount
            ]);
        }
    }
    
    public function getUserProgress($userId) {
        $sql = "SELECT weight, height, age, goal FROM users WHERE id = :id";
        $user = $this->db->fetch($sql, [':id' => $userId]);
        
        if (!$user) {
            return null;
        }
        
        // Получаем сегодняшний прогресс
        $today = date('Y-m-d');
        $sql = "SELECT calories_consumed, calories_burned, water_intake 
                FROM progress 
                WHERE user_id = :user_id AND date = :date";
        $todayProgress = $this->db->fetch($sql, [
            ':user_id' => $userId,
            ':date' => $today
        ]);
        
        // Получаем вес за последнюю неделю
        $sql = "SELECT weight FROM progress 
                WHERE user_id = :user_id 
                AND date >= DATE_SUB(:date, INTERVAL 7 DAY)
                AND weight IS NOT NULL
                ORDER BY date DESC LIMIT 2";
        
        $weightData = $this->db->fetchAll($sql, [
            ':user_id' => $userId,
            ':date' => $today
        ]);
        
        $lastWeekLoss = 0;
        if (count($weightData) >= 2) {
            $lastWeekLoss = $weightData[0]['weight'] - $weightData[1]['weight'];
        }
        
        return [
            'goal' => $user['goal'] ?? 'Не установлена',
            'current_weight' => $user['weight'] ?? 'Не указан',
            'height' => $user['height'] ?? 'Не указан',
            'age' => $user['age'] ?? 'Не указан',
            'last_week_loss' => $lastWeekLoss,
            'today_calories_burned' => $todayProgress['calories_burned'] ?? 0,
            'today_calories_consumed' => $todayProgress['calories_consumed'] ?? 0,
            'today_water' => $todayProgress['water_intake'] ?? 0
        ];
    }
    
    public function logWeight($userId, $weight) {
        $today = date('Y-m-d');
        
        $sql = "INSERT INTO progress (user_id, date, weight) 
                VALUES (:user_id, :date, :weight)
                ON DUPLICATE KEY UPDATE weight = :weight_update";
        
        return $this->db->query($sql, [
            ':user_id' => $userId,
            ':date' => $today,
            ':weight' => $weight,
            ':weight_update' => $weight
        ]);
    }
    
    public function logCalories($userId, $calories, $type = 'consumed') {
        $today = date('Y-m-d');
        
        if ($type === 'consumed') {
            $field = 'calories_consumed';
        } else {
            $field = 'calories_burned';
        }
        
        $sql = "INSERT INTO progress (user_id, date, $field) 
                VALUES (:user_id, :date, :calories)
                ON DUPLICATE KEY UPDATE $field = $field + :calories_update";
        
        return $this->db->query($sql, [
            ':user_id' => $userId,
            ':date' => $today,
            ':calories' => $calories,
            ':calories_update' => $calories
        ]);
    }
}
?>