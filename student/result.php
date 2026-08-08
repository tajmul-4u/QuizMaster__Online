<?php
/**
 * student/result.php
 * ------------------
 * Shows a single quiz result: score, percentage, pass/fail,
 * and a full answer review comparing the student's selected option
 * with the correct one for every question.
 *
 * GET ?attempt_id=N
 */
require_once __DIR__ . '/../config/app.php';
requireStudentAccess();

$pageTitle = 'Quiz Result';
$activePage = 'history';
$extraStyles = ['/quizmaster/assets/css/dashboard.css'];

$userId = currentUserId();

// --- Validate the attempt -------------------------------------------------
$attemptId = isset($_GET['attempt_id']) ? (int) $_GET['attempt_id'] : 0;
if ($attemptId <= 0) {
    setFlashMessage('Invalid result.', 'error');
    redirect('/quizmaster/student/result_history.php');
}

// Load the attempt and verify ownership.
$stmt = db()->prepare('SELECT * FROM quiz_attempts WHERE id = ?');
$stmt->execute([$attemptId]);
$attempt = $stmt->fetch();

if (!$attempt || (int) $attempt['user_id'] !== $userId) {
    setFlashMessage('Result not found or you do not have access.', 'error');
    redirect('/quizmaster/student/result_history.php');
}

// Must be submitted or expired to view.
if ($attempt['status'] === 'in_progress') {
    setFlashMessage('This attempt has not been submitted yet.', 'warning');
    redirect('/quizmaster/student/take_quiz.php?attempt_id=' . $attemptId);
}

$quiz = getQuizById((int) $attempt['quiz_id']);
if (!$quiz) {
    setFlashMessage('Quiz not found.', 'error');
    redirect('/quizmaster/student/result_history.php');
}

// --- Load the saved answers with question data ----------------------------
try {
    $sql =
        'SELECT aa.*, q.question_en, q.question_bn,
                q.option_a_en, q.option_a_bn,
                q.option_b_en, q.option_b_bn,
                q.option_c_en, q.option_c_bn,
                q.option_d_en, q.option_d_bn,
                q.correct_option, q.marks, q.explanation_en, q.explanation_bn
         FROM attempt_answers aa
         JOIN questions q ON q.id = aa.question_id
         WHERE aa.attempt_id = ?
         ORDER BY q.id';
    $stmt = db()->prepare($sql);
    $stmt->execute([$attemptId]);
    $answers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Result page answers: ' . $e->getMessage());
    $answers = [];
}

// --- Computed values ------------------------------------------------------
$percentage   = (float) $attempt['percentage'];
$passMark     = (float) $quiz['pass_percentage'];
$passed       = $percentage >= $passMark;
$score        = (int) $attempt['score'];
$totalMarks   = (int) $attempt['total_marks'];
$correctCount = (int) $attempt['correct_answers'];
$wrongCount   = (int) $attempt['wrong_answers'];
$unanswered   = (int) $attempt['unanswered'];

require_once __DIR__ . '/../includes/header.php';
?>

<!-- Result summary banner -->
<div class="result-banner <?= $passed ? 'result-pass' : 'result-fail' ?>">
    <div class="container">
        <div class="result-banner-inner">
            <div class="result-banner-text">
                <h1><?= $passed ? 'Congratulations, you passed!' : 'You did not pass.' ?></h1>
                <p><?= escape(localizedText($quiz['title_en'], $quiz['title_bn'])) ?></p>
            </div>
            <div class="result-banner-score">
                <span class="result-score-value"><?= $percentage ?>%</span>
                <span class="result-score-detail"><?= $score ?> / <?= $totalMarks ?> marks</span>
            </div>
        </div>
        <div class="result-banner-badges">
            <span class="badge <?= $passed ? 'badge-success' : 'badge-error' ?>">
                <?= $passed ? 'Pass' : 'Fail' ?>
            </span>
            <span class="badge badge-muted"><?= $correctCount ?> correct</span>
            <span class="badge badge-muted"><?= $wrongCount ?> wrong</span>
            <span class="badge badge-muted"><?= $unanswered ?> unanswered</span>
            <?php if ($attempt['status'] === 'expired'): ?>
                <span class="badge badge-warning">Time expired</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Stat cards -->
<div class="section">
    <div class="container">
        <div class="stat-grid">
            <div class="stat-card stat-success">
                <div class="stat-value"><?= $correctCount ?></div>
                <div class="stat-label">Correct</div>
            </div>
            <div class="stat-card" style="--error-color: var(--error);">
                <div class="stat-value" style="color: var(--error);"><?= $wrongCount ?></div>
                <div class="stat-label">Wrong</div>
            </div>
            <div class="stat-card stat-warning">
                <div class="stat-value"><?= $unanswered ?></div>
                <div class="stat-label">Unanswered</div>
            </div>
            <div class="stat-card stat-info">
                <div class="stat-value"><?= $percentage ?>%</div>
                <div class="stat-label">Percentage</div>
            </div>
        </div>

        <!-- Answer review -->
        <div class="section-heading mt-5">
            <h2>Answer Review</h2>
            <a href="/quizmaster/student/result_history.php" class="btn btn-outline">Back to History</a>
        </div>

        <?php if (empty($answers)): ?>
            <div class="empty-state">
                <h3>No answers recorded</h3>
                <p>The answer data for this attempt could not be found.</p>
            </div>
        <?php else: ?>
            <ol class="review-list">
                <?php foreach ($answers as $i => $ans): ?>
                    <?php
                        $isCorrect  = (bool) $ans['is_correct'];
                        $selected   = $ans['selected_option'];
                        $correctOpt = $ans['correct_option'];
                        $statusClass = $isCorrect ? 'review-correct' : ($selected === null ? 'review-skipped' : 'review-wrong');
                        $statusLabel = $isCorrect ? 'Correct' : ($selected === null ? 'Skipped' : 'Wrong');
                        $statusBadge = $isCorrect ? 'badge-success' : ($selected === null ? 'badge-muted' : 'badge-error');
                    ?>
                    <li class="review-item <?= $statusClass ?>">
                        <div class="review-header">
                            <span class="question-number"><?= $i + 1 ?></span>
                            <span class="question-text"><?= escape(localizedText($ans['question_en'], $ans['question_bn'])) ?></span>
                            <span class="badge <?= $statusBadge ?>"><?= $statusLabel ?></span>
                        </div>

                        <div class="review-options">
                            <?php foreach (['A', 'B', 'C', 'D'] as $opt):
                                $optEn = $ans['option_' . strtolower($opt) . '_en'];
                                $optBn = $ans['option_' . strtolower($opt) . '_bn'];
                                $isCorrectOpt = ($opt === $correctOpt);
                                $isSelected   = ($opt === $selected);
                            ?>
                                <div class="review-option
                                    <?= $isCorrectOpt ? 'review-option-correct' : '' ?>
                                    <?= ($isSelected && !$isCorrectOpt) ? 'review-option-wrong' : '' ?>
                                    <?= ($isSelected && $isCorrectOpt) ? 'review-option-selected' : '' ?>
                                ">
                                    <span class="option-letter <?= $isCorrectOpt ? 'option-letter-correct' : '' ?>
                                        <?= ($isSelected && !$isCorrectOpt) ? 'option-letter-wrong' : '' ?>
                                    "><?= $opt ?></span>
                                    <span class="option-text"><?= escape(localizedText($optEn, $optBn)) ?></span>
                                    <?php if ($isCorrectOpt): ?>
                                        <span class="option-tag option-tag-correct">Correct Answer</span>
                                    <?php endif; ?>
                                    <?php if ($isSelected && !$isCorrectOpt): ?>
                                        <span class="option-tag option-tag-wrong">Your Answer</span>
                                    <?php elseif ($isSelected && $isCorrectOpt): ?>
                                        <span class="option-tag option-tag-correct">Your Answer</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php
                            $explanation = localizedText($ans['explanation_en'], $ans['explanation_bn']);
                        ?>
                        <?php if ($explanation !== ''): ?>
                            <div class="review-explanation">
                                <strong>Explanation:</strong> <?= escape($explanation) ?>
                            </div>
                        <?php endif; ?>

                        <div class="review-marks">
                            Marks: <?= (int) $ans['marks_obtained'] ?> / <?= (int) $ans['marks'] ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

        <div class="flex gap-3 mt-5">
            <a href="/quizmaster/student/quiz_list.php" class="btn btn-primary">Take Another Quiz</a>
            <a href="/quizmaster/student/dashboard.php" class="btn btn-outline">Back to Dashboard</a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
