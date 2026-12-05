</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <strong>Alumni Association</strong>
            <p class="muted">Stay connected. Share opportunities. Give back.</p>
        </div>
        <nav class="footer-links" aria-label="Footer navigation">
            <a href="<?= e(url('index.php')) ?>">Home</a>
            <a href="<?= e(url('alumni.php')) ?>">Directory</a>
            <a href="<?= e(url('jobs.php')) ?>">Jobs</a>
            <a href="<?= e(url('events.php')) ?>">Events</a>
            <?php if (is_logged_in()): ?>
                <a href="<?= e(url(is_admin() ? 'admin_profile.php' : 'profile.php')) ?>">My account</a>
                <a href="<?= e(url(is_admin() ? 'admin_profile.php#account-settings' : 'edit_profile.php')) ?>"><?= is_admin() ? 'Edit account' : 'Edit profile' ?></a>
            <?php endif; ?>
        </nav>
        <p class="muted">&copy; <?= date('Y') ?> Alumni Association · Built with PHP, MySQL and CSS</p>
    </div>
</footer>
</body>
</html>
