<?php
/**
 * includes/footer.php
 * ------------------
 * Shared bottom of every page. Closes the main content area and
 * the <body> and <html> tags, then loads the JavaScript files.
 */
?>
    </div><!-- /.container -->
</main><!-- /.page-content -->

<footer class="site-footer">
    <div class="container footer-inner">
        <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. Built in HTML,CSS,PHP for web Engineering lab.</p>
        <nav class="footer-nav">
            <a href="/quizmaster/about.php">About</a>
            <a href="/quizmaster/contact.php">Contact</a>
            <?php if (isAdmin()): ?>
                <a href="/quizmaster/admin/login.php">Admin</a>
            <?php endif; ?>
        </nav>
    </div>
</footer>

<!-- JavaScript files -->
<script src="/quizmaster/assets/js/app.js"></script>
<script src="/quizmaster/assets/js/validation.js"></script>
<?php if (!empty($extraScripts)): ?>
    <?php foreach ((array) $extraScripts as $js): ?>
        <script src="<?= escape($js) ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
