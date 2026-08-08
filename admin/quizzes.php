<?php
/**
 * admin/quizzes.php
 * -----------------
 * Lists all quizzes with links to manage questions, edit, and delete.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$pageTitle = 'Quizzes';
$activePage = 'admin-quizzes';
$extraStyles = ['/quizmaster/assets/css/admin.css'];

try {
    $sql = 'SELECT q.*, c.name_en AS cat_name_en,
                   (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS question_count
            FROM quizzes q
            JOIN categories c ON c.id = q.category_id
            ORDER BY q.id';
    $stmt = db()->query($sql);
    $quizzes = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Admin quizzes list: ' . $e->getMessage());
    $quizzes = [];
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
            <h1>Quizzes</h1>
            <a href="/quizmaster/admin/quiz_form.php" class="btn btn-primary">+ Add Quiz</a>
        </div>

        <?php if (empty($quizzes)): ?>
            <div class="empty-state">
                <h3>No quizzes yet</h3>
                <p>Create a quiz to add questions to it.</p>
                <a href="/quizmaster/admin/quiz_form.php" class="btn btn-primary mt-3">Add Quiz</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Title</th><th>Category</th><th>Questions</th><th>Duration</th><th>Marks</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quizzes as $q): ?>
                            <tr>
                                <td><?= (int) $q['id'] ?></td>
                                <td><?= escape($q['title_en']) ?></td>
                                <td><?= escape($q['cat_name_en']) ?></td>
                                <td><?= (int) $q['question_count'] ?></td>
                                <td><?= (int) $q['duration_minutes'] ?> min</td>
                                <td><?= (int) $q['total_marks'] ?></td>
                                <td><span class="status-pill <?= escape($q['status']) ?>"><?= escape($q['status']) ?></span></td>
                                <td class="actions-cell">
                                    <a href="/quizmaster/admin/questions.php?quiz_id=<?= (int) $q['id'] ?>" class="btn-icon">Questions</a>
                                    <a href="/quizmaster/admin/quiz_form.php?id=<?= (int) $q['id'] ?>" class="btn-icon">Edit</a>
                                    <a href="/quizmaster/admin/quiz_delete.php?id=<?= (int) $q['id'] ?>" class="btn-icon danger">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
