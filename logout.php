<?php
/**
 * logout.php
 * ----------
 * Destroys the session and sends the user back to the homepage.
 * Works for both students and admins.
 */
require_once __DIR__ . '/config/app.php';

logoutUser();

setFlashMessage('You have been logged out.', 'info');
redirect('/quizmaster/index.php');
