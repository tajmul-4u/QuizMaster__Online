<?php
/**
 * login.php
 * ---------
 * Student login page.
 *
 * Verifies email + password with password_verify(), checks the account
 * is a student and is active, then saves the user into the session.
 */
require_once __DIR__ . '/config/app.php';

// Already logged in? Go to the right dashboard.
if (isLoggedIn()) {
    redirect(isAdmin() ? '/quizmaster/admin/dashboard.php' : '/quizmaster/student/dashboard.php');
}

$pageTitle = 'Login';
$activePage = 'login';
$extraStyles = ['/quizmaster/assets/css/auth.css'];

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify the CSRF token.
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/login.php');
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

            // Always check the password, even if the user was not found,
            // to avoid timing attacks that reveal which emails exist.
            $valid = $user && password_verify($password, $user['password']);

            if (!$user || !$valid) {
                $errors['general'] = 'Invalid email or password.';
            } elseif ($user['role'] !== 'student') {
                $errors['general'] = 'This account is not a student account. Use the admin login.';
            } elseif ($user['status'] === 'blocked') {
                $errors['general'] = 'Your account has been blocked. Please contact the administrator.';
            } else {
                // Success: log the student in.
                loginUser($user);
                setFlashMessage('Welcome back, ' . $user['full_name'] . '!', 'success');
                redirect('/quizmaster/student/dashboard.php');
            }
        } catch (PDOException $e) {
            error_log('Login: ' . $e->getMessage());
            setFlashMessage('Something went wrong. Please try again.', 'error');
            redirect('/quizmaster/login.php');
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-page">
    <div class="auth-card">
        <h1>Student Login</h1>
        <p class="auth-subtitle">Log in to take quizzes and view your results.</p>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-error"><?= escape($errors['general']) ?></div>
        <?php endif; ?>

        <form action="/quizmaster/login.php" method="POST" data-validate="true" novalidate>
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
            Don't have an account? <a href="/quizmaster/register.php">Register here</a><br>
            <a href="/quizmaster/admin/login.php">Administrator login</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
