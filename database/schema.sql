-- =====================================================================
-- QuizMaster - Database Schema
-- File: database/schema.sql
-- Database: quizMaster
-- Engine:  InnoDB (foreign keys + transactions)
-- Charset: utf8mb4 (full Unicode, supports Bengali + English)
-- =====================================================================
--
-- HOW TO IMPORT THIS FILE
-- -----------------------
-- Option A (phpMyAdmin):
--   1. Open phpMyAdmin (http://localhost/phpmyadmin)
--   2. Click "Import" in the top menu.
--   3. Choose this file (schema.sql) and click "Go".
--
-- Option B (MySQL command line):
--   mysql -u root -p < database/schema.sql
--
-- This file is SAFE to run more than once: it drops and recreates the
-- database every time, so it always starts from a clean state.
-- WARNING: running it will erase any existing quizMaster data.
-- =====================================================================

DROP DATABASE IF EXISTS quizMaster;
CREATE DATABASE quizMaster
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE quizMaster;

-- ---------------------------------------------------------------------
-- Table: users
-- Stores both students and administrators in one table.
-- The "role" column tells them apart.
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    full_name           VARCHAR(100)    NOT NULL,
    email               VARCHAR(150)    NOT NULL,
    password            VARCHAR(255)    NOT NULL,           -- always a hash, never plain text
    role                ENUM('student','admin') NOT NULL DEFAULT 'student',
    status              ENUM('active','blocked') NOT NULL DEFAULT 'active',
    preferred_language  ENUM('en','bn') NOT NULL DEFAULT 'en',
    created_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: categories
-- A category groups related quizzes (for example "Operating Systems").
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    name_en         VARCHAR(100)    NOT NULL,
    name_bn         VARCHAR(100),
    description_en  TEXT,
    description_bn  TEXT,
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: quizzes
-- A quiz belongs to one category and is created by one admin user.
-- ---------------------------------------------------------------------
CREATE TABLE quizzes (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    category_id       INT             NOT NULL,
    title_en          VARCHAR(150)    NOT NULL,
    title_bn          VARCHAR(150),
    description_en    TEXT,
    description_bn   TEXT,
    duration_minutes  INT             NOT NULL,
    pass_percentage   DECIMAL(5,2)    NOT NULL DEFAULT 40.00,
    total_marks        INT            NOT NULL DEFAULT 0,
    status            ENUM('draft','published','closed') NOT NULL DEFAULT 'draft',
    created_by        INT             NOT NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_quizzes_category
        FOREIGN KEY (category_id) REFERENCES categories(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_quizzes_creator
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    KEY idx_quizzes_category (category_id),
    KEY idx_quizzes_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: questions
-- Each question has four options (A,B,C,D) and one correct option.
-- English text is required; Bengali text is optional.
-- ---------------------------------------------------------------------
CREATE TABLE questions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id         INT             NOT NULL,
    question_en     TEXT            NOT NULL,
    question_bn     TEXT,
    option_a_en     VARCHAR(500)    NOT NULL,
    option_a_bn     VARCHAR(500),
    option_b_en     VARCHAR(500)    NOT NULL,
    option_b_bn     VARCHAR(500),
    option_c_en     VARCHAR(500)    NOT NULL,
    option_c_bn     VARCHAR(500),
    option_d_en     VARCHAR(500)    NOT NULL,
    option_d_bn     VARCHAR(500),
    correct_option  ENUM('A','B','C','D') NOT NULL,
    explanation_en  TEXT,
    explanation_bn  TEXT,
    marks           INT             NOT NULL DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_questions_quiz
        FOREIGN KEY (quiz_id) REFERENCES quizzes(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    KEY idx_questions_quiz (quiz_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: quiz_attempts
-- One row each time a student starts a quiz.
-- status = in_progress while taking, submitted after finishing,
-- expired if the time ran out before submission.
-- ---------------------------------------------------------------------
CREATE TABLE quiz_attempts (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT             NOT NULL,
    quiz_id         INT             NOT NULL,
    started_at      DATETIME        NOT NULL,
    submitted_at    DATETIME,
    score           INT             NOT NULL DEFAULT 0,
    total_marks     INT             NOT NULL DEFAULT 0,
    correct_answers INT             NOT NULL DEFAULT 0,
    wrong_answers   INT             NOT NULL DEFAULT 0,
    unanswered      INT             NOT NULL DEFAULT 0,
    percentage      DECIMAL(5,2)    NOT NULL DEFAULT 0.00,
    status          ENUM('in_progress','submitted','expired') NOT NULL DEFAULT 'in_progress',
    CONSTRAINT fk_attempts_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_attempts_quiz
        FOREIGN KEY (quiz_id) REFERENCES quizzes(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    KEY idx_attempts_user (user_id),
    KEY idx_attempts_quiz (quiz_id),
    KEY idx_attempts_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: attempt_answers
-- One row per question answered inside an attempt.
-- selected_option is NULL when the student skipped the question.
-- ---------------------------------------------------------------------
CREATE TABLE attempt_answers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id      INT             NOT NULL,
    question_id     INT             NOT NULL,
    selected_option ENUM('A','B','C','D'),
    is_correct      TINYINT(1)      NOT NULL DEFAULT 0,
    marks_obtained  INT             NOT NULL DEFAULT 0,
    CONSTRAINT fk_answers_attempt
        FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_answers_question
        FOREIGN KEY (question_id) REFERENCES questions(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    KEY idx_answers_attempt (attempt_id),
    KEY idx_answers_question (question_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
