-- FaceAttend database schema (thesis Table 3.6 and Figure 3.8)
-- Run: mysql -u root -P 3307 < database/schema.sql   (drops and recreates the database)

DROP DATABASE IF EXISTS faceattend;
CREATE DATABASE faceattend CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE faceattend;

-- Accounts and roles of administrators, lecturers and students
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(100),
    role          ENUM('admin', 'lecturer', 'student') NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- Student number, name and email, linked to the login account
CREATE TABLE students (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNIQUE,
    student_no VARCHAR(20)  NOT NULL UNIQUE,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE = InnoDB;

CREATE TABLE courses (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20)  NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL
) ENGINE = InnoDB;

-- Each class of a course and the lecturer who teaches it
CREATE TABLE classes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    course_id   INT NOT NULL,
    name        VARCHAR(50) NOT NULL,
    lecturer_id INT NOT NULL,
    UNIQUE (course_id, name),
    FOREIGN KEY (course_id)   REFERENCES courses (id),
    FOREIGN KEY (lecturer_id) REFERENCES users (id)
) ENGINE = InnoDB;

CREATE TABLE enrolments (
    class_id   INT NOT NULL,
    student_id INT NOT NULL,
    PRIMARY KEY (class_id, student_id),
    FOREIGN KEY (class_id)   REFERENCES classes (id)  ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE
) ENGINE = InnoDB;

-- One attendance session of a class
CREATE TABLE sessions (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    class_id     INT  NOT NULL,
    session_date DATE NOT NULL,
    start_time   TIME NOT NULL,
    late_time    TIME NOT NULL,
    status       ENUM('open', 'closed') NOT NULL DEFAULT 'open',
    closed_at    DATETIME,
    FOREIGN KEY (class_id) REFERENCES classes (id),
    INDEX (class_id, status, session_date)
) ENGINE = InnoDB;

-- Status of each student in each session.
-- method: face = recognised by camera, manual = changed by lecturer,
--         system = marked Absent when the session was closed
CREATE TABLE attendance (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    session_id  INT NOT NULL,
    student_id  INT NOT NULL,
    status      ENUM('Present', 'Late', 'Absent', 'Excused') NOT NULL,
    method      ENUM('face', 'manual', 'system') NOT NULL,
    recorded_at DATETIME,
    remark      VARCHAR(255),
    UNIQUE (session_id, student_id),   -- one record per student per session (FR09)
    FOREIGN KEY (session_id) REFERENCES sessions (id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE
) ENGINE = InnoDB;

-- Absence alerts (three Absent in a row). The lecturer comes from the class.
CREATE TABLE alerts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    class_id   INT NOT NULL,
    is_read    BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE,
    FOREIGN KEY (class_id)   REFERENCES classes (id)  ON DELETE CASCADE,
    INDEX (class_id, is_read)
) ENGINE = InnoDB;

-- Number of face images and training date of each student
CREATE TABLE face_data (
    student_id  INT PRIMARY KEY,
    image_count INT NOT NULL DEFAULT 0,
    trained_at  DATETIME,
    FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE
) ENGINE = InnoDB;
