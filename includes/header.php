<?php
/**
 * includes/header.php
 * -------------------
 * Shared top of every page: doctype, <head>, nav bar, and the
 * opening of the main content area.
 *
 * Pages set $pageTitle and $activePage BEFORE including this file:
 *     $pageTitle = 'Login';
 *     require_once __DIR__ . '/../includes/header.php';
 */
?>
<!DOCTYPE html>
<html lang="<?= escape(getCurrentLanguage()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escape($pageTitle ?? 'Home') ?> - <?= APP_NAME ?></title>

    <!-- Global styles -->
    <link rel="stylesheet" href="/quizmaster/assets/css/style.css">
    <!-- Page-specific stylesheets (optional, set by the page) -->
    <?php if (!empty($extraStyles)): ?>
        <?php foreach ((array) $extraStyles as $css): ?>
            <link rel="stylesheet" href="<?= escape($css) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="/quizmaster/index.php" class="brand">
            <span class="brand-mark">Q</span>
            <span class="brand-name"><?= APP_NAME ?></span>
        </a>

        <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="main-nav" id="mainNav">
            <a href="/quizmaster/index.php" class="<?= ($activePage ?? '') === 'home' ? 'active' : '' ?>">Home</a>
            <a href="/quizmaster/about.php" class="<?= ($activePage ?? '') === 'about' ? 'active' : '' ?>">About</a>
            <a href="/quizmaster/contact.php" class="<?= ($activePage ?? '') === 'contact' ? 'active' : '' ?>">Contact</a>

            <?php if (isStudent()): ?>
                <a href="/quizmaster/student/dashboard.php" class="<?= ($activePage ?? '') === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="/quizmaster/student/quiz_list.php" class="<?= ($activePage ?? '') === 'quizzes' ? 'active' : '' ?>">Quizzes</a>
                <a href="/quizmaster/student/result_history.php" class="<?= ($activePage ?? '') === 'history' ? 'active' : '' ?>">Results</a>
                <a href="/quizmaster/student/profile.php" class="<?= ($activePage ?? '') === 'profile' ? 'active' : '' ?>">Profile</a>
                <a href="/quizmaster/logout.php" class="nav-link-logout">Logout</a>
            <?php elseif (isAdmin()): ?>
                <a href="/quizmaster/admin/dashboard.php" class="<?= ($activePage ?? '') === 'admin-dashboard' ? 'active' : '' ?>">Admin</a>
                <a href="/quizmaster/admin/logout.php" class="nav-link-logout">Logout</a>
            <?php else: ?>
                <a href="/quizmaster/login.php" class="nav-link-login">Login</a>
                <a href="/quizmaster/register.php" class="btn btn-primary btn-sm">Register</a>
                <a href="/quizmaster/admin/login.php" class="nav-link-admin">Admin Login</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="page-content">
    <div class="container">
        <?= displayFlashMessages() ?>
