<?php
/**
 * includes/functions.php
 * ----------------------
 * General-purpose helper functions used everywhere in the app.
 * Each function is small and does one job so beginners can read it easily.
 */

/**
 * Redirect the user to another page and stop the script.
 *
 * @param string $path  A relative path like '/quizmaster/login.php'
 *                      or a page name like 'dashboard.php'.
 */
function redirect(string $path): void
{
    // If the path already looks like a full URL, use it as-is.
    if (preg_match('#^https?://#', $path)) {
        header('Location: ' . $path);
    } else {
        header('Location: ' . $path);
    }
    exit;
}

/**
 * Escape a string for safe output in HTML.
 * Prevents XSS by turning <, >, ", ' and & into HTML entities.
 *
 * @param mixed $value
 * @return string
 */
function escape($value): string
{
    // Numbers and nulls do not need escaping; convert to string safely.
    if ($value === null) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Return an "old" form value after a failed submission so the user
 * does not have to retype everything. Works for the last POST request only.
 *
 * @param string $field    The form field name.
 * @param string $default  What to show if there is no old value.
 * @return string
 */
function old(string $field, string $default = ''): string
{
    return escape($_POST[$field] ?? $default);
}

/**
 * Check whether an email address is valid.
 *
 * @param string $email
 * @return bool
 */
function validateEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Calculate a percentage and round it to 2 decimal places.
 * Used for quiz scores.
 *
 * @param int|float $obtained
 * @param int|float $total
 * @return float
 */
function calculatePercentage($obtained, $total): float
{
    if ($total <= 0) {
        return 0.0;
    }
    return round(($obtained / $total) * 100, 2);
}

/**
 * Format a date/time string into a friendlier form.
 *
 * @param string|null $datetime  A value from the database (e.g. "2026-08-07 18:30:00").
 * @param string      $format    The PHP date format to use.
 * @return string
 */
function formatDate(?string $datetime, string $format = 'M j, Y g:i A'): string
{
    if ($datetime === null || $datetime === '') {
        return '';
    }
    $timestamp = strtotime($datetime);
    return $timestamp ? date($format, $timestamp) : '';
}

/**
 * Get the current user's preferred language ('en' or 'bn').
 * Falls back to the default language if not logged in.
 *
 * @return string
 */
function getCurrentLanguage(): string
{
    // A logged-in student may have chosen Bengali in their profile.
    if (isset($_SESSION['user']['preferred_language'])) {
        return $_SESSION['user']['preferred_language'];
    }
    return DEFAULT_LANGUAGE;
}

/**
 * Pick the English or Bengali version of a field based on the
 * current language. If the Bengali field is empty, fall back to
 * English so the user always sees something.
 *
 * @param string|null $enValue
 * @param string|null $bnValue
 * @return string
 */
function localizedText(?string $enValue, ?string $bnValue = null): string
{
    $lang = getCurrentLanguage();
    if ($lang === 'bn' && $bnValue !== null && $bnValue !== '') {
        return $bnValue;
    }
    return $enValue ?? '';
}

/**
 * Fetch a single quiz row by its id.
 * Returns an associative array or null if not found.
 *
 * @param int $quizId
 * @return array|null
 */
function getQuizById(int $quizId): ?array
{
    $stmt = db()->prepare('SELECT * FROM quizzes WHERE id = ?');
    $stmt->execute([$quizId]);
    $quiz = $stmt->fetch();
    return $quiz ?: null;
}

/**
 * Count how many questions a quiz has.
 *
 * @param int $quizId
 * @return int
 */
function getQuestionCount(int $quizId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) AS cnt FROM questions WHERE quiz_id = ?');
    $stmt->execute([$quizId]);
    $row = $stmt->fetch();
    return (int) ($row['cnt'] ?? 0);
}

/**
 * Get a student's in-progress attempt for a quiz, if one exists.
 * Used to prevent starting the same quiz twice at the same time.
 *
 * @param int $userId
 * @param int $quizId
 * @return array|null
 */
function getStudentAttempt(int $userId, int $quizId): ?array
{
    $sql = 'SELECT * FROM quiz_attempts
            WHERE user_id = ? AND quiz_id = ? AND status = ?';
    $stmt = db()->prepare($sql);
    $stmt->execute([$userId, $quizId, 'in_progress']);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Recalculate a quiz's total_marks based on its questions.
 * Call this after adding, editing, or deleting questions.
 *
 * @param int $quizId
 * @return void
 */
function recalcQuizTotalMarks(int $quizId): void
{
    $stmt = db()->prepare('SELECT COALESCE(SUM(marks), 0) AS total FROM questions WHERE quiz_id = ?');
    $stmt->execute([$quizId]);
    $total = (int) $stmt->fetch()['total'];

    $update = db()->prepare('UPDATE quizzes SET total_marks = ? WHERE id = ?');
    $update->execute([$total, $quizId]);
}
