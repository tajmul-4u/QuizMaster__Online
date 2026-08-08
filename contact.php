<?php
/**
 * contact.php
 * -----------
 * Public contact page with a simple contact form.
 * The form is protected with a CSRF token. In this beginner version
 * the message is shown back to the user; it is not emailed.
 * A real deployment would send the message via mail() or an API.
 */
require_once __DIR__ . '/config/app.php';

$pageTitle = 'Contact';
$activePage = 'contact';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlashMessage('Security token expired. Please try again.', 'error');
        redirect('/quizmaster/contact.php');
    }

    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Please enter your name.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Name must be 100 characters or fewer.';
    }
    if (!validateEmail($email)) {
        $errors['email'] = 'Please enter a valid email address.';
    }
    if ($message === '') {
        $errors['message'] = 'Please enter a message.';
    } elseif (mb_strlen($message) > 2000) {
        $errors['message'] = 'Message must be 2000 characters or fewer.';
    }

    if (empty($errors)) {
        setFlashMessage('Thank you, ' . $name . '. Your message has been received.', 'success');
        redirect('/quizmaster/contact.php');
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Contact hero -->
<section class="hero hero-about">
    <div class="container hero-inner">
        <div class="hero-text">
            <h1>Contact Us</h1>
            <p class="hero-tagline">We would love to hear from you</p>
            <p class="hero-desc">
                Have a question, suggestion, or found a bug? Fill out the form below
                and we will get back to you as soon as possible.
            </p>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="grid grid-2">
            <!-- Info panel -->
            <div class="contact-info">
                <div class="card">
                    <h3>Get in Touch</h3>
                    <p class="text-muted">Use the form to send us a message. We typically respond within 1-2 business days.</p>

                    <ul class="contact-detail-list">
                        <li>
                            <span class="contact-detail-icon">&#9993;</span>
                            <div>
                                <span class="contact-detail-label">Email</span>
                                <span class="contact-detail-value">support@tajmul.com</span>
                            </div>
                        </li>
                        <li>
                            <span class="contact-detail-icon">&#128205;</span>
                            <div>
                                <span class="contact-detail-label">Project</span>
                                <span class="contact-detail-value">QuizMaster - HTML,CSS,PHP Learning LAB Project</span>
                            </div>
                        </li>
                        <li>
                            <span class="contact-detail-icon">&#9201;</span>
                            <div>
                                <span class="contact-detail-label">Hours</span>
                                <span class="contact-detail-value">Mon - Fri, 9:00 AM - 5:00 PM</span>
                            </div>
                        </li>
                    </ul>
                </div>

                <div class="card mt-4">
                    <h3>FAQ</h3>
                    <details class="faq-item">
                        <summary>How do I register as a student?</summary>
                        <p>Click "Register" in the top navigation, fill in your name, email, and password, and you are ready to take quizzes.</p>
                    </details>
                    <details class="faq-item">
                        <summary>Are the quizzes timed?</summary>
                        <p>Yes. Each quiz has a countdown timer set by the administrator. The server enforces the real time limit for fairness.</p>
                    </details>
                    <details class="faq-item">
                        <summary>Can I see my past results?</summary>
                        <p>Yes. After logging in, go to "Results" in the navigation to see your full attempt history and detailed answer reviews.</p>
                    </details>
                    <details class="faq-item">
                        <summary>Is Bengali supported?</summary>
                        <p>Yes. You can switch your preferred language to Bengali from your profile page after logging in.</p>
                    </details>
                </div>
            </div>

            <!-- Form -->
            <div class="card">
                <h3>Send a Message</h3>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">Please fix the errors below.</div>
                <?php endif; ?>
                <form action="/quizmaster/contact.php" method="POST" data-validate="true" novalidate>
                    <?= csrfField() ?>

                    <div class="form-group">
                        <label for="name">Your Name *</label>
                        <input type="text" id="name" name="name" class="form-control"
                               value="<?= old('name') ?>" data-required="true" maxlength="100">
                        <?php if (!empty($errors['name'])): ?>
                            <div class="form-error"><?= escape($errors['name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input type="email" id="email" name="email" class="form-control"
                               value="<?= old('email') ?>" data-required="true" data-type="email">
                        <?php if (!empty($errors['email'])): ?>
                            <div class="form-error"><?= escape($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="subject">Subject</label>
                        <input type="text" id="subject" name="subject" class="form-control"
                               value="<?= old('subject') ?>" maxlength="200">
                    </div>

                    <div class="form-group">
                        <label for="message">Message *</label>
                        <textarea id="message" name="message" rows="6" class="form-control"
                                  data-required="true"><?= old('message') ?></textarea>
                        <?php if (!empty($errors['message'])): ?>
                            <div class="form-error"><?= escape($errors['message']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
