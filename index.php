<?php
/**
 * index.php
 * ---------
 * Public homepage for QuizMaster.
 * Shows a hero section, feature cards, and available subject categories.
 */
require_once __DIR__ . '/config/app.php';

$pageTitle = 'Home';
$activePage = 'home';

// Fetch active categories to show on the homepage.
try {
    $stmt = db()->prepare('SELECT * FROM categories WHERE status = ? ORDER BY id');
    $stmt->execute(['active']);
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Homepage categories: ' . $e->getMessage());
    $categories = [];
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero section -->
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <h1><?= APP_NAME ?></h1>
            <p class="hero-tagline"><?= APP_TAGLINE ?></p>
            <p class="hero-desc">
                Test your knowledge across academic subjects with timed quizzes,
                instant scoring, and detailed answer reviews. Built for students
                who want to practice and improve.
            </p>
            <div class="hero-actions">
                <a href="/quizmaster/register.php" class="btn btn-primary btn-lg">Get Started</a>
                <a href="/quizmaster/login.php" class="btn btn-outline btn-lg">Student Login</a>
            </div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <div class="hero-card-stack">
                <div class="hero-card hero-card-1">
                    <span class="hero-q">Q</span>
                    <p>What does CSS stand for?</p>
                </div>
                <div class="hero-card hero-card-2">
                    <span class="hero-q">Q</span>
                    <p>Which function hashes a password in PHP?</p>
                </div>
                <div class="hero-card hero-card-3">
                    <span class="hero-check">&#10003;</span>
                    <p>Cascading Style Sheets</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Feature cards -->
<section class="section">
    <div class="container">
        <h2 class="section-title">Why QuizMaster?</h2>
        <div class="grid grid-3">
            <div class="card feature-card">
                <div class="feature-icon">&#9201;</div>
                <h3>Timed Quizzes</h3>
                <p>Each quiz has a countdown timer. The server enforces the real time limit, so it's always fair.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon">&#9889;</div>
                <h3>Instant Scoring</h3>
                <p>Your answers are checked against the database the moment you submit. See your score right away.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon">&#128221;</div>
                <h3>Answer Review</h3>
                <p>After each quiz, review every question with the correct answer and an explanation.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon">&#127760;</div>
                <h3>Bilingual Support</h3>
                <p>Quiz titles, questions, and explanations are available in both English and Bengali.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon">&#128202;</div>
                <h3>Result History</h3>
                <p>Track your progress over time. See all your past attempts, scores, and pass/fail status.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon">&#128274;</div>
                <h3>Secure &amp; Private</h3>
                <p>Passwords are hashed, forms are CSRF-protected, and your results are yours alone to see.</p>
            </div>
        </div>
    </div>
</section>

<!-- Available categories -->
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title">Available Subjects</h2>
        <?php if (empty($categories)): ?>
            <div class="empty-state">
                <h3>No categories yet</h3>
                <p>Categories will appear here once an administrator adds them.</p>
            </div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($categories as $cat): ?>
                    <div class="card category-card">
                        <span class="category-badge"><?= escape(localizedText($cat['name_en'], $cat['name_bn'])) ?></span>
                        <p class="category-desc"><?= escape(localizedText($cat['description_en'], $cat['description_bn'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Admin login link -->
<section class="section">
    <div class="container text-center">
        <p class="text-muted">
            Are you an administrator?
            <a href="/quizmaster/admin/login.php">Log in to the admin panel</a>
        </p>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
