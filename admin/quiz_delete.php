<?php
/**
 * admin/quiz_delete.php
 * ---------------------
 * Deletes a quiz. Questions are cascaded by the foreign key.
 * Also deletes attempts (cascaded) — this loses result history for that quiz.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$quizId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($quizId <= 0) {
    setFlashMessage('Invalid quiz.', 'error');
    redirect('/quizmaster/admin/quizzes.php');
}

try {
    // Check for attempts to warn the admin.
    $stmt = db()->prepare('SELECT COUNT(*) AS cnt FROM quiz_attempts WHERE quiz_id = ?');
    $stmt->execute([$quizId]);
    $attemptCount = (int) $stmt->fetch()['cnt'];

    if ($attemptCount > 0) {
        // Still delete, but warn about the data loss.
        $stmt = db()->prepare('DELETE FROM quizzes WHERE id = ?');
        $stmt->execute([$quizId]);
        setFlashMessage('Quiz deleted. ' . $attemptCount . ' attempt record(s) were also removed.', 'warning');
    } else {
        $stmt = db()->prepare('DELETE FROM quizzes WHERE id = ?');
        $stmt->execute([$quizId]);
        setFlashMessage('Quiz deleted.', 'success');
    }
} catch (PDOException $e) {
    error_log('Quiz delete: ' . $e->getMessage());
    setFlashMessage('Could not delete the quiz.', 'error');
}

redirect('/quizmaster/admin/quizzes.php');
