<?php
/**
 * student/result_history.php
 * -------------------------
 * Lists every quiz the student has submitted, newest first.
 * Supports simple pagination (ITEMS_PER_PAGE rows per page).
 */
require_once __DIR__ . '/../config/app.php';
requireStudentAccess();

$pageTitle = 'Result History';
$activePage = 'history';
$extraStyles = ['/quizmaster/assets/css/dashboard.css'];

$userId = currentUserId();

// --- Pagination -----------------------------------------------------------
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

try {
    // Total count for pagination.
    $stmt = db()->prepare(
        'SELECT COUNT(*) AS cnt FROM quiz_attempts
         WHERE user_id = ? AND status IN (?, ?)'
    );
    $stmt->execute([$userId, 'submitted', 'expired']);
    $totalRows = (int) $stmt->fetch()['cnt'];
    $totalPages = max(1, (int) ceil($totalRows / $perPage));

    // Clamp page number.
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // Fetch the rows for this page.
    $sql =
        'SELECT a.id, a.quiz_id, a.score, a.total_marks, a.percentage,
                a.correct_answers, a.wrong_answers, a.unanswered,
                a.status, a.submitted_at,
                q.title_en, q.title_bn, q.pass_percentage,
                c.name_en AS cat_name_en, c.name_bn AS cat_name_bn
         FROM quiz_attempts a
         JOIN quizzes q ON q.id = a.quiz_id
         JOIN categories c ON c.id = q.category_id
         WHERE a.user_id = ? AND a.status IN (?, ?)
         ORDER BY a.submitted_at DESC
         LIMIT ? OFFSET ?';
    $stmt = db()->prepare($sql);
    // PDO bindParam for LIMIT/OFFSET because they need to be integers.
    $stmt->bindValue(1, $userId, PDO::PARAM_INT);
    $stmt->bindValue(2, 'submitted', PDO::PARAM_STR);
    $stmt->bindValue(3, 'expired', PDO::PARAM_STR);
    $stmt->bindValue(4, $perPage, PDO::PARAM_INT);
    $stmt->bindValue(5, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Result history: ' . $e->getMessage());
    $totalRows = 0;
    $totalPages = 1;
    $results = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="section-heading">
        <h1>Result History</h1>
        <a href="/quizmaster/student/dashboard.php" class="btn btn-outline">&larr; Dashboard</a>
    </div>

    <?php if (empty($results)): ?>
        <div class="empty-state">
            <h3>No results yet</h3>
            <p>You have not completed any quizzes. Take a quiz to see your results here.</p>
            <a href="/quizmaster/student/quiz_list.php" class="btn btn-primary mt-3">Browse Quizzes</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Quiz</th>
                        <th>Category</th>
                        <th>Score</th>
                        <th>Percentage</th>
                        <th>Result</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $i => $row):
                        $passed = (float) $row['percentage'] >= (float) $row['pass_percentage'];
                        $rowNum = $offset + $i + 1;
                    ?>
                        <tr>
                            <td><?= $rowNum ?></td>
                            <td><?= escape(localizedText($row['title_en'], $row['title_bn'])) ?></td>
                            <td><?= escape(localizedText($row['cat_name_en'], $row['cat_name_bn'])) ?></td>
                            <td><?= (int) $row['score'] ?> / <?= (int) $row['total_marks'] ?></td>
                            <td><?= escape($row['percentage']) ?>%</td>
                            <td>
                                <?php if ($passed): ?>
                                    <span class="badge badge-success">Pass</span>
                                <?php else: ?>
                                    <span class="badge badge-error">Fail</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'expired'): ?>
                                    <span class="badge badge-warning">Time Expired</span>
                                <?php else: ?>
                                    <span class="badge badge-info">Submitted</span>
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

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination mt-5">
                <?php if ($page > 1): ?>
                    <a href="/quizmaster/student/result_history.php?page=<?= $page - 1 ?>" class="btn btn-outline btn-sm">&laquo; Prev</a>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === $page): ?>
                        <span class="btn btn-primary btn-sm"><?= $p ?></span>
                    <?php else: ?>
                        <a href="/quizmaster/student/result_history.php?page=<?= $p ?>" class="btn btn-outline btn-sm"><?= $p ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="/quizmaster/student/result_history.php?page=<?= $page + 1 ?>" class="btn btn-outline btn-sm">Next &raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
