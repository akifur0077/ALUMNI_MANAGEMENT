<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your form session expired. Please reload the page and try again.';
    }
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors[] = 'Enter both your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    } else {
        [$success, $message] = attempt_login($email, $password);
        if ($success) {
            set_flash($message, str_contains($message, 'pending') ? 'info' : 'success');
            redirect('index.php');
        }
        $errors[] = $message;
    }
}

$pageTitle = 'Log In';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head"><div><span class="eyebrow">Welcome back</span><h1>Log in</h1><p class="lead">Access your profile, post opportunities and RSVP for events.</p></div></div>

    <div class="auth-single">
        <section class="card">
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="flash flash-error mb-2"><div><strong>Could not log in:</strong><ul class="mb-0 mt-1"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
                <?php endif; ?>
                <form method="post" action="<?= e(url('login.php')) ?>" autocomplete="off">
                    <?= csrf_input() ?>
                    <div class="form-group"><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" autocomplete="off" required value="<?= e($email) ?>"></div>
                    <div class="form-group"><label class="form-label" for="password">Password</label><input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required></div>
                    <div class="form-actions" style="border-top:0;margin-top:0;padding-top:0"><button class="btn btn-primary" type="submit">Log in</button><a class="btn btn-ghost" href="<?= e(url('index.php')) ?>">Cancel</a></div>
                </form>
                <div class="divider">New here?</div>
                <p class="mb-0">Create an alumni account to join the directory. <a href="<?= e(url('register.php')) ?>">Register now &rarr;</a></p>
            </div>
        </section>
    </div>
</div>

<?php if ($_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
<script>
/* Browsers may auto-fill saved credentials after the page loads. Clear them on a fresh visit. */
window.addEventListener('load', function () {
    setTimeout(function () {
        var email = document.getElementById('email');
        var password = document.getElementById('password');
        if (email) { email.value = ''; }
        if (password) { password.value = ''; }
    }, 150);
});
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
