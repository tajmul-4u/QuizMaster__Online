<?php
/**
 * student/submit_quiz.php
 * ----------------------
 * Scores the quiz on the SERVER, never trusting data sent by the browser.
 *
 * It loads the correct answers from the database, compares them with the
 * student's submitted options, calculates the score inside a transaction,
 * saves the attempt and each answer, and prevents duplicate submission.
 *
 * GET and POST both reach the scoring logic: GET is used when the timer
 * auto-submits (via redirect) or when time has already expired.
 */
require_once __DIR__ . '/../config/app.php';
requireStudentAccess();

$userId = currentUserId();

// --- Validate the attempt -------------------------------------------------
$attemptId = isset($_REQUEST['attempt_id']) ? (int) $_REQUEST['attempt_id'] : 0;
if ($attemptId <= 0) {
    setFlashMessage('Invalid attempt.', 'error');
    redirect('/quizmaster/student/quiz_list.php');
}

$stmt = db()->prepare('SELECT * FROM quiz_attempts WHERE id = ?');
$stmt->execute([$attemptId]);
$attempt = $stmt->fetch();

if (!$attempt || (int) $attempt['user_id'] !== $userId) {
    setFlashMessage('Attempt not found or you do not have access.', 'error');
    redirect('/quizmaster/student/quiz_list.php');
}

// Prevent duplicate submission.
if ($attempt['status'] !== 'in_progress') {
    setFlashMessage('This quiz has already been submitted.', 'warning');
    redirect('/quizmaster/student/result.php?attempt_id=' . $attemptId);
}

$quiz = getQuizById((int) $attempt['quiz_id']);
if (!$quiz) {
    setFlashMessage('Quiz not found.', 'error');
    redirect('/quizmaster/student/quiz_list.php');
}

// --- Server-side time check ----------------------------------------------
// If the time limit has passed, we still score whatever was submitted
// (unanswered questions count as unanswered) but mark as expired.
$startedTs   = strtotime($attempt['started_at']);
$durationSec = (int) $quiz['duration_minutes'] * 60;
$elapsed     = time() - $startedTs;
$expired     = ($elapsed > $durationSec + 5); // 5-second grace

// --- Verify CSRF for POST submissions ------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/student/take_quiz.php?attempt_id=' . $attemptId);
    }
}

// --- Load correct answers from the database ------------------------------
$stmt = db()->prepare('SELECT * FROM questions WHERE quiz_id = ? ORDER BY id');
$stmt->execute([(int) $attempt['quiz_id']]);
$questions = $stmt->fetchAll();

// --- Read submitted answers (from POST) ----------------------------------
$submitted = $_POST['answers'] ?? [];
if (!is_array($submitted)) {
    $submitted = [];
}

// --- Calculate the score --------------------------------------------------
$score          = 0;
$totalMarks     = 0;
$correctCount   = 0;
$wrongCount     = 0;
$unanswered     = 0;
$answerRows     = [];

foreach ($questions as $q) {
    $qid        = (int) $q['id'];
    $selected   = $submitted[$qid] ?? null;
    $qMarks     = (int) $q['marks'];
    $totalMarks += $qMarks;

    // Validate the selected option.
    $validOptions = ['A', 'B', 'C', 'D'];
    if ($selected !== null && in_array($selected, $validOptions, true)) {
        $isCorrect = ($selected === $q['correct_option']);
        $marksObt  = $isCorrect ? $qMarks : 0;
        if ($isCorrect) {
            $correctCount++;
            $score += $qMarks;
        } else {
            $wrongCount++;
        }
    } else {
        $selected   = null;
        $isCorrect  = false;
        $marksObt   = 0;
        $unanswered++;
    }

    $answerRows[] = [
        'question_id'     => $qid,
        'selected_option' => $selected,
        'is_correct'       => $isCorrect ? 1 : 0,
        'marks_obtained'  => $marksObt,
    ];
}

$percentage = calculatePercentage($score, $totalMarks);
$newStatus = $expired ? 'expired' : 'submitted';

// --- Save everything inside a transaction --------------------------------
try {
    $pdo = db();
    $pdo->beginTransaction();

    // Update the attempt record.
    $stmt = $pdo->prepare(
        'UPDATE quiz_attempts
         SET submitted_at = NOW(),
             score = ?,
             total_marks = ?,
             correct_answers = ?,
             wrong_answers = ?,
             unanswered = ?,
             percentage = ?,
             status = ?
         WHERE id = ?'
    );
    $stmt->execute([
        $score, $totalMarks, $correctCount, $wrongCount,
        $unanswered, $percentage, $newStatus, $attemptId
    ]);

    // Save each answer.
    $stmtAns = $pdo->prepare(
        'INSERT INTO attempt_answers
            (attempt_id, question_id, selected_option, is_correct, marks_obtained)
         VALUES (?, ?, ?, ?, ?)'
    );
    foreach ($answerRows as $row) {
        $stmtAns->execute([
            $attemptId,
            $row['question_id'],
            $row['selected_option'],
            $row['is_correct'],
            $row['marks_obtained'],
        ]);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Submit quiz: ' . $e->getMessage());
    setFlashMessage('Could not submit your quiz. Please try again.', 'error');
    redirect('/quizmaster/student/take_quiz.php?attempt_id=' . $attemptId);
}

// --- Go to the result page ------------------------------------------------
setFlashMessage('Your quiz has been submitted.', 'success');
redirect('/quizmaster/student/result.php?attempt_id=' . $attemptId);
