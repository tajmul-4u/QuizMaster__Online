<?php
/**
 * config/constants.php
 * --------------------
 * Fixed values used across the whole application.
 * Keeping them here means you change a value in ONE place
 * instead of hunting through many files.
 */

// The name shown in the header and browser tab.
define('APP_NAME', 'QuizMaster');

// A short tagline used on the homepage.
define('APP_TAGLINE', 'Practice quizzes for students');

// Minimum password length when a student registers.
define('PASSWORD_MIN_LENGTH', 8);

// How many rows to show per page in long lists (results, students, etc.).
define('ITEMS_PER_PAGE', 10);

// Supported languages. The first value is the default.
define('SUPPORTED_LANGUAGES', ['en' => 'English', 'bn' => 'Bengali']);
define('DEFAULT_LANGUAGE', 'en');
