<?php
/**
 * student/profile.php
 * -------------------
 * Student profile page: view and edit name, email, preferred language,
 * and change password. Two separate forms on one page.
 */
require_once __DIR__ . '/../config/app.php';
requireStudentAccess();

$pageTitle = 'My Profile';
$activePage = 'profile';
$extraStyles = ['/quizmaster/assets/css/dashboard.css'];

$userId = currentUserId();

// --- Load the user's current data ---------------------------------------
try {
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) {
        setFlashMessage('Account not found.', 'error');
        redirect('/quizmaster/student/dashboard.php');
    }
} catch (PDOException $e) {
    error_log('Profile load: ' . $e->getMessage());
    setFlashMessage('Could not load your profile.', 'error');
    redirect('/quizmaster/student/dashboard.php');
}

$profileErrors = [];
$passwordErrors = [];

// --- Handle profile update (name, email, language) ---------------------
if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/student/profile.php');
    }

    $fullName = trim($_POST['full_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $language = $_POST['preferred_language'] ?? 'en';

    if ($fullName === '') {
        $profileErrors['full_name'] = 'Full name is required.';
    } elseif (mb_strlen($fullName) > 100) {
        $profileErrors['full_name'] = 'Full name must be 100 characters or fewer.';
    }
    if (!validateEmail($email)) {
        $profileErrors['email'] = 'Please enter a valid email address.';
    } else {
        // Check email uniqueness (excluding current user).
        try {
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
            $stmt->execute([$email, $userId]);
            if ($stmt->fetch()) {
                $profileErrors['email'] = 'This email is already in use by another account.';
            }
        } catch (PDOException $e) {
            error_log('Profile email check: ' . $e->getMessage());
            $profileErrors['email'] = 'Could not verify email. Please try again.';
        }
    }
    if (!in_array($language, ['en', 'bn'], true)) {
        $language = 'en';
    }

    if (empty($profileErrors)) {
        try {
            $stmt = db()->prepare(
                'UPDATE users SET full_name = ?, email = ?, preferred_language = ? WHERE id = ?'
            );
            $stmt->execute([$fullName, $email, $language, $userId]);

            // Update session so the change takes effect immediately.
            $_SESSION['user']['full_name']          = $fullName;
            $_SESSION['user']['email']              = $email;
            $_SESSION['user']['preferred_language'] = $language;

            setFlashMessage('Profile updated successfully.', 'success');
            redirect('/quizmaster/student/profile.php');
        } catch (PDOException $e) {
            error_log('Profile update: ' . $e->getMessage());
            setFlashMessage('Could not update your profile.', 'error');
        }
    }

    // On error, use the submitted values so the form shows what the user typed.
    $user['full_name']          = $fullName;
    $user['email']              = $email;
    $user['preferred_language'] = $language;
}

// --- Handle password change ---------------------------------------------
if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/student/profile.php');
    }

    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword     = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($currentPassword === '') {
        $passwordErrors['current_password'] = 'Please enter your current password.';
    } elseif (!password_verify($currentPassword, $user['password'])) {
        $passwordErrors['current_password'] = 'Your current password is incorrect.';
    }
    if ($newPassword === '') {
        $passwordErrors['new_password'] = 'Please enter a new password.';
    } elseif (strlen($newPassword) < PASSWORD_MIN_LENGTH) {
        $passwordErrors['new_password'] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
    }
    if ($confirmPassword === '') {
        $passwordErrors['confirm_password'] = 'Please confirm your new password.';
    } elseif ($newPassword !== $confirmPassword) {
        $passwordErrors['confirm_password'] = 'The two passwords do not match.';
    }
    // Prevent setting the same password.
    if (empty($passwordErrors['new_password']) && $currentPassword === $newPassword) {
        $passwordErrors['new_password'] = 'The new password must be different from your current password.';
    }

    if (empty($passwordErrors)) {
        try {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hash, $userId]);
            setFlashMessage('Password changed successfully.', 'success');
            redirect('/quizmaster/student/profile.php');
        } catch (PDOException $e) {
            error_log('Password change: ' . $e->getMessage());
            setFlashMessage('Could not change your password.', 'error');
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="welcome-banner">
    <h1>My Profile</h1>
    <p>Update your personal information and password.</p>
</div>

<div class="grid grid-2">
    <!-- Profile form -->
    <div class="card">
        <h2>Personal Information</h2>
        <?php if (!empty($profileErrors)): ?>
            <div class="alert alert-error">Please fix the errors below.</div>
        <?php endif; ?>
        <form action="/quizmaster/student/profile.php" method="POST" data-validate="true" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="update_profile">

            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" class="form-control"
                       value="<?= escape($user['full_name']) ?>" data-required="true" maxlength="100">
                <?php if (!empty($profileErrors['full_name'])): ?>
                    <div class="form-error"><?= escape($profileErrors['full_name']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Email Address *</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="<?= escape($user['email']) ?>" data-required="true" data-type="email">
                <?php if (!empty($profileErrors['email'])): ?>
                    <div class="form-error"><?= escape($profileErrors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="preferred_language">Preferred Language</label>
                <select id="preferred_language" name="preferred_language" class="form-control">
                    <?php foreach (SUPPORTED_LANGUAGES as $code => $label): ?>
                        <option value="<?= escape($code) ?>" <?= $user['preferred_language'] === $code ? 'selected' : '' ?>>
                            <?= escape($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>

    <!-- Password form -->
    <div class="card">
        <h2>Change Password</h2>
        <?php if (!empty($passwordErrors)): ?>
            <div class="alert alert-error">Please fix the errors below.</div>
        <?php endif; ?>
        <form action="/quizmaster/student/profile.php" method="POST" data-validate="true" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
                <label for="current_password">Current Password *</label>
                <input type="password" id="current_password" name="current_password" class="form-control"
                       data-required="true">
                <?php if (!empty($passwordErrors['current_password'])): ?>
                    <div class="form-error"><?= escape($passwordErrors['current_password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="new_password">New Password *</label>
                <input type="password" id="new_password" name="new_password" class="form-control"
                       data-required="true" minlength="<?= PASSWORD_MIN_LENGTH ?>">
                <div class="form-hint">Minimum <?= PASSWORD_MIN_LENGTH ?> characters.</div>
                <?php if (!empty($passwordErrors['new_password'])): ?>
                    <div class="form-error"><?= escape($passwordErrors['new_password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm New Password *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                       data-required="true">
                <?php if (!empty($passwordErrors['confirm_password'])): ?>
                    <div class="form-error"><?= escape($passwordErrors['confirm_password']) ?></div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary">Change Password</button>
        </form>
    </div>
</div>

<div class="mt-5">
    <a href="/quizmaster/student/dashboard.php" class="btn btn-outline">&larr; Back to Dashboard</a>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
