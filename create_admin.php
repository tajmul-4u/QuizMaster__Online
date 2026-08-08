<?php
/**
 * create_admin.php
 * ----------------
 * One-time script to create a new admin user.
 *
 * HOW TO USE:
 *   1. Open your browser and go to:
 *      http://localhost/quizmaster/create_admin.php
 *   2. Fill in the form with the admin's name, email, and password.
 *   3. Click "Create Admin".
 *   4. DELETE this file after you are done.
 *
 * This page is intentionally simple and should be removed after use
 * so that random visitors cannot create admin accounts.
 */
require_once __DIR__ . '/config/app.php';

$pageTitle = 'Create Admin User';
$extraStyles = ['/quizmaster/assets/css/auth.css'];

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $message = 'Security token expired. Please refresh and try again.';
        $messageType = 'error';
    } else {
        $name     = trim($_POST['full_name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        $errors = [];

        if ($name === '') {
            $errors[] = 'Full name is required.';
        } elseif (mb_strlen($name) > 100) {
            $errors[] = 'Name must be 100 characters or fewer.';
        }

        if (!validateEmail($email)) {
            $errors[] = 'A valid email address is required.';
        }

        if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
        }

        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }

        // Check if email already exists.
        if (empty($errors)) {
            try {
                $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $errors[] = 'An account with this email already exists.';
                }
            } catch (PDOException $e) {
                error_log('Create admin email check: ' . $e->getMessage());
                $errors[] = 'Could not check the database. Please try again.';
            }
        }

        // Create the admin account.
        if (empty($errors)) {
            try {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = db()->prepare(
                    'INSERT INTO users (full_name, email, password, role, status, preferred_language)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([$name, $email, $hash, 'admin', 'active', 'en']);

                $message = 'Admin account created successfully! You can now log in at the admin login page.';
                $messageType = 'success';
            } catch (PDOException $e) {
                error_log('Create admin insert: ' . $e->getMessage());
                $message = 'Could not create the admin account. Please try again.';
                $messageType = 'error';
            }
        } else {
            $message = implode(' ', $errors);
            $messageType = 'error';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1>Create Admin User</h1>
        <p class="auth-subtitle">Create a new administrator account.</p>

        <?php if ($message !== ''): ?>
            <div class="alert alert-<?= $messageType === 'success' ? 'success' : 'error' ?>">
                <?= escape($message) ?>
            </div>
        <?php endif; ?>

        <form action="/quizmaster/create_admin.php" method="POST" data-validate="true" novalidate>
            <?= csrfField() ?>

            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" class="form-control"
                       value="<?= escape($_POST['full_name'] ?? '') ?>"
                       data-required="true" maxlength="100">
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= escape($_POST['email'] ?? '') ?>"
                       data-required="true" data-type="email" maxlength="150">
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       data-required="true" data-min-length="<?= PASSWORD_MIN_LENGTH ?>">
                <div class="form-text">At least <?= PASSWORD_MIN_LENGTH ?> characters.</div>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                       data-required="true" data-match="password">
            </div>

            <div class="auth-actions">
                <button type="submit" class="btn btn-primary btn-block">Create Admin</button>
            </div>
        </form>

        <div class="auth-links">
            <a href="/quizmaster/admin/login.php">&larr; Back to Admin Login</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
