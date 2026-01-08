<?php
namespace Models;

class Nutrition {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function getUserNutritionPlan($userId) {
        $sql = "SELECT * FROM nutrition 
                WHERE user_id = :user_id 
                ORDER BY 
                    FIELD(day_of_week, 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье'),
                    scheduled_time";
        
        return $this->db->fetchAll($sql, [':user_id' => $userId]);
    }
    
    public function logMeal($userId, $mealData) {
        $sql = "INSERT INTO nutrition (user_id, day_of_week, meal_type, meal_name, calories, protein, carbs, fats, is_eaten, eaten_at) 
                VALUES (:user_id, :day, :type, :name, :calories, :protein, :carbs, :fats, 1, NOW())";
        
        return $this->db->query($sql, [
            ':user_id' => $userId,
            ':day' => $mealData['day'] ?? date('l'),
            ':type' => $mealData['type'],
            ':name' => $mealData['name'],
            ':calories' => $mealData['calories'] ?? 0,
            ':protein' => $mealData['protein'] ?? 0,
            ':carbs' => $mealData['carbs'] ?? 0,
            ':fats' => $mealData['fats'] ?? 0
        ]);
    }
    
    public function getTodayNutritionStats($userId) {
        $today = date('Y-m-d');
        $dayOfWeek = $this->getRussianDayOfWeek(date('N'));
        
        $sql = "SELECT 
                    COUNT(*) as total_meals,
                    SUM(CASE WHEN is_eaten = 1 THEN 1 ELSE 0 END) as eaten_meals,
                    SUM(calories) as total_calories,
                    SUM(protein) as total_protein,
                    SUM(carbs) as total_carbs,
                    SUM(fats) as total_fats
                FROM nutrition 
                WHERE user_id = :user_id 
                AND day_of_week = :day";
        
        return $this->db->fetch($sql, [
            ':user_id' => $userId,
            ':day' => $dayOfWeek
        ]);
    }
    
    public function getWeeklyCalories($userId) {
        $sql = "SELECT 
                    DATE(eaten_at) as date,
                    SUM(calories) as daily_calories
                FROM nutrition 
                WHERE user_id = :user_id 
                AND is_eaten = 1
                AND eaten_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                GROUP BY DATE(eaten_at)
                ORDER BY date";
        
        return $this->db->fetchAll($sql, [':user_id' => $userId]);
    }
    
    public function updateMeal($mealId, $userId, $data) {
        $fields = [];
        $params = [':id' => $mealId, ':user_id' => $userId];
        
        foreach (['meal_name', 'calories', 'protein', 'carbs', 'fats', 'scheduled_time'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $sql = "UPDATE nutrition SET " . implode(', ', $fields) . 
               " WHERE id = :id AND user_id = :user_id";
        
        return $this->db->query($sql, $params);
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