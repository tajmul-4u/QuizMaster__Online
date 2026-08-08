<?php
/**
 * admin/categories.php
 * --------------------
 * Lists all categories with add/edit/delete links.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$pageTitle = 'Categories';
$activePage = 'admin-categories';
$extraStyles = ['/quizmaster/assets/css/admin.css'];

try {
    $stmt = db()->query('SELECT * FROM categories ORDER BY id');
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Admin categories list: ' . $e->getMessage());
    $categories = [];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <h3>Management</h3>
        <nav class="admin-nav">
            <a href="/quizmaster/admin/dashboard.php">Dashboard</a>
            <a href="/quizmaster/admin/categories.php" class="active">Categories</a>
            <a href="/quizmaster/admin/quizzes.php">Quizzes</a>
            <a href="/quizmaster/admin/students.php">Students</a>
            <a href="/quizmaster/admin/results.php">Results</a>
        </nav>
    </aside>

    <div class="admin-content">
        <div class="section-heading">
            <h1>Categories</h1>
            <a href="/quizmaster/admin/category_form.php" class="btn btn-primary">+ Add Category</a>
        </div>

        <?php if (empty($categories)): ?>
            <div class="empty-state">
                <h3>No categories yet</h3>
                <p>Create a category to group your quizzes.</p>
                <a href="/quizmaster/admin/category_form.php" class="btn btn-primary mt-3">Add Category</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr><th>ID</th><th>Name (EN)</th><th>Name (BN)</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td><?= (int) $cat['id'] ?></td>
                                <td><?= escape($cat['name_en']) ?></td>
                                <td><?= escape($cat['name_bn'] ?? '') ?></td>
                                <td><span class="status-pill <?= escape($cat['status']) ?>"><?= escape($cat['status']) ?></span></td>
                                <td class="actions-cell">
                                    <a href="/quizmaster/admin/category_form.php?id=<?= (int) $cat['id'] ?>" class="btn-icon">Edit</a>
                                    <a href="/quizmaster/admin/category_delete.php?id=<?= (int) $cat['id'] ?>" class="btn-icon danger">Delete</a>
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
