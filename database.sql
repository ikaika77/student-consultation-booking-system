CREATE DATABASE IF NOT EXISTS consultsync_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE consultsync_db;

CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    university_id VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('student', 'lecturer') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS Students (
    user_id INT NOT NULL PRIMARY KEY,
    matric_no VARCHAR(20) NULL UNIQUE,
    CONSTRAINT fk_students_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS Lecturers (
    user_id INT NOT NULL PRIMARY KEY,
    staff_no VARCHAR(20) NULL UNIQUE,
    department VARCHAR(100) NOT NULL DEFAULT 'School of Computing',
    CONSTRAINT fk_lecturers_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS ConsultationSlots (
    slot_id INT AUTO_INCREMENT PRIMARY KEY,
    lecturer_id INT NOT NULL,
    slot_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    type VARCHAR(20) NOT NULL,
    location VARCHAR(100) NULL,
    meeting_link VARCHAR(255) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Available',
    INDEX idx_lecturer (lecturer_id),
    INDEX idx_slot_date (slot_date),
    CONSTRAINT fk_slots_lecturer FOREIGN KEY (lecturer_id)
        REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS ConsultationRequests (
    request_id INT AUTO_INCREMENT PRIMARY KEY,
    slot_id INT NOT NULL,
    student_id INT NOT NULL,
    topic VARCHAR(150) NULL,
    purpose VARCHAR(255) NOT NULL,
    remarks VARCHAR(255) NULL,
    rejection_reason VARCHAR(255) NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_slot (slot_id),
    INDEX idx_student (student_id),
    INDEX idx_status (status),
    CONSTRAINT fk_requests_slot FOREIGN KEY (slot_id)
        REFERENCES ConsultationSlots(slot_id) ON DELETE CASCADE,
    CONSTRAINT fk_requests_student FOREIGN KEY (student_id)
        REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS Notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    request_id INT NULL,
    message VARCHAR(255) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_read (user_id, is_read),
    CONSTRAINT fk_notif_user FOREIGN KEY (user_id)
        REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_notif_request FOREIGN KEY (request_id)
        REFERENCES ConsultationRequests(request_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;