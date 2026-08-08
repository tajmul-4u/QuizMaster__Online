<?php
/**
 * admin/question_delete.php
 * -------------------------
 * Deletes a question and recalculates the quiz total_marks.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$quizId = isset($_GET['quiz_id']) ? (int) $_GET['quiz_id'] : 0;
$questionId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($quizId <= 0 || $questionId <= 0) {
    setFlashMessage('Invalid request.', 'error');
    redirect('/quizmaster/admin/quizzes.php');
}

try {
    $stmt = db()->prepare('DELETE FROM questions WHERE id = ? AND quiz_id = ?');
    $stmt->execute([$questionId, $quizId]);
    recalcQuizTotalMarks($quizId);
    setFlashMessage('Question deleted.', 'success');
} catch (PDOException $e) {
    error_log('Question delete: ' . $e->getMessage());
    setFlashMessage('Could not delete the question.', 'error');
}

redirect('/quizmaster/admin/questions.php?quiz_id=' . $quizId);
