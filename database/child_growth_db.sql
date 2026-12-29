-- Neo Care: Child Growth, Development and Nutrition Monitoring System
-- Database schema (MySQL / MariaDB)
-- Structure follows the diagrams in docs/.

CREATE DATABASE IF NOT EXISTS child_growth_db;
USE child_growth_db;

CREATE TABLE web_user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    role ENUM('parent', 'doctor') NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE child (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    middle_name VARCHAR(50),
    last_name VARCHAR(50) NOT NULL,
    gender ENUM('male', 'female', 'other') NOT NULL,
    date_of_birth DATE NOT NULL,
    parent_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES web_user(id) ON DELETE CASCADE,
    INDEX idx_child_parent_id (parent_id)
);

CREATE TABLE consultation (
    id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT NOT NULL,
    doctor_id INT NOT NULL,
    consultation_date DATETIME NOT NULL,
    reason TEXT,
    summary TEXT DEFAULT NULL,
    status ENUM('pending','approved','completed','cancelled') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES child(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES web_user(id) ON DELETE CASCADE
);

CREATE TABLE message (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    content TEXT NOT NULL,
    receiver_id INT NOT NULL,
    sender_id INT NOT NULL,
    FOREIGN KEY (receiver_id) REFERENCES web_user(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES web_user(id) ON DELETE CASCADE,
    INDEX idx_message_receiver_id (receiver_id),
    INDEX idx_message_sender_id (sender_id)
);

CREATE TABLE vaccination (
    name VARCHAR(50) PRIMARY KEY,
    dosage VARCHAR(30),
    recommended_age VARCHAR(30) NOT NULL
);

CREATE TABLE recipe (
    name VARCHAR(50) PRIMARY KEY,
    description TEXT NOT NULL,
    recommended_age VARCHAR(30) NOT NULL
);

CREATE TABLE milestone (
    name VARCHAR(100) PRIMARY KEY,
    recommended_age VARCHAR(30) NOT NULL,
    category VARCHAR(50) NOT NULL
);

CREATE TABLE growth_record (
    id INT AUTO_INCREMENT PRIMARY KEY,
    record_date DATE NOT NULL,
    height_cm DECIMAL(5,2) NOT NULL,
    weight_kg DECIMAL(5,2) NOT NULL,
    child_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES child(id) ON DELETE CASCADE,
    INDEX idx_growth_record_child_id (child_id)
);

CREATE TABLE toilet_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_date DATE NOT NULL,
    wet_count INT DEFAULT 0,
    stool_count INT DEFAULT 0,
    notes TEXT,
    child_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES child(id) ON DELETE CASCADE,
    INDEX idx_toilet_log_child_id (child_id)
);

CREATE TABLE symptom_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_date DATE NOT NULL,
    severity ENUM('low', 'medium', 'high') NOT NULL,
    symptom VARCHAR(100) NOT NULL,
    child_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES child(id) ON DELETE CASCADE,
    INDEX idx_symptom_log_child_id (child_id)
);

CREATE TABLE vaccination_record (
    child_id INT NOT NULL,
    vaccination_name VARCHAR(50) NOT NULL,
    status ENUM('Pending', 'Completed', 'Missed'),
    due_date DATE,
    completed_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (child_id, vaccination_name),
    FOREIGN KEY (child_id) REFERENCES child(id) ON DELETE CASCADE,
    FOREIGN KEY (vaccination_name) REFERENCES vaccination(name) ON DELETE RESTRICT
);

CREATE TABLE nutrition_plan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    diet_type VARCHAR(100) NOT NULL,
    age_range VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE milestone_record (
    id INT AUTO_INCREMENT PRIMARY KEY,
    record_date DATE,
    notes TEXT,
    child_id INT NOT NULL,
    milestone_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE (child_id, milestone_name),
    FOREIGN KEY (child_id) REFERENCES child(id) ON DELETE CASCADE,
    FOREIGN KEY (milestone_name) REFERENCES milestone(name) ON DELETE RESTRICT
);

CREATE TABLE gamification_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    log_date DATE NOT NULL,
    points INT DEFAULT 0,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES web_user(id) ON DELETE CASCADE,
    INDEX idx_gamification_log_user_id (user_id)
);

CREATE TABLE assigned_to (
    doctor_id INT NOT NULL,
    child_id INT NOT NULL,
    assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (doctor_id, child_id),
    FOREIGN KEY (doctor_id) REFERENCES web_user(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id) REFERENCES child(id) ON DELETE CASCADE
);

CREATE TABLE consults_with (
    user_id INT NOT NULL,
    doctor_id INT NOT NULL,
    child_id INT NOT NULL,
    PRIMARY KEY (user_id, doctor_id, child_id),
    FOREIGN KEY (user_id) REFERENCES web_user(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES web_user(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id) REFERENCES child(id) ON DELETE CASCADE,
    INDEX idx_consults_with_user_id (user_id),
    INDEX idx_consults_with_doctor_id (doctor_id),
    INDEX idx_consults_with_child_id (child_id)
);

CREATE TABLE rec_includes (
    recipe_name VARCHAR(50) NOT NULL,
    nutrition_plan_id INT NOT NULL,
    PRIMARY KEY (recipe_name, nutrition_plan_id),
    FOREIGN KEY (recipe_name) REFERENCES recipe(name) ON DELETE RESTRICT,
    FOREIGN KEY (nutrition_plan_id) REFERENCES nutrition_plan(id) ON DELETE CASCADE
);

CREATE TABLE child_nutrition (
    child_id INT NOT NULL,
    nutrition_plan_id INT NOT NULL,
    PRIMARY KEY (child_id, nutrition_plan_id),
    FOREIGN KEY (child_id) REFERENCES child(id) ON DELETE CASCADE,
    FOREIGN KEY (nutrition_plan_id) REFERENCES nutrition_plan(id) ON DELETE CASCADE
);
