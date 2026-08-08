<?php
/**
 * student/quiz_list.php
 * --------------------
 * Lists all published quizzes that the student can take.
 * Each card shows the quiz title, category, description,
 * question count, duration, pass percentage, and a Start button.
 */
require_once __DIR__ . '/../config/app.php';
requireStudentAccess();

$pageTitle = 'Available Quizzes';
$activePage = 'quizzes';

try {
    $sql =
        'SELECT q.*, c.name_en AS cat_name_en, c.name_bn AS cat_name_bn,
                (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS question_count
         FROM quizzes q
         JOIN categories c ON c.id = q.category_id
         WHERE q.status = ?
         ORDER BY q.id';
    $stmt = db()->prepare($sql);
    $stmt->execute(['published']);
    $quizzes = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Quiz list: ' . $e->getMessage());
    $quizzes = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="section-heading">
        <h1>Available Quizzes</h1>
        <a href="/quizmaster/student/dashboard.php" class="btn btn-outline">&larr; Dashboard</a>
    </div>

    <?php if (empty($quizzes)): ?>
        <div class="empty-state">
            <h3>No quizzes available</h3>
            <p>There are no published quizzes right now. Please check back later.</p>
        </div>
    <?php else: ?>
        <div class="grid grid-2">
            <?php foreach ($quizzes as $quiz): ?>
                <div class="card quiz-card">
                    <div class="flex-between mb-3">
                        <span class="badge badge-info"><?= escape(localizedText($quiz['cat_name_en'], $quiz['cat_name_bn'])) ?></span>
                        <span class="badge badge-muted"><?= (int) $quiz['question_count'] ?> questions</span>
                    </div>
                    <h3><?= escape(localizedText($quiz['title_en'], $quiz['title_bn'])) ?></h3>
                    <p class="text-muted mt-2"><?= escape(localizedText($quiz['description_en'], $quiz['description_bn'])) ?></p>

                    <div class="quiz-meta mt-3">
                        <span><strong>Duration:</strong> <?= (int) $quiz['duration_minutes'] ?> min</span>
                        <span><strong>Pass:</strong> <?= escape($quiz['pass_percentage']) ?>%</span>
                        <span><strong>Marks:</strong> <?= (int) $quiz['total_marks'] ?></span>
                    </div>

                    <div class="mt-4">
                        <a href="/quizmaster/student/quiz_start.php?quiz_id=<?= (int) $quiz['id'] ?>" class="btn btn-primary">Start Quiz</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
