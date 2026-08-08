<?php
/**
 * register.php
 * -----------
 * Student registration page.
 *
 * Validates all input on the server, checks email uniqueness,
 * hashes the password with password_hash(), and creates the account.
 */
require_once __DIR__ . '/config/app.php';

// If already logged in, go to the right dashboard.
if (isLoggedIn()) {
    redirect(isAdmin() ? '/quizmaster/admin/dashboard.php' : '/quizmaster/student/dashboard.php');
}

$pageTitle = 'Register';
$activePage = 'register';
$extraStyles = ['/quizmaster/assets/css/auth.css'];

$errors = [];
$name = '';
$email = '';
$language = 'en';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify the CSRF token.
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/register.php');
    }

    $name      = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';
    $language  = $_POST['preferred_language'] ?? 'en';

    // --- Validation ---------------------------------------------------
    if ($name === '') {
        $errors['full_name'] = 'Please enter your full name.';
    } elseif (mb_strlen($name) > 100) {
        $errors['full_name'] = 'Name must be 100 characters or fewer.';
    }

    if (!validateEmail($email)) {
        $errors['email'] = 'Please enter a valid email address.';
    } elseif (mb_strlen($email) > 150) {
        $errors['email'] = 'Email must be 150 characters or fewer.';
    }

    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors['password'] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    }
    if ($password !== $confirm) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!in_array($language, ['en', 'bn'], true)) {
        $language = 'en';
    }

    // --- Check email uniqueness ---------------------------------------
    if (!isset($errors['email'])) {
        try {
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $errors['email'] = 'An account with this email already exists.';
            }
        } catch (PDOException $e) {
            error_log('Register email check: ' . $e->getMessage());
            setFlashMessage('Something went wrong. Please try again.', 'error');
            redirect('/quizmaster/register.php');
        }
    }

    // --- Create the account -------------------------------------------
    if (empty($errors)) {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = db()->prepare(
                'INSERT INTO users (full_name, email, password, role, status, preferred_language)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$name, $email, $hash, 'student', 'active', $language]);

            setFlashMessage('Registration successful! You can now log in.', 'success');
            redirect('/quizmaster/login.php');
        } catch (PDOException $e) {
            error_log('Register insert: ' . $e->getMessage());
            setFlashMessage('Could not create your account. Please try again.', 'error');
            redirect('/quizmaster/register.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1>Create Your Account</h1>
        <p class="auth-subtitle">Register as a student to start taking quizzes.</p>

        <form action="/quizmaster/register.php" method="POST" data-validate="true" novalidate>
            <?= csrfField() ?>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control"
                       value="<?= escape($name) ?>" data-required="true" maxlength="100">
                <?php if (!empty($errors['full_name'])): ?>
                    <div class="form-error"><?= escape($errors['full_name']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= escape($email) ?>" data-required="true" data-type="email" maxlength="150">
                <?php if (!empty($errors['email'])): ?>
                    <div class="form-error"><?= escape($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       data-required="true" data-min-length="<?= PASSWORD_MIN_LENGTH ?>">
                <div class="form-text">At least <?= PASSWORD_MIN_LENGTH ?> characters.</div>
                <?php if (!empty($errors['password'])): ?>
                    <div class="form-error"><?= escape($errors['password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                       data-required="true" data-match="password">
                <?php if (!empty($errors['confirm_password'])): ?>
                    <div class="form-error"><?= escape($errors['confirm_password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="preferred_language">Preferred Language</label>
                <select id="preferred_language" name="preferred_language" class="form-control">
                    <?php foreach (SUPPORTED_LANGUAGES as $code => $label): ?>
                        <option value="<?= escape($code) ?>" <?= $language === $code ? 'selected' : '' ?>>
                            <?= escape($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="auth-actions">
                <button type="submit" class="btn btn-primary btn-block">Register</button>
            </div>
        </form>

        <div class="auth-links">
            Already have an account? <a href="/quizmaster/login.php">Log in here</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
