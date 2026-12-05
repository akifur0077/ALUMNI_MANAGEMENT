<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
$q = get_query('q');
$type = get_query('type');
$location = get_query('location');
$company = get_query('company');
$timeframe = get_query('timeframe');
$sort = get_query('sort');
$jobTypes = ['Full-time', 'Part-time', 'Internship', 'Contract', 'Remote'];

$detailId = (is_string($_GET['id'] ?? null) && ctype_digit((string) $_GET['id'])) ? (int) $_GET['id'] : 0;
$detail = null;
if ($detailId > 0) {
    $conditions = ["j.id = :id"];
    $detailParams = [':id' => $detailId];
    if (!is_admin()) {
        if ($user) {
            $conditions[] = "(j.status = 'approved' OR j.user_id = :viewer)";
            $detailParams[':viewer'] = (int) $user['id'];
        } else {
            $conditions[] = "j.status = 'approved'";
        }
    }
    $detailStmt = db()->prepare(
        "SELECT j.*, u.name AS posted_by FROM jobs j JOIN users u ON u.id = j.user_id
         WHERE " . implode(' AND ', $conditions) . " LIMIT 1"
    );
    $detailStmt->execute($detailParams);
    $detail = $detailStmt->fetch() ?: null;
}

$where = [];
$params = [];
if (is_admin()) {
    // Admins see everything on the board, including posts awaiting review.
} elseif ($user) {
    $where[] = "(j.status = 'approved' OR j.user_id = :viewer)";
    $params[':viewer'] = (int) $user['id'];
} else {
    $where[] = "j.status = 'approved'";
}

if ($q !== '') {
    $where[] = '(j.title LIKE :q1 OR j.company LIKE :q2 OR j.description LIKE :q3)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
if (in_array($type, $jobTypes, true)) {
    $where[] = 'j.job_type = :type';
    $params[':type'] = $type;
}
if ($location !== '') {
    $where[] = 'j.location LIKE :location';
    $params[':location'] = '%' . $location . '%';
}
if ($company !== '') {
    $where[] = 'j.company LIKE :company';
    $params[':company'] = '%' . $company . '%';
}
if ($timeframe === 'open') {
    $where[] = 'j.deadline >= CURDATE()';
} elseif ($timeframe === 'closing') {
    $where[] = 'j.deadline BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)';
}

$orderBy = match ($sort) {
    'deadline' => 'j.deadline ASC, j.id DESC',
    'oldest' => 'j.created_at ASC',
    default => 'j.created_at DESC',
};

$sql = "SELECT j.id, j.title, j.company, j.location, j.job_type, j.deadline, j.status,
               j.created_at, j.user_id, u.name AS posted_by,
               CASE WHEN j.deadline < CURDATE() THEN 1 ELSE 0 END AS is_expired
        FROM jobs j JOIN users u ON u.id = j.user_id
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY " . $orderBy;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$pageTitle = 'Job Board';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div><span class="eyebrow">Opportunities</span><h1>Alumni job board</h1><p class="lead">Roles shared by graduates and friends of the association. Filter by keyword, type, company or location.</p></div>
        <div class="page-head-actions">
            <?php if (is_logged_in()): ?><a class="btn btn-primary" href="<?= e(url('post_job.php')) ?>">Post a job</a><?php else: ?><a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Log in to post</a><?php endif; ?>
        </div>
    </div>

    <?php if ($detail): ?>
        <section class="card mb-2" style="border-color:#c7d2fe">
            <div class="card-body">
                <div class="job-head">
                    <div><h2><?= e($detail['title']) ?></h2><div class="job-company"><?= e($detail['company']) ?> · <?= e($detail['location']) ?></div></div>
                    <div class="tag-list">
                        <span class="badge badge-primary"><?= e($detail['job_type']) ?></span>
                        <?php if ($detail['status'] === 'pending'): ?><span class="badge badge-warning">Awaiting approval</span><?php endif; ?>
                    </div>
                </div>
                <div class="job-meta">
                    <span>&#128197; Deadline: <?= e(format_date($detail['deadline'])) ?></span>
                    <span>&#128101; Posted by <?= e($detail['posted_by']) ?></span>
                    <span>&#128220; Added <?= e(format_date($detail['created_at'])) ?></span>
                </div>
                <hr style="border:0;border-top:1px solid var(--line);margin:1.2rem 0">
                <h3>About this role</h3>
                <p style="white-space:pre-line"><?= e($detail['description']) ?></p>
                <h3>How to apply</h3>
                <?php if (!empty($detail['application_link'])): ?>
                    <p><a class="btn btn-primary btn-sm" href="<?= e($detail['application_link']) ?>" target="_blank" rel="noopener noreferrer">Apply on company site &nearr;</a></p>
                <?php endif; ?>
                <?php if (!empty($detail['application_email'])): ?>
                    <p>Email your CV to <a href="mailto:<?= e($detail['application_email']) ?>"><?= e($detail['application_email']) ?></a></p>
                <?php endif; ?>
                <?php if (empty($detail['application_link']) && empty($detail['application_email'])): ?>
                    <p class="muted mb-0">Contact the poster through the association for application details.</p>
                <?php endif; ?>
            </div>
            <div class="card-footer"><a class="btn btn-ghost btn-sm" href="<?= e(url('jobs.php')) ?>">&larr; All jobs</a><span class="small muted">Reference #<?= (int) $detail['id'] ?></span></div>
        </section>
    <?php endif; ?>

    <form class="card filter-bar" method="get" action="<?= e(url('jobs.php')) ?>">
        <div class="filter-grid">
            <div class="form-group"><label class="form-label" for="q">Keyword</label><input class="form-control" id="q" name="q" type="search" placeholder="Job title or skill" value="<?= e($q) ?>"></div>
            <div class="form-group"><label class="form-label" for="type">Job type</label><select class="form-select" id="type" name="type"><option value="">All types</option><?php foreach ($jobTypes as $option): ?><option value="<?= e($option) ?>" <?= $type === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label class="form-label" for="company">Company</label><input class="form-control" id="company" name="company" type="search" placeholder="Organisation" value="<?= e($company) ?>"></div>
            <div class="form-group"><label class="form-label" for="location">Location</label><input class="form-control" id="location" name="location" type="search" placeholder="City or Remote" value="<?= e($location) ?>"></div>
            <div class="form-group"><label class="form-label" for="timeframe">Deadline</label><select class="form-select" id="timeframe" name="timeframe"><option value="">Any deadline</option><option value="open" <?= $timeframe === 'open' ? 'selected' : '' ?>>Still open</option><option value="closing" <?= $timeframe === 'closing' ? 'selected' : '' ?>>Closing in 14 days</option></select></div>
            <div class="form-group"><label class="form-label" for="sort">Sort by</label><select class="form-select" id="sort" name="sort"><option value="newest" <?= $sort === 'newest' || $sort === '' ? 'selected' : '' ?>>Newest first</option><option value="deadline" <?= $sort === 'deadline' ? 'selected' : '' ?>>Deadline soonest</option><option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option></select></div>
            <div class="filter-actions"><button class="btn btn-primary" type="submit">Search jobs</button><a class="btn btn-ghost" href="<?= e(url('jobs.php')) ?>">Reset</a></div>
        </div>
    </form>

    <p class="filter-summary"><strong><?= count($jobs) ?></strong> job<?= count($jobs) === 1 ? '' : 's' ?> found.</p>

    <?php if (!$jobs): ?>
        <div class="card empty-state mt-2"><div class="empty-icon">J</div><h3>No jobs found</h3><p>Try broader filters, or post the first opportunity for this search.</p></div>
    <?php else: ?>
        <div class="grid grid-3 mt-2">
            <?php foreach ($jobs as $job): ?>
                <article class="card job-card">
                    <div class="card-body">
                        <div class="job-head">
                            <div><h3 class="card-title"><a href="<?= e(url('jobs.php?id=' . (int) $job['id'])) ?>"><?= e($job['title']) ?></a></h3><div class="job-company"><?= e($job['company']) ?></div></div>
                            <span class="badge badge-primary"><?= e($job['job_type']) ?></span>
                        </div>
                        <div class="job-meta"><span>&#128205; <?= e($job['location']) ?></span><span class="<?= $job['is_expired'] ? 'expired' : '' ?>">&#128197; <?= $job['is_expired'] ? 'Closed ' : 'Apply by ' ?><?= e(format_date($job['deadline'])) ?></span></div>
                        <?php if ($job['status'] === 'pending'): ?><div class="mt-2"><span class="badge badge-warning">Awaiting admin approval</span></div><?php endif; ?>
                    </div>
                    <div class="card-footer"><span class="small muted"><?= e($job['posted_by']) ?></span><a class="btn btn-outline btn-sm" href="<?= e(url('jobs.php?id=' . (int) $job['id'])) ?>">View details</a></div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
