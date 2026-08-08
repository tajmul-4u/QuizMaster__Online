<?php
/**
 * admin/results.php
 * -----------------
 * Shows all student quiz attempts across the platform, with
 * filters by quiz and student, and pagination.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$pageTitle = 'Results';
$activePage = 'admin-results';
$extraStyles = ['/quizmaster/assets/css/admin.css'];

// --- Filters + pagination -------------------------------------------------
$quizFilter    = isset($_GET['quiz_id']) ? (int) $_GET['quiz_id'] : 0;
$studentFilter = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
$page          = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage       = ITEMS_PER_PAGE;
$offset        = ($page - 1) * $perPage;

try {
    $where = "WHERE a.status IN ('submitted','expired')";
    $params = [];

    if ($quizFilter > 0) {
        $where .= " AND a.quiz_id = ?";
        $params[] = $quizFilter;
    }
    if ($studentFilter > 0) {
        $where .= " AND a.user_id = ?";
        $params[] = $studentFilter;
    }

    // Total count.
    $sql = "SELECT COUNT(*) AS cnt FROM quiz_attempts a {$where}";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $totalRows = (int) $stmt->fetch()['cnt'];
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // Rows.
    $sql = "SELECT a.*, u.full_name, u.email,
                   q.title_en, q.title_bn, q.pass_percentage,
                   c.name_en AS cat_name_en
            FROM quiz_attempts a
            JOIN users u ON u.id = a.user_id
            JOIN quizzes q ON q.id = a.quiz_id
            JOIN categories c ON c.id = q.category_id
            {$where}
            ORDER BY a.submitted_at DESC
            LIMIT ? OFFSET ?";
    $stmt = db()->prepare($sql);
    $idx = 1;
    foreach ($params as $val) {
        $stmt->bindValue($idx++, $val, PDO::PARAM_INT);
    }
    $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($idx++, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll();

    // Load filter dropdowns.
    $quizzes = db()->query('SELECT id, title_en FROM quizzes ORDER BY title_en')->fetchAll();
    $students = db()->query("SELECT id, full_name, email FROM users WHERE role = 'student' ORDER BY full_name")->fetchAll();
} catch (PDOException $e) {
    error_log('Admin results: ' . $e->getMessage());
    $results = [];
    $totalRows = 0;
    $totalPages = 1;
    $quizzes = [];
    $students = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <h3>Management</h3>
        <nav class="admin-nav">
            <a href="/quizmaster/admin/dashboard.php">Dashboard</a>
            <a href="/quizmaster/admin/categories.php">Categories</a>
            <a href="/quizmaster/admin/quizzes.php">Quizzes</a>
            <a href="/quizmaster/admin/students.php">Students</a>
            <a href="/quizmaster/admin/results.php" class="active">Results</a>
        </nav>
    </aside>

    <div class="admin-content">
        <div class="section-heading">
            <h1>All Results</h1>
            <span class="text-muted"><?= $totalRows ?> attempt(s)</span>
        </div>

        <div class="admin-toolbar">
            <form method="GET" action="/quizmaster/admin/results.php" class="filters">
                <select name="quiz_id" class="form-control">
                    <option value="0">All quizzes</option>
                    <?php foreach ($quizzes as $q): ?>
                        <option value="<?= (int) $q['id'] ?>" <?= $quizFilter === (int) $q['id'] ? 'selected' : '' ?>>
                            <?= escape($q['title_en']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="user_id" class="form-control">
                    <option value="0">All students</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?= (int) $s['id'] ?>" <?= $studentFilter === (int) $s['id'] ? 'selected' : '' ?>>
                            <?= escape($s['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <?php if ($quizFilter > 0 || $studentFilter > 0): ?>
                    <a href="/quizmaster/admin/results.php" class="btn btn-outline btn-sm">Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($results)): ?>
            <div class="empty-state">
                <h3>No results found</h3>
                <p>No quiz attempts match your filters, or no quizzes have been taken yet.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>Student</th><th>Quiz</th><th>Category</th><th>Score</th><th>%</th><th>Result</th><th>Status</th><th>Date</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $row):
                            $passed = (float) $row['percentage'] >= (float) $row['pass_percentage'];
                        ?>
                            <tr>
                                <td><?= escape($row['full_name']) ?><br><span class="text-muted text-sm"><?= escape($row['email']) ?></span></td>
                                <td><?= escape(localizedText($row['title_en'], $row['title_bn'])) ?></td>
                                <td><?= escape($row['cat_name_en']) ?></td>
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
                                        <span class="badge badge-warning">Expired</span>
                                    <?php else: ?>
                                        <span class="badge badge-info">Submitted</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= escape(formatDate($row['submitted_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination mt-5">
                    <?php
                        $queryParams = '';
                    if ($quizFilter > 0) { $queryParams .= '&quiz_id=' . $quizFilter; }
                    if ($studentFilter > 0) { $queryParams .= '&user_id=' . $studentFilter; }
                    ?>
                    <?php if ($page > 1): ?>
                        <a href="/quizmaster/admin/results.php?page=<?= $page - 1 ?><?= $queryParams ?>" class="btn btn-outline btn-sm">&laquo; Prev</a>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $page): ?>
                            <span class="btn btn-primary btn-sm"><?= $p ?></span>
                        <?php else: ?>
                            <a href="/quizmaster/admin/results.php?page=<?= $p ?><?= $queryParams ?>" class="btn btn-outline btn-sm"><?= $p ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="/quizmaster/admin/results.php?page=<?= $page + 1 ?><?= $queryParams ?>" class="btn btn-outline btn-sm">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
