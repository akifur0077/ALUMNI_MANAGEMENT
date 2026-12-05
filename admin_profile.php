<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$sessionUser = current_user();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('Invalid security token. Please try again.', 'error');
        redirect('admin_profile.php');
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'update_account') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));

        if ($name === '' || mb_strlen($name) > 120) {
            $errors[] = 'Please enter a name of 120 characters or fewer.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors[] = 'Please enter a valid email address of 190 characters or fewer.';
        }

        if (!$errors) {
            $check = db()->prepare('SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1');
            $check->execute([':email' => $email, ':id' => (int) $sessionUser['id']]);
            if ($check->fetch()) {
                $errors[] = 'That email address is already used by another account.';
            }
        }

        if (!$errors) {
            try {
                db()->beginTransaction();
                $update = db()->prepare('UPDATE users SET name = :name, email = :email WHERE id = :id');
                $update->execute([
                    ':name'  => $name,
                    ':email' => $email,
                    ':id'    => (int) $sessionUser['id'],
                ]);
                $syncProfile = db()->prepare('UPDATE alumni SET email = :email, updated_at = NOW() WHERE user_id = :id');
                $syncProfile->execute([':email' => $email, ':id' => (int) $sessionUser['id']]);
                db()->commit();
            } catch (PDOException $exception) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                $errors[] = 'Account details could not be saved. Please try again.';
            }

            if (!$errors) {
                set_flash('Account details updated.');
                redirect('admin_profile.php');
            }
        }
    } elseif ($action === 'upload_photo') {
        $file = $_FILES['photo'] ?? null;
        $maxBytes = 2 * 1024 * 1024;

        if (!$file || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errors[] = 'Please choose an image to upload.';
        } elseif ((int) ($file['size'] ?? 0) > $maxBytes) {
            $errors[] = 'The image must be 2 MB or smaller.';
        } elseif (!is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            $errors[] = 'The upload could not be verified. Please try again.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string) $finfo->file((string) $file['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp',
            ];

            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG, GIF and WebP images are allowed.';
            } else {
                $newPhoto = 'admin_' . (int) $sessionUser['id'] . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                $destination = __DIR__ . '/assets/uploads/' . $newPhoto;

                if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
                    $errors[] = 'The photo could not be saved. Check that assets/uploads/ is writable.';
                } else {
                    $oldStmt = db()->prepare('SELECT photo FROM users WHERE id = :id LIMIT 1');
                    $oldStmt->execute([':id' => (int) $sessionUser['id']]);
                    $oldPhoto = (string) ($oldStmt->fetchColumn() ?: '');

                    $save = db()->prepare('UPDATE users SET photo = :photo WHERE id = :id');
                    $save->execute([':photo' => $newPhoto, ':id' => (int) $sessionUser['id']]);

                    if ($oldPhoto !== '' && $oldPhoto !== $newPhoto && strpos($oldPhoto, 'admin_') === 0) {
                        $oldFile = __DIR__ . '/assets/uploads/' . basename($oldPhoto);
                        if (is_file($oldFile)) {
                            unlink($oldFile);
                        }
                    }

                    set_flash('Profile photo updated.');
                    redirect('admin_profile.php');
                }
            }
        }
    } elseif ($action === 'remove_photo') {
        $oldStmt = db()->prepare('SELECT photo FROM users WHERE id = :id LIMIT 1');
        $oldStmt->execute([':id' => (int) $sessionUser['id']]);
        $oldPhoto = (string) ($oldStmt->fetchColumn() ?: '');

        $clear = db()->prepare('UPDATE users SET photo = NULL WHERE id = :id');
        $clear->execute([':id' => (int) $sessionUser['id']]);

        if ($oldPhoto !== '' && strpos($oldPhoto, 'admin_') === 0) {
            $oldFile = __DIR__ . '/assets/uploads/' . basename($oldPhoto);
            if (is_file($oldFile)) {
                unlink($oldFile);
            }
        }

        set_flash('Profile photo removed.');
        redirect('admin_profile.php');
    } else {
        set_flash('Unknown action. Please try again.', 'error');
        redirect('admin_profile.php');
    }

    if ($errors) {
        set_flash(implode(' ', $errors), 'error');
        redirect('admin_profile.php');
    }
}

$stmt = db()->prepare(
    'SELECT id, name, email, role, status, photo, created_at, updated_at
     FROM users WHERE id = :id LIMIT 1'
);
$stmt->execute([':id' => (int) $sessionUser['id']]);
$account = $stmt->fetch() ?: $sessionUser;

$statsStmt = db()->prepare(
    "SELECT
        (SELECT COUNT(*) FROM users WHERE status = 'pending') AS pending_members,
        (SELECT COUNT(*) FROM jobs WHERE status = 'pending') AS pending_jobs,
        (SELECT COUNT(*) FROM events WHERE status = 'pending') AS pending_events,
        (SELECT COUNT(*) FROM alumni a JOIN users u ON u.id = a.user_id WHERE u.status = 'approved') AS approved_alumni,
        (SELECT COUNT(*) FROM jobs) AS total_jobs,
        (SELECT COUNT(*) FROM events) AS total_events"
);
$statsStmt->execute();
$stats = $statsStmt->fetch();

$pageTitle = 'My Account';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div>
            <span class="eyebrow">Account</span>
            <h1><?= e($account['name']) ?></h1>
            <p class="lead">Your association account details<?= is_admin() ? ' and administrator overview.' : '.' ?></p>
        </div>
        <div class="page-head-actions">
            <?php if (is_admin()): ?><a class="btn btn-primary" href="<?= e(url('admin.php')) ?>">Open admin console</a><?php endif; ?>
            <a class="btn btn-ghost" href="<?= e(url('index.php')) ?>">&larr; Home</a>
        </div>
    </div>

    <div class="grid profile-layout">
        <div class="stack">
            <section class="card">
                <div class="profile-header">
                    <span class="avatar avatar-lg">
                        <?php if (!empty($account['photo'])): ?>
                            <img src="<?= e(url('assets/uploads/' . $account['photo'])) ?>" alt="<?= e($account['name']) ?>">
                        <?php else: ?>
                            <?= initials((string) $account['name']) ?>
                        <?php endif; ?>
                    </span>
                    <div>
                        <h1><?= e($account['name']) ?></h1>
                        <p class="muted mb-0"><?= e($account['email']) ?></p>
                        <div class="profile-meta mt-2">
                            <span class="badge <?= $account['role'] === 'admin' ? 'badge-info' : 'badge-neutral' ?>"><?= e(ucfirst((string) $account['role'])) ?></span>
                            <span class="badge <?= $account['status'] === 'approved' ? 'badge-success' : 'badge-warning' ?>"><?= e(ucfirst((string) $account['status'])) ?></span>
                        </div>
                    </div>
                </div>
                <div class="card-body" style="border-top:1px solid var(--line)">
                    <h2>Account information</h2>
                    <div class="detail-list mt-2">
                        <div class="detail-item"><span class="detail-label">Full name</span><span class="detail-value"><?= e($account['name']) ?></span></div>
                        <div class="detail-item"><span class="detail-label">Email address</span><span class="detail-value"><a href="mailto:<?= e($account['email']) ?>"><?= e($account['email']) ?></a></span></div>
                        <div class="detail-item"><span class="detail-label">Account role</span><span class="detail-value"><?= $account['role'] === 'admin' ? 'Administrator' : 'Alumni member' ?></span></div>
                        <div class="detail-item"><span class="detail-label">Approval status</span><span class="detail-value"><?= e(ucfirst((string) $account['status'])) ?></span></div>
                        <div class="detail-item"><span class="detail-label">Account ID</span><span class="detail-value">#<?= (int) $account['id'] ?></span></div>
                        <div class="detail-item"><span class="detail-label">Profile photo</span><span class="detail-value"><?= !empty($account['photo']) ? 'Uploaded' : 'Not set (initials shown)' ?></span></div>
                        <div class="detail-item"><span class="detail-label">Member since</span><span class="detail-value"><?= e(format_date($account['created_at'])) ?></span></div>
                        <div class="detail-item"><span class="detail-label">Last updated</span><span class="detail-value"><?= e(format_date($account['updated_at'], 'M j, Y g:i A')) ?></span></div>
                        <div class="detail-item"><span class="detail-label">Password</span><span class="detail-value muted">Stored securely as a hash</span></div>
                    </div>
                </div>
            </section>

            <?php if ($account['role'] === 'admin'): ?>
                <section class="demo-box">
                    <h3>Administrator access</h3>
                    <p class="mb-0">As an administrator you can approve new members, moderate jobs and events, and manage roles from the admin console. Anything you post goes live immediately.</p>
                </section>
            <?php endif; ?>

            <section class="card" id="account-settings">
                <div class="card-body">
                    <h2>Edit account</h2>
                    <p class="small muted">Update your display name and email address, or upload a profile photo. Your initials are shown until a photo is added.</p>

                    <form class="stack mt-2" method="post" action="<?= e(url('admin_profile.php')) ?>">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="update_account">
                        <div class="form-group">
                            <label class="form-label" for="admin_name">Full name</label>
                            <input class="form-control" id="admin_name" name="name" type="text" maxlength="120" required value="<?= e($account['name']) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="admin_email">Email address</label>
                            <input class="form-control" id="admin_email" name="email" type="email" maxlength="190" required value="<?= e($account['email']) ?>">
                        </div>
                        <div><button class="btn btn-primary" type="submit">Save account details</button></div>
                    </form>

                    <hr style="border:0;border-top:1px solid var(--line);margin:1.25rem 0">

                    <h3>Profile photo</h3>
                    <?php if (!empty($account['photo'])): ?>
                        <div class="mb-2">
                            <span class="avatar"><img src="<?= e(url('assets/uploads/' . $account['photo'])) ?>" alt="Current admin photo"></span>
                            <span class="small muted">Current photo</span>
                        </div>
                    <?php else: ?>
                        <p class="small muted">No photo uploaded yet.</p>
                    <?php endif; ?>

                    <form class="stack" method="post" enctype="multipart/form-data" action="<?= e(url('admin_profile.php')) ?>">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="upload_photo">
                        <div class="form-group">
                            <label class="form-label" for="admin_photo">Choose image (JPG, PNG, GIF or WebP · max 2 MB)</label>
                            <input class="form-control" id="admin_photo" name="photo" type="file" accept="image/jpeg,image/png,image/gif,image/webp" required>
                        </div>
                        <div><button class="btn btn-accent" type="submit">Upload photo</button></div>
                    </form>

                    <?php if (!empty($account['photo'])): ?>
                        <form class="mt-2" method="post" action="<?= e(url('admin_profile.php')) ?>">
                            <?= csrf_input() ?>
                            <input type="hidden" name="action" value="remove_photo">
                            <button class="btn btn-danger btn-sm" type="submit">Remove photo</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <aside class="stack">
            <?php if (is_admin()): ?>
                <section class="card">
                    <div class="card-body">
                        <h3>Overview</h3>
                        <div class="detail-list" style="grid-template-columns:1fr">
                            <div class="detail-item"><span class="detail-label">Pending members</span><span class="detail-value"><?= (int) $stats['pending_members'] ?></span></div>
                            <div class="detail-item"><span class="detail-label">Jobs to review</span><span class="detail-value"><?= (int) $stats['pending_jobs'] ?></span></div>
                            <div class="detail-item"><span class="detail-label">Events to review</span><span class="detail-value"><?= (int) $stats['pending_events'] ?></span></div>
                            <div class="detail-item"><span class="detail-label">Approved alumni</span><span class="detail-value"><?= (int) $stats['approved_alumni'] ?></span></div>
                            <div class="detail-item"><span class="detail-label">Total jobs / events</span><span class="detail-value"><?= (int) $stats['total_jobs'] ?> / <?= (int) $stats['total_events'] ?></span></div>
                        </div>
                        <a class="btn btn-accent btn-sm mt-2" href="<?= e(url('admin.php')) ?>">Go to admin console</a>
                    </div>
                </section>
            <?php else: ?>
                <section class="card">
                    <div class="card-body">
                        <h3>Your alumni profile</h3>
                        <p class="small muted">Your public alumni profile contains your batch, department, workplace and contact details.</p>
                        <a class="btn btn-outline btn-sm" href="<?= e(url('profile.php')) ?>">View my profile</a>
                    </div>
                </section>
            <?php endif; ?>

            <section class="card">
                <div class="card-body-sm"><h3>Quick links</h3></div>
                <div class="card-body-sm stack" style="gap:.5rem">
                    <a href="<?= e(url('alumni.php')) ?>">Alumni directory</a>
                    <a href="<?= e(url('jobs.php')) ?>">Job board</a>
                    <a href="<?= e(url('events.php')) ?>">Events &amp; RSVP</a>
                    <?php if (is_admin()): ?><a href="<?= e(url('admin.php?tab=jobs')) ?>">Moderate jobs</a><?php endif; ?>
                    <a href="<?= e(url('logout.php')) ?>">Log out</a>
                </div>
            </section>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
