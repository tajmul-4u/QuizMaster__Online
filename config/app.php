<?php
/**
 * config/app.php
 * ---------------
 * The one file every page includes first.
 * It loads the configuration, starts the session, and pulls in all
 * shared helper files so the rest of the code can just use them.
 *
 * Typical first line of any page:
 *     require_once __DIR__ . '/../config/app.php';
 */

// Load fixed values (app name, password length, etc.).
require_once __DIR__ . '/constants.php';

// Load the PDO database connection (defines the db() function).
require_once __DIR__ . '/database.php';

// --- Start a session for every request -----------------------------------
// Sessions let us remember the logged-in user between page loads.
// We set the cookie options BEFORE session_start() for better security.
if (session_status() === PHP_SESSION_NONE) {
    // Tell the browser the cookie is only sent over HTTPS (when available).
    // On a local XAMPP (http) this is fine; it still works.
    session_set_cookie_params([
        'httponly' => true,            // JavaScript cannot read the cookie
        'samesite' => 'Lax',           // helps protect against CSRF
    ]);
    session_start();
}

// --- Load shared helper files ---------------------------------------------
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/student_auth.php';
require_once __DIR__ . '/../includes/flash_messages.php';
