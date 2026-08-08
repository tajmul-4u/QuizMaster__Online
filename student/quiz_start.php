<?php
/**
 * student/quiz_start.php
 * ---------------------
 * Shows quiz instructions and creates an attempt record when the
 * student confirms. Prevents multiple active attempts for the same quiz.
 *
 * GET  ?quiz_id=N   -> show instructions
 * POST              -> create attempt, redirect to take_quiz.php
 */
require_once __DIR__ . '/../config/app.php';
requireStudentAccess();

$pageTitle = 'Quiz Instructions';
$activePage = 'quizzes';

$userId = currentUserId();

// --- Validate the quiz id from the URL ------------------------------------
$quizId = isset($_GET['quiz_id']) ? (int) $_GET['quiz_id'] : 0;
if ($quizId <= 0) {
    setFlashMessage('Invalid quiz.', 'error');
    redirect('/quizmaster/student/quiz_list.php');
}

$quiz = getQuizById($quizId);
if (!$quiz) {
    setFlashMessage('Quiz not found.', 'error');
    redirect('/quizmaster/student/quiz_list.php');
}

// Only published quizzes can be started.
if ($quiz['status'] !== 'published') {
    setFlashMessage('This quiz is not available.', 'warning');
    redirect('/quizmaster/student/quiz_list.php');
}

// Must have at least one question.
$questionCount = getQuestionCount($quizId);
if ($questionCount === 0) {
    setFlashMessage('This quiz has no questions yet.', 'warning');
    redirect('/quizmaster/student/quiz_list.php');
}

// --- POST: create the attempt ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/student/quiz_start.php?quiz_id=' . $quizId);
    }

    // Prevent multiple in-progress attempts for the same quiz.
    $existing = getStudentAttempt($userId, $quizId);
    if ($existing) {
        // Resume the existing attempt instead of creating a new one.
        redirect('/quizmaster/student/take_quiz.php?attempt_id=' . (int) $existing['id']);
    }

    try {
        $stmt = db()->prepare(
            'INSERT INTO quiz_attempts (user_id, quiz_id, started_at, total_marks, status)
             VALUES (?, ?, NOW(), ?, ?)'
        );
        $stmt->execute([$userId, $quizId, (int) $quiz['total_marks'], 'in_progress']);
        $attemptId = (int) db()->lastInsertId();

        setFlashMessage('Quiz started. Good luck!', 'info');
        redirect('/quizmaster/student/take_quiz.php?attempt_id=' . $attemptId);
    } catch (PDOException $e) {
        error_log('Quiz start: ' . $e->getMessage());
        setFlashMessage('Could not start the quiz. Please try again.', 'error');
        redirect('/quizmaster/student/quiz_start.php?quiz_id=' . $quizId);
    }
}

// --- GET: show instructions -----------------------------------------------
require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="container content-narrow">
        <div class="card">
            <div class="card-header">
                <h1><?= escape(localizedText($quiz['title_en'], $quiz['title_bn'])) ?></h1>
                <p class="text-muted"><?= escape(localizedText($quiz['description_en'], $quiz['description_bn'])) ?></p>
            </div>

            <div class="quiz-instructions">
                <h2>Before you begin</h2>
                <ul class="feature-list mt-3">
                    <li>The quiz has <strong><?= $questionCount ?></strong> questions.</li>
                    <li>You have <strong><?= (int) $quiz['duration_minutes'] ?> minutes</strong> to complete it.</li>
                    <li>Total marks: <strong><?= (int) $quiz['total_marks'] ?></strong>.</li>
                    <li>Pass mark: <strong><?= escape($quiz['pass_percentage']) ?>%</strong>.</li>
                    <li>You may leave questions unanswered.</li>
                    <li>The quiz will auto-submit when the timer reaches zero.</li>
                    <li><strong>Submission is final.</strong> You cannot change answers after submitting.</li>
                </ul>
            </div>

            <form action="/quizmaster/student/quiz_start.php?quiz_id=<?= $quizId ?>" method="POST" class="mt-4">
                <?= csrfField() ?>
                <div class="flex gap-3">
                    <a href="/quizmaster/student/quiz_list.php" class="btn btn-outline">Cancel</a>
                    <button type="submit" class="btn btn-primary">Start Quiz</button>
                </div>
            </form>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
