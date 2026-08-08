<?php
/**
 * admin/students.php
 * ------------------
 * Lists all students with search, block/unblock, and view-result links.
 * Paginated with ITEMS_PER_PAGE rows per page.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$pageTitle = 'Students';
$activePage = 'admin-students';
$extraStyles = ['/quizmaster/assets/css/admin.css'];

// --- Search + pagination -------------------------------------------------
$search = trim($_GET['search'] ?? '');
$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$perPage = ITEMS_PER_PAGE;
$offset = ($page - 1) * $perPage;

try {
    $where = "WHERE role = 'student'";
    $params = [];

    if ($search !== '') {
        $where .= " AND (full_name LIKE ? OR email LIKE ?)";
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }

    // Total count.
    $stmt = db()->prepare("SELECT COUNT(*) AS cnt FROM users {$where}");
    $stmt->execute($params);
    $totalRows = (int) $stmt->fetch()['cnt'];
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    if ($page > $totalPages) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
    }

    // Rows for this page.
    $sql = "SELECT u.*,
                   (SELECT COUNT(*) FROM quiz_attempts WHERE user_id = u.id AND status IN ('submitted','expired')) AS attempt_count
            FROM users u {$where}
            ORDER BY u.id
            LIMIT ? OFFSET ?";
    $stmt = db()->prepare($sql);
    $idx = 1;
    foreach ($params as $val) {
        $stmt->bindValue($idx++, $val, PDO::PARAM_STR);
    }
    $stmt->bindValue($idx++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($idx++, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Admin students list: ' . $e->getMessage());
    $students = [];
    $totalRows = 0;
    $totalPages = 1;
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
            <a href="/quizmaster/admin/students.php" class="active">Students</a>
            <a href="/quizmaster/admin/results.php">Results</a>
        </nav>
    </aside>

    <div class="admin-content">
        <div class="section-heading">
            <h1>Students</h1>
        </div>

        <div class="admin-toolbar">
            <form method="GET" action="/quizmaster/admin/students.php" class="filters">
                <input type="text" name="search" class="form-control" placeholder="Search name or email..."
                       value="<?= escape($search) ?>">
                <button type="submit" class="btn btn-primary btn-sm">Search</button>
                <?php if ($search !== ''): ?>
                    <a href="/quizmaster/admin/students.php" class="btn btn-outline btn-sm">Clear</a>
                <?php endif; ?>
            </form>
            <span class="text-muted"><?= $totalRows ?> student(s)</span>
        </div>

        <?php if (empty($students)): ?>
            <div class="empty-state">
                <h3>No students found</h3>
                <p>No students match your search or none have registered yet.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Name</th><th>Email</th><th>Status</th><th>Attempts</th><th>Joined</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $s): ?>
                            <tr>
                                <td><?= (int) $s['id'] ?></td>
                                <td><?= escape($s['full_name']) ?></td>
                                <td><?= escape($s['email']) ?></td>
                                <td><span class="status-pill <?= escape($s['status']) ?>"><?= escape($s['status']) ?></span></td>
                                <td><?= (int) $s['attempt_count'] ?></td>
                                <td><?= escape(formatDate($s['created_at'], 'M j, Y')) ?></td>
                                <td class="actions-cell">
                                    <?php if ($s['status'] === 'active'): ?>
                                        <a href="/quizmaster/admin/student_block.php?id=<?= (int) $s['id'] ?>&action=block" class="btn-icon danger">Block</a>
                                    <?php else: ?>
                                        <a href="/quizmaster/admin/student_block.php?id=<?= (int) $s['id'] ?>&action=unblock" class="btn-icon">Unblock</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <div class="pagination mt-5">
                    <?php if ($page > 1): ?>
                        <a href="/quizmaster/admin/students.php?page=<?= $page - 1 ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline btn-sm">&laquo; Prev</a>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <?php if ($p === $page): ?>
                            <span class="btn btn-primary btn-sm"><?= $p ?></span>
                        <?php else: ?>
                            <a href="/quizmaster/admin/students.php?page=<?= $p ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline btn-sm"><?= $p ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="/quizmaster/admin/students.php?page=<?= $page + 1 ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline btn-sm">Next &raquo;</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
