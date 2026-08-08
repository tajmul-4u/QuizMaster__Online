<?php
/**
 * admin/questions.php
 * -------------------
 * Lists all questions for a quiz with add/edit/delete links.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$pageTitle = 'Questions';
$activePage = 'admin-quizzes';
$extraStyles = ['/quizmaster/assets/css/admin.css'];

$quizId = isset($_GET['quiz_id']) ? (int) $_GET['quiz_id'] : 0;
if ($quizId <= 0) {
    setFlashMessage('Invalid quiz.', 'error');
    redirect('/quizmaster/admin/quizzes.php');
}

$quiz = getQuizById($quizId);
if (!$quiz) {
    setFlashMessage('Quiz not found.', 'error');
    redirect('/quizmaster/admin/quizzes.php');
}

try {
    $stmt = db()->prepare('SELECT * FROM questions WHERE quiz_id = ? ORDER BY id');
    $stmt->execute([$quizId]);
    $questions = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Admin questions list: ' . $e->getMessage());
    $questions = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <h3>Management</h3>
        <nav class="admin-nav">
            <a href="/quizmaster/admin/dashboard.php">Dashboard</a>
            <a href="/quizmaster/admin/categories.php">Categories</a>
            <a href="/quizmaster/admin/quizzes.php" class="active">Quizzes</a>
            <a href="/quizmaster/admin/students.php">Students</a>
            <a href="/quizmaster/admin/results.php">Results</a>
        </nav>
    </aside>

    <div class="admin-content">
        <div class="section-heading">
            <div>
                <h1>Questions</h1>
                <p class="text-muted">Quiz: <?= escape($quiz['title_en']) ?> &middot; <?= count($questions) ?> question(s) &middot; Total marks: <?= (int) $quiz['total_marks'] ?></p>
            </div>
            <a href="/quizmaster/admin/question_form.php?quiz_id=<?= $quizId ?>" class="btn btn-primary">+ Add Question</a>
        </div>

        <?php if (empty($questions)): ?>
            <div class="empty-state">
                <h3>No questions yet</h3>
                <p>Add questions to this quiz.</p>
                <a href="/quizmaster/admin/question_form.php?quiz_id=<?= $quizId ?>" class="btn btn-primary mt-3">Add Question</a>
            </div>
        <?php else: ?>
            <div class="question-admin-list">
                <?php foreach ($questions as $i => $q): ?>
                    <div class="card question-admin-card">
                        <div class="question-admin-header">
                            <span class="question-number"><?= $i + 1 ?></span>
                            <span class="question-admin-text"><?= escape(mb_substr($q['question_en'], 0, 120)) ?><?= mb_strlen($q['question_en']) > 120 ? '...' : '' ?></span>
                            <span class="badge badge-muted"><?= (int) $q['marks'] ?> mark(s)</span>
                            <span class="badge badge-success">Answer: <?= escape($q['correct_option']) ?></span>
                        </div>
                        <div class="actions-cell mt-3">
                            <a href="/quizmaster/admin/question_form.php?quiz_id=<?= $quizId ?>&id=<?= (int) $q['id'] ?>" class="btn-icon">Edit</a>
                            <a href="/quizmaster/admin/question_delete.php?quiz_id=<?= $quizId ?>&id=<?= (int) $q['id'] ?>" class="btn-icon danger">Delete</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <a href="/quizmaster/admin/quizzes.php" class="btn btn-outline">&larr; Back to Quizzes</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
