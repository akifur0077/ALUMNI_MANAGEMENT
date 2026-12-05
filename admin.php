<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_admin();
$user = current_user();

$tabs = ['pending' => 'Approvals', 'alumni' => 'Alumni', 'jobs' => 'Jobs', 'events' => 'Events'];
$tab = get_query('tab');
if (!isset($tabs[$tab])) {
    $tab = 'pending';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('Your form session expired. Please reload the page and try again.', 'error');
        redirect('admin.php?tab=' . $tab);
    }

    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $returnTab = (string) ($_POST['tab'] ?? $tab);
    if (!isset($tabs[$returnTab])) {
        $returnTab = 'pending';
    }

    if ($id > 0) {
        switch ($action) {
            case 'approve_user':
                $stmt = db()->prepare("UPDATE users SET status = 'approved', updated_at = NOW() WHERE id = :id AND status = 'pending'");
                $stmt->execute([':id' => $id]);
                set_flash($stmt->rowCount() ? 'Account approved. The profile is now in the directory.' : 'No pending account was found.');
                break;

            case 'reject_user':
                if ($id !== (int) $user['id']) {
                    $stmt = db()->prepare('DELETE FROM users WHERE id = :id AND role <> :role');
                    $stmt->execute([':id' => $id, ':role' => 'admin']);
                    set_flash('Registration rejected and removed.');
                } else {
                    set_flash('You cannot remove your own account.', 'error');
                }
                break;

            case 'delete_alumni':
                $stmt = db()->prepare('DELETE FROM alumni WHERE id = :id');
                $stmt->execute([':id' => $id]);
                set_flash('Alumni profile deleted.');
                break;

            case 'toggle_role':
                if ($id !== (int) $user['id']) {
                    $stmt = db()->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
                    $stmt->execute([':id' => $id]);
                    $found = $stmt->fetch();
                    if ($found) {
                        $newRole = $found['role'] === 'admin' ? 'alumni' : 'admin';
                        $update = db()->prepare('UPDATE users SET role = :role, updated_at = NOW() WHERE id = :id');
                        $update->execute([':role' => $newRole, ':id' => $id]);
                        set_flash('Role changed to ' . $newRole . '.');
                    }
                } else {
                    set_flash('You cannot change your own role.', 'error');
                }
                break;

            case 'approve_job':
                $stmt = db()->prepare("UPDATE jobs SET status = 'approved', updated_at = NOW() WHERE id = :id AND status = 'pending'");
                $stmt->execute([':id' => $id]);
                set_flash($stmt->rowCount() ? 'Job approved and published.' : 'No pending job was found.');
                break;

            case 'delete_job':
                $stmt = db()->prepare('DELETE FROM jobs WHERE id = :id');
                $stmt->execute([':id' => $id]);
                set_flash('Job deleted.');
                break;

            case 'approve_event':
                $stmt = db()->prepare("UPDATE events SET status = 'approved', updated_at = NOW() WHERE id = :id AND status = 'pending'");
                $stmt->execute([':id' => $id]);
                set_flash($stmt->rowCount() ? 'Event approved and published.' : 'No pending event was found.');
                break;

            case 'delete_event':
                $stmt = db()->prepare('DELETE FROM events WHERE id = :id');
                $stmt->execute([':id' => $id]);
                set_flash('Event deleted.');
                break;

            default:
                set_flash('Unknown admin action.', 'error');
        }
    } else {
        set_flash('Invalid record selected.', 'error');
    }
    redirect('admin.php?tab=' . $returnTab);
}

/* Overview counters */
$countStmt = db()->prepare(
    "SELECT
        (SELECT COUNT(*) FROM users WHERE status = 'pending') AS pending_users,
        (SELECT COUNT(*) FROM jobs WHERE status = 'pending') AS pending_jobs,
        (SELECT COUNT(*) FROM events WHERE status = 'pending') AS pending_events,
        (SELECT COUNT(*) FROM alumni a JOIN users u ON u.id = a.user_id WHERE u.status = 'approved') AS alumni_count"
);
$countStmt->execute();
$counts = $countStmt->fetch();

$q = get_query('q');
$params = [];

if ($tab === 'pending') {
    $stmt = db()->prepare(
        "SELECT u.id, u.name, u.email, u.created_at, a.student_id, a.batch_year, a.department
         FROM users u LEFT JOIN alumni a ON a.user_id = u.id
         WHERE u.status = 'pending' ORDER BY u.created_at ASC"
    );
    $stmt->execute();
    $rows = $stmt->fetchAll();
} elseif ($tab === 'alumni') {
    $where = '';
    if ($q !== '') {
        $where = 'WHERE a.full_name LIKE :q1 OR a.student_id LIKE :q2 OR u.email LIKE :q3';
        $params = [':q1' => '%' . $q . '%', ':q2' => '%' . $q . '%', ':q3' => '%' . $q . '%'];
    }
    $stmt = db()->prepare(
        "SELECT a.id, a.full_name, a.student_id, a.batch_year, a.department, a.workplace,
                u.id AS user_id, u.email, u.role, u.status
         FROM alumni a JOIN users u ON u.id = a.user_id
         " . $where . " ORDER BY a.batch_year DESC, a.full_name ASC"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} elseif ($tab === 'jobs') {
    $where = '';
    if ($q !== '') {
        $where = 'WHERE j.title LIKE :q1 OR j.company LIKE :q2';
        $params = [':q1' => '%' . $q . '%', ':q2' => '%' . $q . '%'];
    }
    $stmt = db()->prepare(
        "SELECT j.id, j.title, j.company, j.deadline, j.status, u.name AS posted_by
         FROM jobs j JOIN users u ON u.id = j.user_id
         " . $where . " ORDER BY FIELD(j.status, 'pending', 'approved'), j.created_at DESC"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
} else {
    $where = '';
    if ($q !== '') {
        $where = 'WHERE e.title LIKE :q1 OR e.venue LIKE :q2';
        $params = [':q1' => '%' . $q . '%', ':q2' => '%' . $q . '%'];
    }
    $stmt = db()->prepare(
        "SELECT e.id, e.title, e.event_date, e.venue, e.status, u.name AS hosted_by
         FROM events e JOIN users u ON u.id = e.user_id
         " . $where . " ORDER BY FIELD(e.status, 'pending', 'approved'), e.event_date ASC"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();
}

/**
 * Print a small POST form with CSRF protection for admin actions.
 */
function admin_form(string $action, int $id, string $label, string $buttonClass, string $tab): void
{
    echo '<form class="inline-form" method="post" action="' . e(url('admin.php')) . '">';
    echo csrf_input();
    echo '<input type="hidden" name="action" value="' . e($action) . '">';
    echo '<input type="hidden" name="id" value="' . $id . '">';
    echo '<input type="hidden" name="tab" value="' . e($tab) . '">';
    echo '<button class="btn ' . e($buttonClass) . ' btn-sm" type="submit">' . e($label) . '</button>';
    echo '</form>';
}

$pageTitle = 'Admin Console';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div><span class="eyebrow">Administration</span><h1>Admin console</h1><p class="lead">Approve new members, moderate posts and manage roles.</p></div>
    </div>

    <div class="grid grid-4 stats" style="margin-top:0">
        <div class="card stat-card"><span class="stat-icon">?</span><div><div class="stat-value"><?= (int) $counts['pending_users'] ?></div><div class="stat-label">Pending members</div></div></div>
        <div class="card stat-card"><span class="stat-icon">J</span><div><div class="stat-value"><?= (int) $counts['pending_jobs'] ?></div><div class="stat-label">Jobs to review</div></div></div>
        <div class="card stat-card"><span class="stat-icon">E</span><div><div class="stat-value"><?= (int) $counts['pending_events'] ?></div><div class="stat-label">Events to review</div></div></div>
        <div class="card stat-card"><span class="stat-icon">A</span><div><div class="stat-value"><?= (int) $counts['alumni_count'] ?></div><div class="stat-label">Approved alumni</div></div></div>
    </div>

    <nav class="admin-tabs" aria-label="Admin sections">
        <?php foreach ($tabs as $key => $label): ?>
            <a class="admin-tab <?= $tab === $key ? 'active' : '' ?>" href="<?= e(url('admin.php?tab=' . $key)) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab !== 'pending'): ?>
        <form class="card filter-bar mb-2" method="get" action="<?= e(url('admin.php')) ?>">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <div class="filter-grid" style="grid-template-columns:minmax(0,2fr) auto">
                <div class="form-group"><label class="form-label" for="q">Search <?= e($tab) ?></label><input class="form-control" id="q" name="q" type="search" placeholder="Type a name, company or keyword" value="<?= e($q) ?>"></div>
                <div class="filter-actions"><button class="btn btn-primary" type="submit">Search</button><a class="btn btn-ghost" href="<?= e(url('admin.php?tab=' . $tab)) ?>">Reset</a></div>
            </div>
        </form>
    <?php endif; ?>

    <section class="panel">
        <div class="panel-head"><h2 class="mb-0"><?= e($tabs[$tab]) ?></h2><span class="muted small"><?= count($rows) ?> record<?= count($rows) === 1 ? '' : 's' ?></span></div>

        <?php if (!$rows): ?>
            <div class="empty-state"><div class="empty-icon">✓</div><h3>Nothing here</h3><p>There are no records to show in this section.</p></div>
        <?php elseif ($tab === 'pending'): ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Member</th><th>Student ID</th><th>Batch / Department</th><th>Registered</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><?= e($row['name']) ?></strong><br><span class="small muted"><?= e($row['email']) ?></span></td>
                        <td><?= e($row['student_id'] ?: '—') ?></td>
                        <td><?= (int) ($row['batch_year'] ?: 0) ?: '—' ?><br><span class="small muted"><?= e($row['department'] ?: '—') ?></span></td>
                        <td><?= e(format_date($row['created_at'])) ?></td>
                        <td><div class="actions"><?= admin_form('approve_user', (int) $row['id'], 'Approve', 'btn-accent', $tab) ?><?= admin_form('reject_user', (int) $row['id'], 'Reject', 'btn-danger', $tab) ?></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php elseif ($tab === 'alumni'): ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Name</th><th>Batch / Department</th><th>Workplace</th><th>Status</th><th>Role</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><?= e($row['full_name']) ?></strong><br><span class="small muted"><?= e($row['student_id']) ?></span></td>
                        <td><?= (int) $row['batch_year'] ?><br><span class="small muted"><?= e($row['department']) ?></span></td>
                        <td><?= e($row['workplace'] ?: '—') ?></td>
                        <td><span class="badge <?= $row['status'] === 'approved' ? 'badge-success' : 'badge-warning' ?>"><?= e($row['status']) ?></span></td>
                        <td><span class="badge <?= $row['role'] === 'admin' ? 'badge-info' : 'badge-neutral' ?>"><?= e($row['role']) ?></span></td>
                        <td><div class="actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('profile.php?id=' . (int) $row['id'])) ?>">View</a>
                            <?= admin_form('toggle_role', (int) $row['user_id'], $row['role'] === 'admin' ? 'Make alumni' : 'Make admin', 'btn-ghost', $tab) ?>
                            <?= admin_form('delete_alumni', (int) $row['id'], 'Delete', 'btn-danger', $tab) ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php elseif ($tab === 'jobs'): ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Job</th><th>Posted by</th><th>Deadline</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><a href="<?= e(url('jobs.php?id=' . (int) $row['id'])) ?>"><?= e($row['title']) ?></a></strong><br><span class="small muted"><?= e($row['company']) ?></span></td>
                        <td><?= e($row['posted_by']) ?></td>
                        <td><?= e(format_date($row['deadline'])) ?></td>
                        <td><span class="badge <?= $row['status'] === 'approved' ? 'badge-success' : 'badge-warning' ?>"><?= e($row['status']) ?></span></td>
                        <td><div class="actions"><?php if ($row['status'] === 'pending'): ?><?= admin_form('approve_job', (int) $row['id'], 'Approve', 'btn-accent', $tab) ?><?php endif; ?><?= admin_form('delete_job', (int) $row['id'], 'Delete', 'btn-danger', $tab) ?></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Event</th><th>Hosted by</th><th>Date / Venue</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><strong><a href="<?= e(url('events.php?id=' . (int) $row['id'])) ?>"><?= e($row['title']) ?></a></strong></td>
                        <td><?= e($row['hosted_by']) ?></td>
                        <td><?= e(format_date($row['event_date'])) ?><br><span class="small muted"><?= e($row['venue']) ?></span></td>
                        <td><span class="badge <?= $row['status'] === 'approved' ? 'badge-success' : 'badge-warning' ?>"><?= e($row['status']) ?></span></td>
                        <td><div class="actions"><?php if ($row['status'] === 'pending'): ?><?= admin_form('approve_event', (int) $row['id'], 'Approve', 'btn-accent', $tab) ?><?php endif; ?><?= admin_form('delete_event', (int) $row['id'], 'Delete', 'btn-danger', $tab) ?></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
