<?php
/**
 * about.php
 * ---------
 * Public "About" page describing the QuizMaster project.
 */
require_once __DIR__ . '/config/app.php';

$pageTitle = 'About';
$activePage = 'about';

// Pull live stats for the about page.
try {
    $stmt = db()->query("SELECT COUNT(*) AS cnt FROM quizzes WHERE status = 'published'");
    $publishedQuizzes = (int) $stmt->fetch()['cnt'];

    $stmt = db()->query('SELECT COUNT(*) AS cnt FROM questions');
    $totalQuestions = (int) $stmt->fetch()['cnt'];

    $stmt = db()->query("SELECT COUNT(*) AS cnt FROM categories WHERE status = 'active'");
    $totalCategories = (int) $stmt->fetch()['cnt'];

    $stmt = db()->query("SELECT COUNT(*) AS cnt FROM users WHERE role = 'student'");
    $totalStudents = (int) $stmt->fetch()['cnt'];
} catch (PDOException $e) {
    error_log('About page stats: ' . $e->getMessage());
    $publishedQuizzes = $totalQuestions = $totalCategories = $totalStudents = 0;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- About hero -->
<section class="hero hero-about">
    <div class="container hero-inner">
        <div class="hero-text">
            <h1>About <?= APP_NAME ?></h1>
            <p class="hero-tagline"><?= APP_TAGLINE ?></p>
            <p class="hero-desc">
                <?= APP_NAME ?> is a beginner-friendly online quiz platform built with HTML,CSS,
                PHP 8 and MySQL. It helps students practice academic subjects through
                timed quizzes with instant scoring and detailed answer reviews.
            </p>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <div class="about-hero-badge">
                <span class="about-hero-num"><?= $totalQuestions ?></span>
                <span class="about-hero-label">Questions &amp; counting</span>
            </div>
        </div>
    </div>
</section>

<!-- Live stats -->
<section class="section">
    <div class="container">
        <div class="stat-grid">
            <div class="stat-card"><div class="stat-value"><?= $totalCategories ?></div><div class="stat-label">Subjects</div></div>
            <div class="stat-card stat-success"><div class="stat-value"><?= $publishedQuizzes ?></div><div class="stat-label">Published Quizzes</div></div>
            <div class="stat-card stat-info"><div class="stat-value"><?= $totalQuestions ?></div><div class="stat-label">Questions</div></div>
            <div class="stat-card stat-warning"><div class="stat-value"><?= $totalStudents ?></div><div class="stat-label">Students</div></div>
        </div>
    </div>
</section>

<!-- Who is it for -->
<section class="section section-alt">
    <div class="container">
        <h2 class="section-title">Who is it for?</h2>
        <div class="grid grid-2">
            <div class="card feature-card">
                <div class="feature-icon">&#127891;</div>
                <h3>Students</h3>
                <p>Register, choose a subject, take a timed quiz, and review every answer with explanations. Track your progress over time with result history.</p>
            </div>
            <div class="card feature-card">
                <div class="feature-icon">&#128737;</div>
                <h3>Administrators</h3>
                <p>Create categories, build quizzes, add bilingual questions, manage students, and view all results from a dedicated admin panel.</p>
            </div>
        </div>
    </div>
</section>

<!-- Supported subjects -->
<section class="section">
    <div class="container">
        <h2 class="section-title">Supported Subjects</h2>
        <div class="grid grid-3">
            <div class="card feature-card"><div class="feature-icon">&#128187;</div><h3>Operating Systems</h3><p>Processes, scheduling, memory, and file systems.</p></div>
            <div class="card feature-card"><div class="feature-icon">&#127760;</div><h3>Computer Networks</h3><p>OSI model, TCP/IP, routing, and protocols.</p></div>
            <div class="card feature-card"><div class="feature-icon">&#128451;</div><h3>Database Systems</h3><p>SQL, normalization, transactions, and indexing.</p></div>
            <div class="card feature-card"><div class="feature-icon">&#128187;</div><h3>PHP Programming</h3><p>Variables, loops, functions, PDO, and security.</p></div>
            <div class="card feature-card"><div class="feature-icon">&#128196;</div><h3>HTML &amp; CSS</h3><p>Markup, layout, selectors, and responsive design.</p></div>
            <div class="card feature-card"><div class="feature-icon">&#127757;</div><h3>And More</h3><p>Admins can create new categories and quizzes anytime.</p></div>
        </div>
    </div>
</section>

<!-- Technology + Security -->
<section class="section section-alt">
    <div class="container">
        <div class="grid grid-2">
            <div>
                <h2 class="section-title" style="text-align:left">Technology Used</h2>
                <ul class="feature-list">
                    <li>PHP 8+ with PDO prepared statements</li>
                    <li>MySQL 8+ with InnoDB and utf8mb4</li>
                    <li>HTML5, CSS3, and vanilla JavaScript</li>
                    <li>Apache via XAMPP or WAMP</li>
                </ul>
            </div>
            <div>
                <h2 class="section-title" style="text-align:left">Security Features</h2>
                <ul class="feature-list">
                    <li>Password hashing with <code>password_hash()</code></li>
                    <li>CSRF protection on all POST forms</li>
                    <li>Server-side validation and output escaping</li>
                    <li>Role-based access control for students and admins</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
