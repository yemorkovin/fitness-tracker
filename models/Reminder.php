<?php
namespace Models;

class Reminder {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function getRemindersForTime($time, $dayOfWeek) {
        $sql = "SELECT r.*, u.telegram_id 
                FROM reminders r
                JOIN users u ON r.user_id = u.id
                WHERE r.scheduled_time = :time
                AND r.is_active = 1
                AND FIND_IN_SET(:day_of_week, r.days_of_week)
                AND (r.last_sent IS NULL OR DATE(r.last_sent) != CURDATE())";
        
        return $this->db->fetchAll($sql, [
            ':time' => $time,
            ':day_of_week' => $dayOfWeek
        ]);
    }
    
    public function updateLastSent($reminderId) {
        $sql = "UPDATE reminders SET last_sent = NOW() WHERE id = :id";
        return $this->db->query($sql, [':id' => $reminderId]);
    }
    
    public function getUserReminders($userId) {
        $sql = "SELECT * FROM reminders 
                WHERE user_id = :user_id 
                ORDER BY scheduled_time, reminder_type";
        
        return $this->db->fetchAll($sql, [':user_id' => $userId]);
    }
    
    public function getTodayWorkout($userId, $day) {
        $sql = "SELECT * FROM workouts 
                WHERE user_id = :user_id 
                AND day_of_week = :day
                LIMIT 1";
        
        return $this->db->fetch($sql, [
            ':user_id' => $userId,
            ':day' => $day
        ]);
    }
    
    public function getTodayNutrition($userId, $day) {
        $sql = "SELECT * FROM nutrition 
                WHERE user_id = :user_id 
                AND day_of_week = :day
                ORDER BY scheduled_time";
        
        return $this->db->fetchAll($sql, [
            ':user_id' => $userId,
            ':day' => $day
        ]);
    }
    
    public function markWorkoutDone($userId) {
        $today = date('Y-m-d');
        $dayOfWeek = $this->getRussianDayOfWeek(date('N'));
        
        $sql = "UPDATE workouts 
                SET is_completed = 1, completed_at = NOW()
                WHERE user_id = :user_id 
                AND day_of_week = :day
                AND is_completed = 0";
        
        return $this->db->query($sql, [
            ':user_id' => $userId,
            ':day' => $dayOfWeek
        ]);
    }
    
    public function markMealEaten($userId) {
        $today = date('Y-m-d');
        $dayOfWeek = $this->getRussianDayOfWeek(date('N'));
        $currentTime = date('H:i:s');
        
        // Находим ближайший прием пищи
        $sql = "SELECT id FROM nutrition 
                WHERE user_id = :user_id 
                AND day_of_week = :day
                AND is_eaten = 0
                AND scheduled_time <= :current_time
                ORDER BY ABS(TIMEDIFF(scheduled_time, :current_time2))
                LIMIT 1";
        
        $meal = $this->db->fetch($sql, [
            ':user_id' => $userId,
            ':day' => $dayOfWeek,
            ':current_time' => $currentTime,
            ':current_time2' => $currentTime
        ]);
        
        if ($meal) {
            $sql = "UPDATE nutrition 
                    SET is_eaten = 1, eaten_at = NOW()
                    WHERE id = :id";
            return $this->db->query($sql, [':id' => $meal['id']]);
        }
        
        return false;
    }
    
    public function addCustomReminder($userId, $data) {
        $sql = "INSERT INTO reminders (user_id, reminder_type, message, scheduled_time, days_of_week) 
                VALUES (:user_id, :type, :message, :time, :days)";
        
        return $this->db->query($sql, [
            ':user_id' => $userId,
            ':type' => $data['type'],
            ':message' => $data['message'],
            ':time' => $data['time'],
            ':days' => $data['days']
        ]);
    }
    
    public function toggleReminder($reminderId, $userId, $active) {
        $sql = "UPDATE reminders 
                SET is_active = :active 
                WHERE id = :id AND user_id = :user_id";
        
        return $this->db->query($sql, [
            ':active' => $active ? 1 : 0,
            ':id' => $reminderId,
            ':user_id' => $userId
        ]);
    }
    
    public function deleteReminder($reminderId, $userId) {
        $sql = "DELETE FROM reminders WHERE id = :id AND user_id = :user_id";
        return $this->db->query($sql, [
            ':id' => $reminderId,
            ':user_id' => $userId
        ]);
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