<?php
/**
 * includes/auth.php
 * -----------------
 * Authentication helpers for both students and administrators.
 *
 * These functions read the $_SESSION array to find out who is logged in.
 * The "require*" functions redirect away users who are not allowed.
 */

/**
 * Is any user logged in (student or admin)?
 *
 * @return bool
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user']['id']);
}

/**
 * Is the logged-in user an administrator?
 *
 * @return bool
 */
function isAdmin(): bool
{
    return isLoggedIn() && $_SESSION['user']['role'] === 'admin';
}

/**
 * Is the logged-in user a student?
 *
 * @return bool
 */
function isStudent(): bool
{
    return isLoggedIn() && $_SESSION['user']['role'] === 'student';
}

/**
 * Get the logged-in user's id, or null.
 *
 * @return int|null
 */
function currentUserId(): ?int
{
    return $_SESSION['user']['id'] ?? null;
}

/**
 * If no one is logged in, send them to the login page.
 * Used at the top of protected pages.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        setFlashMessage('Please log in to continue.', 'info');
        redirect('/quizmaster/login.php');
    }
}

/**
 * If the logged-in user is NOT an admin, send them away.
 * Used at the top of every admin page.
 */
function requireAdmin(): void
{
    if (!isAdmin()) {
        setFlashMessage('You do not have permission to view that page.', 'error');
        redirect('/quizmaster/admin/login.php');
    }
}

/**
 * If the logged-in user is NOT a student, send them away.
 * Used at the top of every student page.
 */
function requireStudent(): void
{
    if (!isStudent()) {
        setFlashMessage('You do not have permission to view that page.', 'error');
        redirect('/quizmaster/login.php');
    }
}

/**
 * Save the user's basic info into the session after a successful login.
 * We regenerate the session id to prevent session fixation attacks.
 *
 * @param array $user  A row from the users table.
 */
function loginUser(array $user): void
{
    // Regenerate the session id for security after login.
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id'                 => (int) $user['id'],
        'full_name'          => $user['full_name'],
        'email'              => $user['email'],
        'role'               => $user['role'],
        'preferred_language' => $user['preferred_language'] ?? 'en',
    ];
}

/**
 * Destroy the session completely (logout).
 */
function logoutUser(): void
{
    // Unset all session variables.
    $_SESSION = [];

    // Delete the session cookie from the browser if it exists.
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'] ?? '',
            $params['secure'] ?? false,
            $params['httponly'] ?? false
        );
    }

    // Finally destroy the session data on the server.
    session_destroy();
}
