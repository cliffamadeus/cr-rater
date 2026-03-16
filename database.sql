-- CR Rating Application Database Schema
CREATE DATABASE IF NOT EXISTS cr_rating_app;

USE cr_rating_app;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(255),
    role ENUM('admin', 'manager', 'user') DEFAULT 'user',
    is_verified TINYINT(1) DEFAULT 0,
    verification_token VARCHAR(64),
    email_verification_expires DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Comfort Rooms table
CREATE TABLE IF NOT EXISTS comfort_rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    location_name VARCHAR(255),
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_created_by (created_by)
);

-- Ratings table
CREATE TABLE IF NOT EXISTS ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    comfort_room_id INT NOT NULL,
    user_id INT NOT NULL,
    stars TINYINT NOT NULL CHECK (stars BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_cr (user_id, comfort_room_id),
    FOREIGN KEY (comfort_room_id) REFERENCES comfort_rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_comfort_room (comfort_room_id),
    INDEX idx_user (user_id)
);

-- Activity Logs table
CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    email VARCHAR(255),
    action VARCHAR(50) NOT NULL,
    status ENUM('success', 'failed') DEFAULT 'success',
    ip_address VARCHAR(45),
    user_agent VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_action (action),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample users (password: 'password123')
INSERT INTO users (email, password, role, is_verified, name) VALUES
('admin@example.com', '$2y$10$HNfhClczEWBxcFuJwP53iu2Y75Tba7IEtmX8vX.1tp0dZ5EVt9CbO', 'admin', 1, 'Admin User'),
('manager@example.com', '$2y$10$HNfhClczEWBxcFuJwP53iu2Y75Tba7IEtmX8vX.1tp0dZ5EVt9CbO', 'manager', 1, 'Manager User'),
('user@example.com', '$2y$10$HNfhClczEWBxcFuJwP53iu2Y75Tba7IEtmX8vX.1tp0dZ5EVt9CbO', 'user', 1, 'Regular User');

-- Sample comfort rooms
INSERT INTO comfort_rooms (name, description, location_name, latitude, longitude, created_by) VALUES
('SM Mall CR - Level 1', 'Clean and spacious restroom near the main entrance', 'SM Mall of Asia, Pasay', 14.5354, 120.9832, 2),
('Robinsons Place CR - 3F', 'Well-maintained comfort room beside the food court', 'Robinsons Place Manila', 14.5814, 120.9846, 2),
('Ayala MRT Station CR', 'Public restroom at Ayala MRT station', 'Ayala MRT Station, Makati', 14.5479, 121.0282, 2);

-- Sample ratings
INSERT INTO ratings (comfort_room_id, user_id, stars, comment) VALUES
(1, 3, 4, 'Pretty clean, smells good.'),
(2, 3, 3, 'Average, needs more tissue.'),
(3, 3, 5, 'Excellent! Very clean and well-maintained.');
