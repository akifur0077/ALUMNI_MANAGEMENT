<?php
/** Shared HTML header. Expects auth.php to be loaded first. */
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$user = current_user();
$accountUrl = is_admin() ? url('admin_profile.php') : url('profile.php');
$avatar = $user ? ($user['account_photo'] ?: ($user['alumni_photo'] ?? '')) : '';
$pageTitle = $pageTitle ?? 'Alumni Association';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Alumni Association Management System — directory, jobs and events.">
    <title><?= e($pageTitle) ?> · Alumni Association</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>">
            <span class="brand-mark">AA</span>
            <span class="brand-text">Alumni<span>Association</span></span>
        </a>

        <nav class="main-nav" aria-label="Main navigation">
            <a class="<?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= e(url('index.php')) ?>">Home</a>
            <a class="<?= $currentPage === 'alumni.php' || $currentPage === 'profile.php' || $currentPage === 'edit_profile.php' ? 'active' : '' ?>" href="<?= e(url('alumni.php')) ?>">Directory</a>
            <a class="<?= $currentPage === 'jobs.php' || $currentPage === 'post_job.php' ? 'active' : '' ?>" href="<?= e(url('jobs.php')) ?>">Jobs</a>
            <a class="<?= $currentPage === 'events.php' || $currentPage === 'create_event.php' ? 'active' : '' ?>" href="<?= e(url('events.php')) ?>">Events</a>
            <?php if ($user && is_admin()): ?>
                <a class="<?= $currentPage === 'admin.php' ? 'active' : '' ?>" href="<?= e(url('admin.php')) ?>">Admin</a>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <?php if ($user): ?>
                <a class="avatar avatar-sm" href="<?= e($accountUrl) ?>" title="My account">
                    <?php if (!empty($avatar)): ?>
                        <img src="<?= e(url('assets/uploads/' . $avatar)) ?>" alt="<?= e($user['name']) ?>">
                    <?php else: ?>
                        <?= initials((string) $user['name']) ?>
                    <?php endif; ?>
                </a>
                <a class="user-name" href="<?= e($accountUrl) ?>" title="View account information"><?= e($user['name']) ?></a>
                <?php if ($user['status'] === 'pending'): ?><span class="badge badge-warning">Pending</span><?php endif; ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('logout.php')) ?>">Log out</a>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('login.php')) ?>">Log in</a>
                <a class="btn btn-primary btn-sm" href="<?= e(url('register.php')) ?>">Join the network</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?php
$messages = take_flash();
if ($messages): ?>
    <div class="container flash-stack">
        <?php foreach ($messages as $message): ?>
            <div class="flash flash-<?= e($message['type']) ?>" role="status">
                <span><?= e($message['message']) ?></span>
                <button type="button" class="flash-close" aria-label="Dismiss" onclick="this.parentElement.remove()">&times;</button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main class="site-main">
