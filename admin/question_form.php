<?php
/**
 * admin/question_form.php
 * -----------------------
 * Add or edit a question for a quiz. Recalculates quiz total_marks on save.
 */
require_once __DIR__ . '/../config/app.php';
requireAdminAccess();

$pageTitle = 'Question Form';
$activePage = 'admin-quizzes';
$extraStyles = ['/quizmaster/assets/css/admin.css'];

$quizId = isset($_GET['quiz_id']) ? (int) $_GET['quiz_id'] : 0;
$questionId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($quizId <= 0) {
    setFlashMessage('Invalid quiz.', 'error');
    redirect('/quizmaster/admin/quizzes.php');
}

$quiz = getQuizById($quizId);
if (!$quiz) {
    setFlashMessage('Quiz not found.', 'error');
    redirect('/quizmaster/admin/quizzes.php');
}

$question = null;
$errors = [];

// --- Load existing question ---------------------------------------------
if ($questionId > 0) {
    try {
        $stmt = db()->prepare('SELECT * FROM questions WHERE id = ? AND quiz_id = ?');
        $stmt->execute([$questionId, $quizId]);
        $question = $stmt->fetch();
        if (!$question) {
            setFlashMessage('Question not found.', 'error');
            redirect('/quizmaster/admin/questions.php?quiz_id=' . $quizId);
        }
    } catch (PDOException $e) {
        error_log('Question form load: ' . $e->getMessage());
        setFlashMessage('Could not load the question.', 'error');
        redirect('/quizmaster/admin/questions.php?quiz_id=' . $quizId);
    }
}

// --- Handle POST --------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/admin/question_form.php?quiz_id=' . $quizId . ($questionId > 0 ? '&id=' . $questionId : ''));
    }

    $questionEn   = trim($_POST['question_en'] ?? '');
    $questionBn   = trim($_POST['question_bn'] ?? '');
    $optAEn       = trim($_POST['option_a_en'] ?? '');
    $optBEn       = trim($_POST['option_b_en'] ?? '');
    $optCEn       = trim($_POST['option_c_en'] ?? '');
    $optDEn       = trim($_POST['option_d_en'] ?? '');
    $optABn       = trim($_POST['option_a_bn'] ?? '');
    $optBBn       = trim($_POST['option_b_bn'] ?? '');
    $optCBn       = trim($_POST['option_c_bn'] ?? '');
    $optDBn       = trim($_POST['option_d_bn'] ?? '');
    $correctOpt   = $_POST['correct_option'] ?? '';
    $explanationEn = trim($_POST['explanation_en'] ?? '');
    $explanationBn = trim($_POST['explanation_bn'] ?? '');
    $marks        = (int) ($_POST['marks'] ?? 1);

    // Validation
    if ($questionEn === '') {
        $errors['question_en'] = 'English question text is required.';
    }
    foreach (['A' => $optAEn, 'B' => $optBEn, 'C' => $optCEn, 'D' => $optDEn] as $opt => $val) {
        if ($val === '') {
            $errors['option_' . strtolower($opt) . '_en'] = 'Option ' . $opt . ' (English) is required.';
        }
    }
    if (!in_array($correctOpt, ['A', 'B', 'C', 'D'], true)) {
        $errors['correct_option'] = 'Please select the correct option.';
    }
    if ($marks <= 0) {
        $errors['marks'] = 'Marks must be greater than zero.';
    } elseif ($marks > 100) {
        $errors['marks'] = 'Marks cannot exceed 100.';
    }

    if (empty($errors)) {
        try {
            if ($questionId > 0) {
                $stmt = db()->prepare(
                    'UPDATE questions SET question_en = ?, question_bn = ?,
                     option_a_en = ?, option_a_bn = ?,
                     option_b_en = ?, option_b_bn = ?,
                     option_c_en = ?, option_c_bn = ?,
                     option_d_en = ?, option_d_bn = ?,
                     correct_option = ?, explanation_en = ?, explanation_bn = ?, marks = ?
                     WHERE id = ?'
                );
                $stmt->execute([
                    $questionEn, $questionBn ?: null,
                    $optAEn, $optABn ?: null,
                    $optBEn, $optBBn ?: null,
                    $optCEn, $optCBn ?: null,
                    $optDEn, $optDBn ?: null,
                    $correctOpt, $explanationEn ?: null, $explanationBn ?: null, $marks,
                    $questionId
                ]);
                setFlashMessage('Question updated.', 'success');
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO questions
                     (quiz_id, question_en, question_bn, option_a_en, option_a_bn, option_b_en, option_b_bn,
                      option_c_en, option_c_bn, option_d_en, option_d_bn, correct_option, explanation_en, explanation_bn, marks)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $quizId, $questionEn, $questionBn ?: null,
                    $optAEn, $optABn ?: null,
                    $optBEn, $optBBn ?: null,
                    $optCEn, $optCBn ?: null,
                    $optDEn, $optDBn ?: null,
                    $correctOpt, $explanationEn ?: null, $explanationBn ?: null, $marks
                ]);
                setFlashMessage('Question added.', 'success');
            }
            recalcQuizTotalMarks($quizId);
            redirect('/quizmaster/admin/questions.php?quiz_id=' . $quizId);
        } catch (PDOException $e) {
            error_log('Question form save: ' . $e->getMessage());
            setFlashMessage('Could not save the question.', 'error');
        }
    }
}

// --- Helper: form value from POST or existing data ----------------------
function fv(string $field, ?array $existing): string
{
    return escape($_POST[$field] ?? ($existing[$field] ?? ''));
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
            <h1><?= $questionId > 0 ? 'Edit Question' : 'Add Question' ?></h1>
            <a href="/quizmaster/admin/questions.php?quiz_id=<?= $quizId ?>" class="btn btn-outline">&larr; Back</a>
        </div>

        <div class="card">
            <form action="/quizmaster/admin/question_form.php?quiz_id=<?= $quizId ?><?= $questionId > 0 ? '&id=' . $questionId : '' ?>" method="POST" data-validate="true" novalidate>
                <?= csrfField() ?>

                <div class="form-group">
                    <label for="question_en">Question (English) *</label>
                    <textarea id="question_en" name="question_en" rows="2" class="form-control" data-required="true"><?= fv('question_en', $question) ?></textarea>
                    <?php if (!empty($errors['question_en'])): ?><div class="form-error"><?= escape($errors['question_en']) ?></div><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="question_bn">Question (Bengali)</label>
                    <textarea id="question_bn" name="question_bn" rows="2" class="form-control"><?= fv('question_bn', $question) ?></textarea>
                </div>

                <?php foreach (['A', 'B', 'C', 'D'] as $opt): ?>
                    <div class="form-group">
                        <label for="option_<?= strtolower($opt) ?>_en">Option <?= $opt ?> (English) *</label>
                        <input type="text" id="option_<?= strtolower($opt) ?>_en" name="option_<?= strtolower($opt) ?>_en" class="form-control"
                               value="<?= fv('option_' . strtolower($opt) . '_en', $question) ?>" data-required="true" maxlength="500">
                        <?php if (!empty($errors['option_' . strtolower($opt) . '_en'])): ?>
                            <div class="form-error"><?= escape($errors['option_' . strtolower($opt) . '_en']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="option_<?= strtolower($opt) ?>_bn">Option <?= $opt ?> (Bengali)</label>
                        <input type="text" id="option_<?= strtolower($opt) ?>_bn" name="option_<?= strtolower($opt) ?>_bn" class="form-control"
                               value="<?= fv('option_' . strtolower($opt) . '_bn', $question) ?>" maxlength="500">
                    </div>
                <?php endforeach; ?>

                <div class="grid grid-2">
                    <div class="form-group">
                        <label for="correct_option">Correct Option *</label>
                        <select id="correct_option" name="correct_option" class="form-control" data-required="true">
                            <option value="">-- Select --</option>
                            <?php foreach (['A', 'B', 'C', 'D'] as $opt): ?>
                                <option value="<?= $opt ?>" <?= ($_POST['correct_option'] ?? ($question['correct_option'] ?? '')) === $opt ? 'selected' : '' ?>>Option <?= $opt ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (!empty($errors['correct_option'])): ?><div class="form-error"><?= escape($errors['correct_option']) ?></div><?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="marks">Marks *</label>
                        <input type="number" id="marks" name="marks" class="form-control"
                               value="<?= escape($_POST['marks'] ?? ($question['marks'] ?? 1)) ?>" data-required="true" min="1" max="100">
                        <?php if (!empty($errors['marks'])): ?><div class="form-error"><?= escape($errors['marks']) ?></div><?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="explanation_en">Explanation (English)</label>
                    <textarea id="explanation_en" name="explanation_en" rows="3" class="form-control"><?= fv('explanation_en', $question) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="explanation_bn">Explanation (Bengali)</label>
                    <textarea id="explanation_bn" name="explanation_bn" rows="3" class="form-control"><?= fv('explanation_bn', $question) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary"><?= $questionId > 0 ? 'Update' : 'Add' ?> Question</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
