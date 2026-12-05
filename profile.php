<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
$requestedId = $_GET['id'] ?? null;
$profileId = (is_string($requestedId) && ctype_digit($requestedId)) ? (int) $requestedId : (int) ($user['alumni_id'] ?? 0);

if ($profileId <= 0) {
    set_flash('Select an alumni profile from the directory.', 'info');
    redirect('alumni.php');
}

$stmt = db()->prepare(
    "SELECT a.*, u.status AS account_status, u.role AS account_role, u.name AS account_name
     FROM alumni a JOIN users u ON u.id = a.user_id
     WHERE a.id = :id LIMIT 1"
);
$stmt->execute([':id' => $profileId]);
$profile = $stmt->fetch();

if (!$profile) {
    set_flash('That alumni profile does not exist.', 'error');
    redirect('alumni.php');
}

$ownProfile = $user !== null && (int) $user['alumni_id'] === $profileId;
$canView = $profile['account_status'] === 'approved' || $ownProfile || is_admin();
if (!$canView) {
    set_flash('That profile is awaiting admin approval.', 'info');
    redirect('alumni.php');
}

$jobStmt = db()->prepare(
    "SELECT id, title, company, deadline, status FROM jobs
     WHERE user_id = :user_id AND status = 'approved' ORDER BY created_at DESC LIMIT 5"
);
$jobStmt->execute([':user_id' => (int) $profile['user_id']]);
$sharedJobs = $jobStmt->fetchAll();

$eventStmt = db()->prepare(
    "SELECT id, title, event_date, venue FROM events
     WHERE user_id = :user_id AND status = 'approved' ORDER BY event_date DESC LIMIT 5"
);
$eventStmt->execute([':user_id' => (int) $profile['user_id']]);
$hostedEvents = $eventStmt->fetchAll();

$pageTitle = (string) $profile['full_name'];
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div><span class="eyebrow">Alumni profile</span><h1><?= e($profile['full_name']) ?></h1></div>
        <div class="page-head-actions">
            <?php if ($ownProfile): ?>
                <a class="btn btn-primary" href="<?= e(url('edit_profile.php')) ?>">Edit profile</a>
            <?php endif; ?>
            <a class="btn btn-ghost" href="<?= e(url('alumni.php')) ?>">&larr; Back to directory</a>
        </div>
    </div>

    <div class="grid profile-layout">
        <div class="stack">
            <section class="card">
                <div class="profile-header">
                    <span class="avatar avatar-lg">
                        <?php if (!empty($profile['photo'])): ?>
                            <img src="<?= e(url('assets/uploads/' . $profile['photo'])) ?>" alt="<?= e($profile['full_name']) ?>">
                        <?php else: ?>
                            <?= initials((string) $profile['full_name']) ?>
                        <?php endif; ?>
                    </span>
                    <div>
                        <h1><?= e($profile['full_name']) ?></h1>
                        <p class="muted mb-0"><?= e($profile['job_role'] ?: 'Alumni') ?><?= $profile['workplace'] ? ' at ' . e($profile['workplace']) : '' ?></p>
                        <div class="profile-meta mt-2">
                            <span class="badge badge-primary">Class of <?= (int) $profile['batch_year'] ?></span>
                            <span class="badge badge-neutral"><?= e($profile['department']) ?></span>
                            <?php if ($profile['account_status'] === 'pending'): ?><span class="badge badge-warning">Pending approval</span><?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php if ($profile['bio']): ?>
                    <div class="card-body" style="border-top:1px solid var(--line)"><h3>About</h3><p class="mb-0"><?= nl2br(e($profile['bio'])) ?></p></div>
                <?php endif; ?>
            </section>

            <section class="card">
                <div class="card-body">
                    <h2>Profile details</h2>
                    <div class="detail-list mt-2">
                        <div class="detail-item"><span class="detail-label">Student ID</span><span class="detail-value"><?= e($profile['student_id']) ?></span></div>
                        <div class="detail-item"><span class="detail-label">Passing batch</span><span class="detail-value"><?= (int) $profile['batch_year'] ?></span></div>
                        <div class="detail-item"><span class="detail-label">Department</span><span class="detail-value"><?= e($profile['department']) ?></span></div>
                        <div class="detail-item"><span class="detail-label">Current workplace</span><span class="detail-value"><?= e($profile['workplace'] ?: '—') ?></span></div>
                        <div class="detail-item"><span class="detail-label">Designation</span><span class="detail-value"><?= e($profile['job_role'] ?: '—') ?></span></div>
                        <div class="detail-item"><span class="detail-label">City / Country</span><span class="detail-value"><?= e(trim((string) $profile['city'] . ', ' . (string) $profile['country'], ', ') ?: '—') ?></span></div>
                        <?php if ($user || $ownProfile): ?>
                            <div class="detail-item"><span class="detail-label">Email</span><span class="detail-value"><a href="mailto:<?= e($profile['email']) ?>"><?= e($profile['email']) ?></a></span></div>
                            <?php if ($profile['phone']): ?>
                                <div class="detail-item"><span class="detail-label">Phone</span><span class="detail-value"><?= e($profile['phone']) ?></span></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="detail-item"><span class="detail-label">Contact</span><span class="detail-value muted">Log in to see contact details</span></div>
                        <?php endif; ?>
                        <div class="detail-item"><span class="detail-label">Member since</span><span class="detail-value"><?= e(format_date($profile['created_at'])) ?></span></div>
                    </div>
                </div>
            </section>
        </div>

        <aside class="stack">
            <section class="card">
                <div class="card-body">
                    <h3>Community activity</h3>
                    <div class="detail-list" style="grid-template-columns:1fr">
                        <div class="detail-item"><span class="detail-label">Jobs shared</span><span class="detail-value"><?= count($sharedJobs) ?></span></div>
                        <div class="detail-item"><span class="detail-label">Events hosted</span><span class="detail-value"><?= count($hostedEvents) ?></span></div>
                    </div>
                </div>
            </section>
            <?php if ($sharedJobs): ?>
                <section class="card">
                    <div class="card-body-sm"><h3>Jobs shared</h3></div>
                    <div class="card-body-sm">
                        <?php foreach ($sharedJobs as $job): ?>
                            <div class="mb-1"><a href="<?= e(url('jobs.php?id=' . (int) $job['id'])) ?>"><?= e($job['title']) ?></a><div class="small muted"><?= e($job['company']) ?></div></div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            <?php if ($hostedEvents): ?>
                <section class="card">
                    <div class="card-body-sm"><h3>Events hosted</h3></div>
                    <div class="card-body-sm">
                        <?php foreach ($hostedEvents as $event): ?>
                            <div class="mb-1"><a href="<?= e(url('events.php?id=' . (int) $event['id'])) ?>"><?= e($event['title']) ?></a><div class="small muted"><?= e(format_date($event['event_date'])) ?></div></div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            <?php if ($ownProfile): ?>
                <section class="card"><div class="card-body"><h3>Keep in touch</h3><p class="small muted mb-0">Help classmates find you by keeping your workplace, city and photo up to date.</p><a class="btn btn-outline btn-sm mt-2" href="<?= e(url('edit_profile.php')) ?>">Update details</a></div></section>
            <?php endif; ?>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
