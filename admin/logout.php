<?php
/**
 * admin/logout.php
 * ----------------
 * Destroys the admin session and redirects to the admin login page.
 */
require_once __DIR__ . '/../config/app.php';

logoutUser();

setFlashMessage('You have been logged out.', 'info');
redirect('/quizmaster/admin/login.php');
