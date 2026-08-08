<?php
/**
 * admin/category_form.php
 * -----------------------
 * Add or edit a category. Loads existing data when an id is provided.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$pageTitle = 'Category Form';
$activePage = 'admin-categories';
$extraStyles = ['/quizmaster/assets/css/admin.css'];

$catId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$category = null;
$errors = [];

// --- Load existing category for editing ---------------------------------
if ($catId > 0) {
    try {
        $stmt = db()->prepare('SELECT * FROM categories WHERE id = ?');
        $stmt->execute([$catId]);
        $category = $stmt->fetch();
        if (!$category) {
            setFlashMessage('Category not found.', 'error');
            redirect('/quizmaster/admin/categories.php');
        }
    } catch (PDOException $e) {
        error_log('Category form load: ' . $e->getMessage());
        setFlashMessage('Could not load the category.', 'error');
        redirect('/quizmaster/admin/categories.php');
    }
}

// --- Handle POST --------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/admin/category_form.php' . ($catId > 0 ? '?id=' . $catId : ''));
    }

    $nameEn       = trim($_POST['name_en'] ?? '');
    $nameBn       = trim($_POST['name_bn'] ?? '');
    $descriptionEn = trim($_POST['description_en'] ?? '');
    $descriptionBn = trim($_POST['description_bn'] ?? '');
    $status       = $_POST['status'] ?? 'active';

    if ($nameEn === '') {
        $errors['name_en'] = 'English name is required.';
    } elseif (mb_strlen($nameEn) > 100) {
        $errors['name_en'] = 'Name must be 100 characters or fewer.';
    }
    if (!in_array($status, ['active', 'inactive'], true)) {
        $status = 'active';
    }

    if (empty($errors)) {
        try {
            if ($catId > 0) {
                $stmt = db()->prepare(
                    'UPDATE categories SET name_en = ?, name_bn = ?, description_en = ?, description_bn = ?, status = ? WHERE id = ?'
                );
                $stmt->execute([$nameEn, $nameBn ?: null, $descriptionEn ?: null, $descriptionBn ?: null, $status, $catId]);
                setFlashMessage('Category updated successfully.', 'success');
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO categories (name_en, name_bn, description_en, description_bn, status) VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$nameEn, $nameBn ?: null, $descriptionEn ?: null, $descriptionBn ?: null, $status]);
                setFlashMessage('Category created successfully.', 'success');
            }
            redirect('/quizmaster/admin/categories.php');
        } catch (PDOException $e) {
            error_log('Category form save: ' . $e->getMessage());
            setFlashMessage('Could not save the category.', 'error');
        }
    }
}

// --- Form values: use old POST on re-render, else existing data ---------
$formNameEn       = $_POST['name_en'] ?? ($category['name_en'] ?? '');
$formNameBn       = $_POST['name_bn'] ?? ($category['name_bn'] ?? '');
$formDescEn       = $_POST['description_en'] ?? ($category['description_en'] ?? '');
$formDescBn       = $_POST['description_bn'] ?? ($category['description_bn'] ?? '');
$formStatus       = $_POST['status'] ?? ($category['status'] ?? 'active');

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
            <h1><?= $catId > 0 ? 'Edit Category' : 'Add Category' ?></h1>
            <a href="/quizmaster/admin/categories.php" class="btn btn-outline">&larr; Back</a>
        </div>

        <div class="card">
            <form action="/quizmaster/admin/category_form.php<?= $catId > 0 ? '?id=' . $catId : '' ?>" method="POST" data-validate="true" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="name_en">Name (English) *</label>
                    <input type="text" id="name_en" name="name_en" class="form-control"
                           value="<?= escape($formNameEn) ?>" data-required="true" maxlength="100">
                    <?php if (!empty($errors['name_en'])): ?>
                        <div class="form-error"><?= escape($errors['name_en']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="name_bn">Name (Bengali)</label>
                    <input type="text" id="name_bn" name="name_bn" class="form-control"
                           value="<?= escape($formNameBn) ?>" maxlength="100">
                </div>

                <div class="form-group">
                    <label for="description_en">Description (English)</label>
                    <textarea id="description_en" name="description_en" rows="3" class="form-control"><?= escape($formDescEn) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="description_bn">Description (Bengali)</label>
                    <textarea id="description_bn" name="description_bn" rows="3" class="form-control"><?= escape($formDescBn) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="active" <?= $formStatus === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $formStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary"><?= $catId > 0 ? 'Update' : 'Create' ?></button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
