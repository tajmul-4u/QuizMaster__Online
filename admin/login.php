<?php
/**
 * admin/login.php
 * ---------------
 * Administrator login page.
 * Verifies email + password, checks role is 'admin' and status is 'active',
 * then logs the admin into the session.
 */
require_once __DIR__ . '/../config/app.php';

// Already logged in as admin? Go to admin dashboard.
if (isAdmin()) {
    redirect('/quizmaster/admin/dashboard.php');
}
// If a student is logged in, send them to their dashboard.
if (isStudent()) {
    redirect('/quizmaster/student/dashboard.php');
}

$pageTitle = 'Admin Login';
$activePage = '';
$extraStyles = ['/quizmaster/assets/css/auth.css'];

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/admin/login.php');
    }

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!validateEmail($email)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors['password'] = 'Please enter your password.';
    }

    if (empty($errors)) {
        try {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            $valid = $user && password_verify($password, $user['password']);

            if (!$user || !$valid) {
                $errors['general'] = 'Invalid email or password.';
            } elseif ($user['role'] !== 'admin') {
                $errors['general'] = 'This account is not an administrator account. Use the student login.';
            } elseif ($user['status'] === 'blocked') {
                $errors['general'] = 'Your account has been blocked.';
            } else {
                loginUser($user);
                setFlashMessage('Welcome back, ' . $user['full_name'] . '!', 'success');
                redirect('/quizmaster/admin/dashboard.php');
            }
        } catch (PDOException $e) {
            error_log('Admin login: ' . $e->getMessage());
            setFlashMessage('Something went wrong. Please try again.', 'error');
            redirect('/quizmaster/admin/login.php');
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1>Admin Login</h1>
        <p class="auth-subtitle">Log in to manage quizzes and students.</p>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-error"><?= escape($errors['general']) ?></div>
        <?php endif; ?>

        <form action="/quizmaster/admin/login.php" method="POST" data-validate="true" novalidate>
            <?= csrfField() ?>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= escape($email) ?>" data-required="true" data-type="email">
                <?php if (!empty($errors['email'])): ?>
                    <div class="form-error"><?= escape($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       data-required="true">
                <?php if (!empty($errors['password'])): ?>
                    <div class="form-error"><?= escape($errors['password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="auth-actions">
                <button type="submit" class="btn btn-primary btn-block">Log In</button>
            </div>
        </form>

        <div class="auth-links">
            <a href="/quizmaster/login.php">&larr; Student login</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
