<?php
/**
 * admin/dashboard.php
 * -------------------
 * Admin home page: summary statistics and quick links to all
 * management sections.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$pageTitle = 'Admin Dashboard';
$activePage = 'admin-dashboard';
$extraStyles = ['/quizmaster/assets/css/admin.css', '/quizmaster/assets/css/dashboard.css'];

try {
    $stmt = db()->query('SELECT COUNT(*) AS cnt FROM categories');
    $totalCategories = (int) $stmt->fetch()['cnt'];

    $stmt = db()->query('SELECT COUNT(*) AS cnt FROM quizzes');
    $totalQuizzes = (int) $stmt->fetch()['cnt'];

    $stmt = db()->query("SELECT COUNT(*) AS cnt FROM quizzes WHERE status = 'published'");
    $publishedQuizzes = (int) $stmt->fetch()['cnt'];

    $stmt = db()->query("SELECT COUNT(*) AS cnt FROM questions");
    $totalQuestions = (int) $stmt->fetch()['cnt'];

    $stmt = db()->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'student'");
    $totalStudents = (int) $stmt->fetch()['cnt'];

    $stmt = db()->query("SELECT COUNT(*) AS cnt FROM quiz_attempts WHERE status IN ('submitted','expired')");
    $totalAttempts = (int) $stmt->fetch()['cnt'];

    // Average across all attempts.
    $stmt = db()->query("SELECT AVG(percentage) AS avg_pct FROM quiz_attempts WHERE status IN ('submitted','expired')");
    $avg = $stmt->fetch()['avg_pct'];
    $averageScore = $avg !== null ? round((float) $avg, 1) : 0.0;

    // Recent attempts (latest 5).
    $sql = "SELECT a.id, a.score, a.total_marks, a.percentage, a.status, a.submitted_at,
                   u.full_name, q.title_en, q.title_bn
            FROM quiz_attempts a
            JOIN users u ON u.id = a.user_id
            JOIN quizzes q ON q.id = a.quiz_id
            WHERE a.status IN ('submitted','expired')
            ORDER BY a.submitted_at DESC LIMIT 5";
    $stmt = db()->query($sql);
    $recentAttempts = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Admin dashboard: ' . $e->getMessage());
    $totalCategories = $totalQuizzes = $publishedQuizzes = $totalQuestions = 0;
    $totalStudents = $totalAttempts = 0;
    $averageScore = 0.0;
    $recentAttempts = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <h3>Management</h3>
        <nav class="admin-nav">
            <a href="/quizmaster/admin/dashboard.php" class="<?= $activePage === 'admin-dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="/quizmaster/admin/categories.php">Categories</a>
            <a href="/quizmaster/admin/quizzes.php">Quizzes</a>
            <a href="/quizmaster/admin/students.php">Students</a>
            <a href="/quizmaster/admin/results.php">Results</a>
        </nav>
    </aside>

    <div class="admin-content">
        <div class="welcome-banner">
            <h1>Admin Panel</h1>
            <p>Welcome back, <?= escape($_SESSION['user']['full_name']) ?>. Here is an overview of the platform.</p>
        </div>

        <div class="stat-grid">
            <div class="stat-card"><div class="stat-value"><?= $totalCategories ?></div><div class="stat-label">Categories</div></div>
            <div class="stat-card stat-success"><div class="stat-value"><?= $totalQuizzes ?></div><div class="stat-label">Quizzes</div></div>
            <div class="stat-card stat-info"><div class="stat-value"><?= $totalQuestions ?></div><div class="stat-label">Questions</div></div>
            <div class="stat-card stat-warning"><div class="stat-value"><?= $totalStudents ?></div><div class="stat-label">Students</div></div>
            <div class="stat-card"><div class="stat-value"><?= $publishedQuizzes ?></div><div class="stat-label">Published</div></div>
            <div class="stat-card stat-success"><div class="stat-value"><?= $totalAttempts ?></div><div class="stat-label">Attempts</div></div>
            <div class="stat-card stat-info"><div class="stat-value"><?= $averageScore ?>%</div><div class="stat-label">Avg Score</div></div>
        </div>

        <div class="section-heading mt-5">
            <h2>Recent Attempts</h2>
            <a href="/quizmaster/admin/results.php">View all &rarr;</a>
        </div>

        <?php if (empty($recentAttempts)): ?>
            <div class="empty-state">
                <h3>No attempts yet</h3>
                <p>Students have not taken any quizzes yet.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Student</th><th>Quiz</th><th>Score</th><th>%</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAttempts as $row): ?>
                            <tr>
                                <td><?= escape($row['full_name']) ?></td>
                                <td><?= escape(localizedText($row['title_en'], $row['title_bn'])) ?></td>
                                <td><?= (int) $row['score'] ?> / <?= (int) $row['total_marks'] ?></td>
                                <td><?= escape($row['percentage']) ?>%</td>
                                <td>
                                    <?php if ($row['status'] === 'expired'): ?>
                                        <span class="badge badge-warning">Expired</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Submitted</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= escape(formatDate($row['submitted_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
