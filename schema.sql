-- TraceText — Assignment Similarity Intelligence System
-- Import in phpMyAdmin, or: mysql -u root -p < schema.sql

CREATE DATABASE IF NOT EXISTS plagiarism_checker;
USE plagiarism_checker;

DROP TABLE IF EXISTS similarity_results;
DROP TABLE IF EXISTS submissions;
DROP TABLE IF EXISTS assignments;
DROP TABLE IF EXISTS teachers;
DROP TABLE IF EXISTS students;

CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    roll_no VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    deadline DATETIME NOT NULL,
    threshold INT NOT NULL DEFAULT 40,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    assignment_id INT NOT NULL,
    submission_text MEDIUMTEXT NOT NULL,
    original_file VARCHAR(255),
    stored_file VARCHAR(255),
    submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_student_assignment (student_id, assignment_id)
);

-- Multi-signal similarity fingerprint per pair
CREATE TABLE similarity_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    submission1_id INT NOT NULL,
    submission2_id INT NOT NULL,
    keyword_score DECIMAL(5,2) NOT NULL DEFAULT 0,
    phrase_score DECIMAL(5,2) NOT NULL DEFAULT 0,
    sentence_score DECIMAL(5,2) NOT NULL DEFAULT 0,
    structural_score DECIMAL(5,2) NOT NULL DEFAULT 0,
    final_score DECIMAL(5,2) NOT NULL DEFAULT 0,
    flagged TINYINT(1) DEFAULT 0,
    checked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (submission1_id) REFERENCES submissions(id) ON DELETE CASCADE,
    FOREIGN KEY (submission2_id) REFERENCES submissions(id) ON DELETE CASCADE
);

-- Seed data so the demo has something to click on immediately
INSERT INTO teachers (name, email, password_hash) VALUES
('Demo Teacher', 'teacher@tracetext.local', '$2y$10$S6rc.D8jj.7Ozu8auP4V3.0leCNTJuvbYihy3lM25VPesfgu7i9Fi');

INSERT INTO students (name, roll_no, password_hash) VALUES
('Aditi Sharma', 'R101', '$2y$10$0u/oXKjqvCAOzRzMU3fYsuazz2xB4dWruNq79MqN9Aznp/cznnuuy'),
('Rohan Verma', 'R102', '$2y$10$0u/oXKjqvCAOzRzMU3fYsuazz2xB4dWruNq79MqN9Aznp/cznnuuy'),
('Kavya Menon', 'R103', '$2y$10$0u/oXKjqvCAOzRzMU3fYsuazz2xB4dWruNq79MqN9Aznp/cznnuuy'),
('Sam Fernandes', 'R104', '$2y$10$0u/oXKjqvCAOzRzMU3fYsuazz2xB4dWruNq79MqN9Aznp/cznnuuy');

INSERT INTO assignments (title, description, deadline, threshold) VALUES
('Essay: Impact of Climate Change', 'Write a 200-300 word essay discussing the causes and effects of climate change, and one possible solution.', '2026-07-31 23:59:00', 40);

INSERT INTO submissions (student_id, assignment_id, submission_text) VALUES
(1, 1, 'Climate change is one of the biggest challenges facing the world today. Rising temperatures, melting ice caps, and extreme weather events are direct consequences of human activity, especially the burning of fossil fuels. Governments must act quickly to reduce emissions before the damage becomes irreversible.'),
(2, 1, 'Climate change is one of the biggest challenges facing the world today. Rising global temperatures, melting glaciers, and extreme weather are direct results of human activity, particularly the burning of fossil fuels. Governments need to act quickly to cut emissions before the damage becomes permanent.'),
(3, 1, 'The economy of a nation depends heavily on agriculture, industry, and services. A balanced growth across these sectors ensures long term prosperity and reduces unemployment across regions. Investment in infrastructure is a key driver of this balance.');
