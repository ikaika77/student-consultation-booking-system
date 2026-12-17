-- 1. Create Database
CREATE DATABASE IF NOT EXISTS consultsync_db;
USE consultsync_db;

-- 2. Create Users Table
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    university_id VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'lecturer') NOT NULL
);

-- 3. Create Consultation Slots Table (Lecturer)
CREATE TABLE IF NOT EXISTS consultation_slots (
    slot_id INT AUTO_INCREMENT PRIMARY KEY,
    lecturer_id INT NOT NULL,
    slot_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    consultation_type ENUM('Face-to-Face', 'Online') NOT NULL,
    location VARCHAR(255) NULL,
    meeting_link VARCHAR(255) NULL,
    status ENUM('available', 'booked') DEFAULT 'available',

    FOREIGN KEY (lecturer_id)
        REFERENCES users(user_id)
        ON DELETE CASCADE
);
