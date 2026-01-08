<?php
namespace Models;

class Workout {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function getUserWorkouts($userId) {
        $sql = "SELECT * FROM workouts 
                WHERE user_id = :user_id 
                ORDER BY 
                    FIELD(day_of_week, 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье'),
                    scheduled_time";
        
        return $this->db->fetchAll($sql, [':user_id' => $userId]);
    }
    
    public function getWorkoutHistory($userId, $limit = 30) {
        $sql = "SELECT * FROM workouts 
                WHERE user_id = :user_id 
                AND is_completed = 1
                ORDER BY completed_at DESC 
                LIMIT :limit";
        
        return $this->db->fetchAll($sql, [
            ':user_id' => $userId,
            ':limit' => $limit
        ]);
    }
    
    public function logWorkout($userId, $workoutData) {
        $sql = "INSERT INTO workouts (user_id, day_of_week, workout_type, exercises, duration, is_completed, completed_at) 
                VALUES (:user_id, :day, :type, :exercises, :duration, 1, NOW())";
        
        return $this->db->query($sql, [
            ':user_id' => $userId,
            ':day' => $workoutData['day'] ?? date('l'),
            ':type' => $workoutData['type'],
            ':exercises' => $workoutData['exercises'],
            ':duration' => $workoutData['duration']
        ]);
    }
    
    public function getWeeklyStats($userId) {
        $sql = "SELECT 
                    COUNT(*) as total_workouts,
                    SUM(duration) as total_minutes,
                    AVG(duration) as avg_duration
                FROM workouts 
                WHERE user_id = :user_id 
                AND is_completed = 1
                AND completed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        
        return $this->db->fetch($sql, [':user_id' => $userId]);
    }
    
    public function updateWorkoutSchedule($userId, $day, $newTime) {
        $sql = "UPDATE workouts 
                SET scheduled_time = :new_time 
                WHERE user_id = :user_id 
                AND day_of_week = :day";
        
        return $this->db->query($sql, [
            ':new_time' => $newTime,
            ':user_id' => $userId,
            ':day' => $day
        ]);
    }
}
?>