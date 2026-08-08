<?php
/**
 * admin/quiz_form.php
 * -------------------
 * Add or edit a quiz. Recalculates total_marks on save.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$pageTitle = 'Quiz Form';
$activePage = 'admin-quizzes';
$extraStyles = ['/quizmaster/assets/css/admin.css'];

$quizId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$quiz = null;
$errors = [];

// --- Load existing quiz -------------------------------------------------
if ($quizId > 0) {
    $quiz = getQuizById($quizId);
    if (!$quiz) {
        setFlashMessage('Quiz not found.', 'error');
        redirect('/quizmaster/admin/quizzes.php');
    }
}

// --- Load categories for the dropdown -----------------------------------
try {
    $stmt = db()->query('SELECT * FROM categories ORDER BY name_en');
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Quiz form categories: ' . $e->getMessage());
    $categories = [];
}

if (empty($categories)) {
    setFlashMessage('Please create a category first.', 'warning');
    redirect('/quizmaster/admin/category_form.php');
}

// --- Handle POST --------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/admin/quiz_form.php' . ($quizId > 0 ? '?id=' . $quizId : ''));
    }

    $categoryId    = (int) ($_POST['category_id'] ?? 0);
    $titleEn       = trim($_POST['title_en'] ?? '');
    $titleBn       = trim($_POST['title_bn'] ?? '');
    $descEn        = trim($_POST['description_en'] ?? '');
    $descBn        = trim($_POST['description_bn'] ?? '');
    $duration      = (int) ($_POST['duration_minutes'] ?? 0);
    $passPct       = trim($_POST['pass_percentage'] ?? '40');
    $status        = $_POST['status'] ?? 'draft';

    // Validation
    if ($categoryId <= 0) {
        $errors['category_id'] = 'Please select a category.';
    }
    if ($titleEn === '') {
        $errors['title_en'] = 'English title is required.';
    } elseif (mb_strlen($titleEn) > 150) {
        $errors['title_en'] = 'Title must be 150 characters or fewer.';
    }
    if ($duration <= 0) {
        $errors['duration_minutes'] = 'Duration must be greater than zero.';
    } elseif ($duration > 600) {
        $errors['duration_minutes'] = 'Duration cannot exceed 600 minutes.';
    }
    $passNum = (float) $passPct;
    if ($passNum < 0 || $passNum > 100) {
        $errors['pass_percentage'] = 'Pass percentage must be between 0 and 100.';
    }
    if (!in_array($status, ['draft', 'published', 'closed'], true)) {
        $status = 'draft';
    }

    if (empty($errors)) {
        try {
            if ($quizId > 0) {
                $stmt = db()->prepare(
                    'UPDATE quizzes SET category_id = ?, title_en = ?, title_bn = ?, description_en = ?, description_bn = ?, duration_minutes = ?, pass_percentage = ?, status = ? WHERE id = ?'
                );
                $stmt->execute([$categoryId, $titleEn, $titleBn ?: null, $descEn ?: null, $descBn ?: null, $duration, $passNum, $status, $quizId]);
                recalcQuizTotalMarks($quizId);
                setFlashMessage('Quiz updated successfully.', 'success');
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO quizzes (category_id, title_en, title_bn, description_en, description_bn, duration_minutes, pass_percentage, total_marks, status, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 0, ?, ?)'
                );
                $stmt->execute([$categoryId, $titleEn, $titleBn ?: null, $descEn ?: null, $descBn ?: null, $duration, $passNum, $status, currentUserId()]);
                $newId = (int) db()->lastInsertId();
                setFlashMessage('Quiz created. Now add questions to it.', 'success');
                redirect('/quizmaster/admin/questions.php?quiz_id=' . $newId);
            }
            redirect('/quizmaster/admin/quizzes.php');
        } catch (PDOException $e) {
            error_log('Quiz form save: ' . $e->getMessage());
            setFlashMessage('Could not save the quiz.', 'error');
        }
    }
}

// --- Form values --------------------------------------------------------
$fCatId    = $_POST['category_id'] ?? ($quiz['category_id'] ?? '');
$fTitleEn  = $_POST['title_en'] ?? ($quiz['title_en'] ?? '');
$fTitleBn  = $_POST['title_bn'] ?? ($quiz['title_bn'] ?? '');
$fDescEn   = $_POST['description_en'] ?? ($quiz['description_en'] ?? '');
$fDescBn   = $_POST['description_bn'] ?? ($quiz['description_bn'] ?? '');
$fDuration = $_POST['duration_minutes'] ?? ($quiz['duration_minutes'] ?? 10);
$fPassPct  = $_POST['pass_percentage'] ?? ($quiz['pass_percentage'] ?? 40);
$fStatus   = $_POST['status'] ?? ($quiz['status'] ?? 'draft');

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
            <h1><?= $quizId > 0 ? 'Edit Quiz' : 'Add Quiz' ?></h1>
            <a href="/quizmaster/admin/quizzes.php" class="btn btn-outline">&larr; Back</a>
        </div>

        <div class="card">
            <form action="/quizmaster/admin/quiz_form.php<?= $quizId > 0 ? '?id=' . $quizId : '' ?>" method="POST" data-validate="true" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="category_id">Category *</label>
                    <select id="category_id" name="category_id" class="form-control" data-required="true">
                        <option value="">-- Select --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= (int) $fCatId === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= escape($cat['name_en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($errors['category_id'])): ?>
                        <div class="form-error"><?= escape($errors['category_id']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="title_en">Title (English) *</label>
                    <input type="text" id="title_en" name="title_en" class="form-control"
                           value="<?= escape($fTitleEn) ?>" data-required="true" maxlength="150">
                    <?php if (!empty($errors['title_en'])): ?>
                        <div class="form-error"><?= escape($errors['title_en']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="title_bn">Title (Bengali)</label>
                    <input type="text" id="title_bn" name="title_bn" class="form-control"
                           value="<?= escape($fTitleBn) ?>" maxlength="150">
                </div>

                <div class="form-group">
                    <label for="description_en">Description (English)</label>
                    <textarea id="description_en" name="description_en" rows="3" class="form-control"><?= escape($fDescEn) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="description_bn">Description (Bengali)</label>
                    <textarea id="description_bn" name="description_bn" rows="3" class="form-control"><?= escape($fDescBn) ?></textarea>
                </div>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="duration_minutes">Duration (minutes) *</label>
                        <input type="number" id="duration_minutes" name="duration_minutes" class="form-control"
                               value="<?= escape($fDuration) ?>" data-required="true" min="1" max="600">
                        <?php if (!empty($errors['duration_minutes'])): ?>
                            <div class="form-error"><?= escape($errors['duration_minutes']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="pass_percentage">Pass Percentage *</label>
                        <input type="number" id="pass_percentage" name="pass_percentage" class="form-control"
                               value="<?= escape($fPassPct) ?>" data-required="true" min="0" max="100" step="0.01">
                        <?php if (!empty($errors['pass_percentage'])): ?>
                            <div class="form-error"><?= escape($errors['pass_percentage']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-control">
                        <option value="draft" <?= $fStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="published" <?= $fStatus === 'published' ? 'selected' : '' ?>>Published</option>
                        <option value="closed" <?= $fStatus === 'closed' ? 'selected' : '' ?>>Closed</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary"><?= $quizId > 0 ? 'Update' : 'Create' ?></button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
