<?php
/**
 * student/dashboard.php
 * --------------------
 * Student home page after login.
 * Shows a welcome banner, summary statistics, and recent results.
 */
require_once __DIR__ . '/../config/app.php';
requireStudentAccess();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
$extraStyles = ['/quizmaster/assets/css/dashboard.css'];

$userId = currentUserId();

// --- Statistics -----------------------------------------------------------
try {
    // Total published quizzes available to take.
    $stmt = db()->prepare('SELECT COUNT(*) AS cnt FROM quizzes WHERE status = ?');
    $stmt->execute(['published']);
    $availableQuizzes = (int) $stmt->fetch()['cnt'];

    // Quizzes this student has submitted.
    $stmt = db()->prepare('SELECT COUNT(*) AS cnt FROM quiz_attempts WHERE user_id = ? AND status = ?');
    $stmt->execute([$userId, 'submitted']);
    $completedQuizzes = (int) $stmt->fetch()['cnt'];

    // Average percentage across submitted attempts.
    $stmt = db()->prepare(
        'SELECT AVG(percentage) AS avg_pct FROM quiz_attempts
         WHERE user_id = ? AND status = ?'
    );
    $stmt->execute([$userId, 'submitted']);
    $avg = $stmt->fetch()['avg_pct'];
    $averageScore = $avg !== null ? round((float) $avg, 1) : 0.0;

    // Recent results (latest 5).
    $stmt = db()->prepare(
        'SELECT a.id, a.quiz_id, a.score, a.total_marks, a.percentage,
                a.status, a.submitted_at, q.title_en, q.title_bn
         FROM quiz_attempts a
         JOIN quizzes q ON q.id = a.quiz_id
         WHERE a.user_id = ? AND a.status = ?
         ORDER BY a.submitted_at DESC
         LIMIT 5'
    );
    $stmt->execute([$userId, 'submitted']);
    $recentResults = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Student dashboard: ' . $e->getMessage());
    $availableQuizzes = 0;
    $completedQuizzes = 0;
    $averageScore = 0.0;
    $recentResults = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="welcome-banner">
    <h1>Hello, <?= escape($_SESSION['user']['full_name']) ?>!</h1>
    <p>Here is an overview of your quiz activity.</p>
    <div class="quick-actions">
        <a href="/quizmaster/student/quiz_list.php" class="btn btn-secondary">Browse Quizzes</a>
        <a href="/quizmaster/student/result_history.php" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.6)">Result History</a>
        <a href="/quizmaster/student/profile.php" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,.6)">My Profile</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-value"><?= $availableQuizzes ?></div>
        <div class="stat-label">Available Quizzes</div>
    </div>
    <div class="stat-card stat-success">
        <div class="stat-value"><?= $completedQuizzes ?></div>
        <div class="stat-label">Completed Quizzes</div>
    </div>
    <div class="stat-card stat-info">
        <div class="stat-value"><?= $averageScore ?>%</div>
        <div class="stat-label">Average Score</div>
    </div>
    <div class="stat-card stat-warning">
        <div class="stat-value"><?= count($recentResults) ?></div>
        <div class="stat-label">Recent Results</div>
    </div>
</div>

<section class="section" style="padding-block: var(--space-7);">
    <div class="section-heading">
        <h2>Recent Results</h2>
        <a href="/quizmaster/student/result_history.php">View all &rarr;</a>
    </div>

    <?php if (empty($recentResults)): ?>
        <div class="empty-state">
            <h3>No results yet</h3>
            <p>Take a quiz to see your scores here.</p>
            <a href="/quizmaster/student/quiz_list.php" class="btn btn-primary mt-3">Browse Quizzes</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Quiz</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentResults as $row): ?>
                        <?php $passed = $row['percentage'] >= 40; ?>
                        <tr>
                            <td><?= escape(localizedText($row['title_en'], $row['title_bn'])) ?></td>
                            <td><?= (int) $row['score'] ?> / <?= (int) $row['total_marks'] ?></td>
                            <td><?= escape($row['percentage']) ?>%</td>
                            <td>
                                <?php if ($passed): ?>
                                    <span class="badge badge-success">Pass</span>
                                <?php else: ?>
                                    <span class="badge badge-error">Fail</span>
                                <?php endif; ?>
                            </td>
                            <td><?= escape(formatDate($row['submitted_at'])) ?></td>
                            <td>
                                <a href="/quizmaster/student/result.php?attempt_id=<?= (int) $row['id'] ?>" class="btn-icon">View</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
