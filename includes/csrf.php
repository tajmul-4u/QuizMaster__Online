<?php
/**
 * includes/csrf.php
 * -----------------
 * CSRF (Cross-Site Request Forgery) protection.
 *
 * A CSRF token is a random string stored in the session and placed
 * inside every POST form as a hidden field. When the form is submitted
 * we check that the sent token matches the one in the session.
 * If they differ (or the token is missing) we reject the request.
 *
 * This stops another website from forging a POST request in a
 * logged-in user's browser.
 */

/**
 * Create a CSRF token for the current session if one does not exist,
 * and return it.
 *
 * @return string
 */
function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        // random_bytes gives a cryptographically secure random string.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Check a submitted token against the session token.
 *
 * @param string|null $token  The value sent in the form.
 * @return bool               True if it matches, false otherwise.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    // hash_equals prevents timing attacks when comparing strings.
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Print the hidden input field that holds the CSRF token.
 * Put this inside every POST form:
 *     <?= csrfField() ?>
 *
 * @return string  HTML for the hidden input.
 */
function csrfField(): string
{
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . escape($token) . '">';
}
