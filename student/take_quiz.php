<?php
/**
 * student/take_quiz.php
 * --------------------
 * The quiz-taking page: shows all questions, a countdown timer,
 * and a submit button. The timer is only visual; the server enforces
 * the real time limit in submit_quiz.php.
 *
 * GET ?attempt_id=N
 */
require_once __DIR__ . '/../config/app.php';
requireStudentAccess();

$pageTitle = 'Take Quiz';
$activePage = 'quizzes';
$extraScripts = ['/quizmaster/assets/js/quiz.js'];

$userId = currentUserId();

// --- Validate the attempt id ----------------------------------------------
$attemptId = isset($_GET['attempt_id']) ? (int) $_GET['attempt_id'] : 0;
if ($attemptId <= 0) {
    setFlashMessage('Invalid attempt.', 'error');
    redirect('/quizmaster/student/quiz_list.php');
}

// Load the attempt and make sure it belongs to THIS student.
$stmt = db()->prepare('SELECT * FROM quiz_attempts WHERE id = ?');
$stmt->execute([$attemptId]);
$attempt = $stmt->fetch();

if (!$attempt || (int) $attempt['user_id'] !== $userId) {
    setFlashMessage('Attempt not found or you do not have access.', 'error');
    redirect('/quizmaster/student/quiz_list.php');
}

// Prevent access after submission or expiry.
if ($attempt['status'] !== 'in_progress') {
    setFlashMessage('This attempt has already been submitted.', 'warning');
    redirect('/quizmaster/student/result.php?attempt_id=' . $attemptId);
}

$quiz = getQuizById((int) $attempt['quiz_id']);
if (!$quiz) {
    setFlashMessage('Quiz not found.', 'error');
    redirect('/quizmaster/student/quiz_list.php');
}

// --- Server-side time check ----------------------------------------------
// If the time limit has already passed, send the student to submit.
$startedTs  = strtotime($attempt['started_at']);
$durationSec = (int) $quiz['duration_minutes'] * 60;
$elapsed    = time() - $startedTs;
$remaining  = $durationSec - $elapsed;

if ($remaining <= 0) {
    // Time already expired; redirect to submission which will score it.
    redirect('/quizmaster/student/submit_quiz.php?attempt_id=' . $attemptId);
}

// --- Load questions ------------------------------------------------------
$stmt = db()->prepare('SELECT * FROM questions WHERE quiz_id = ? ORDER BY id');
$stmt->execute([(int) $attempt['quiz_id']]);
$questions = $stmt->fetchAll();

if (empty($questions)) {
    setFlashMessage('This quiz has no questions.', 'warning');
    redirect('/quizmaster/student/quiz_list.php');
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="quiz-take">
    <div class="quiz-take-header">
        <div>
            <h1><?= escape(localizedText($quiz['title_en'], $quiz['title_bn'])) ?></h1>
            <p class="text-muted"><?= count($questions) ?> questions &middot; <?= (int) $quiz['duration_minutes'] ?> minutes</p>
        </div>
        <div class="timer-box">
            <span class="timer-label">Time Left</span>
            <span class="timer-value" id="quizTimer" data-seconds="<?php echo $quiz['duration_minutes'] * 60; ?>">00:00</span>

        </div>
    </div>

    <div class="progress-bar-wrap mt-3">
        <div class="progress-bar"><div class="progress-fill" id="quizProgress" style="width:0%"></div></div>
    </div>

    <form id="quizForm" action="/quizmaster/student/submit_quiz.php?attempt_id=<?= $attemptId ?>" method="POST">
        <?= csrfField() ?>
        <input type="hidden" name="attempt_id" value="<?= $attemptId ?>">

        <ol class="question-list">
            <?php foreach ($questions as $i => $q): ?>
                <li class="question-item" id="q<?= (int) $q['id'] ?>">
                    <p class="question-text">
                        <span class="question-number"><?= $i + 1 ?>.</span>
                        <?= escape(localizedText($q['question_en'], $q['question_bn'])) ?>
                    </p>
                    <div class="options">
                        <?php foreach (['A', 'B', 'C', 'D'] as $opt): ?>
                            <?php
                                $optEn = $q['option_' . strtolower($opt) . '_en'];
                                $optBn = $q['option_' . strtolower($opt) . '_bn'];
                            ?>
                            <label class="option-label">
                                <input type="radio" name="answers[<?= (int) $q['id'] ?>]" value="<?= $opt ?>"
                                       class="quiz-radio" data-qid="<?= (int) $q['id'] ?>">
                                <span class="option-letter"><?= $opt ?></span>
                                <span class="option-text"><?= escape(localizedText($optEn, $optBn)) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>

        <div class="quiz-submit-bar">
            <span class="answered-count"><span id="answeredCount">0</span> of <?= count($questions) ?> answered</span>
            <button type="submit" class="btn btn-success" id="submitQuizBtn">Submit Quiz</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
