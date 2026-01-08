CREATE DATABASE fitness_tracker;
USE fitness_tracker;

-- Пользователи
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    telegram_id BIGINT UNIQUE,
    username VARCHAR(100),
    first_name VARCHAR(100),
    last_name VARCHAR(100),
    weight DECIMAL(5,2),
    height INT,
    age INT,
    goal VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Тренировки
CREATE TABLE workouts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    day_of_week VARCHAR(20),
    workout_type VARCHAR(100),
    exercises TEXT,
    duration INT,
    scheduled_time TIME,
    is_completed BOOLEAN DEFAULT FALSE,
    completed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Питание
CREATE TABLE nutrition (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    day_of_week VARCHAR(20),
    meal_type VARCHAR(50),
    meal_name VARCHAR(255),
    calories INT,
    protein DECIMAL(5,2),
    carbs DECIMAL(5,2),
    fats DECIMAL(5,2),
    scheduled_time TIME,
    is_eaten BOOLEAN DEFAULT FALSE,
    eaten_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Напоминания
CREATE TABLE reminders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    reminder_type ENUM('workout', 'nutrition', 'water', 'sleep'),
    message TEXT,
    scheduled_time TIME,
    is_active BOOLEAN DEFAULT TRUE,
    days_of_week VARCHAR(50) DEFAULT '1,2,3,4,5,6,7', -- 1=ПН, 7=ВС
    last_sent TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Прогресс
CREATE TABLE progress (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    date DATE,
    weight DECIMAL(5,2),
    calories_consumed INT,
    calories_burned INT,
    water_intake INT, -- в мл
    sleep_hours DECIMAL(3,1),
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);