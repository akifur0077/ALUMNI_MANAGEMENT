<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$statsStmt = db()->prepare(
    "SELECT
        (SELECT COUNT(*) FROM alumni a JOIN users u ON u.id = a.user_id WHERE u.status = 'approved') AS alumni_count,
        (SELECT COUNT(*) FROM jobs WHERE status = 'approved') AS job_count,
        (SELECT COUNT(*) FROM events WHERE status = 'approved' AND event_date >= CURDATE()) AS event_count,
        (SELECT COUNT(DISTINCT batch_year) FROM alumni a JOIN users u ON u.id = a.user_id WHERE u.status = 'approved') AS batch_count"
);
$statsStmt->execute();
$stats = $statsStmt->fetch() ?: ['alumni_count' => 0, 'job_count' => 0, 'event_count' => 0, 'batch_count' => 0];

$jobsStmt = db()->prepare(
    "SELECT j.id, j.title, j.company, j.location, j.job_type, j.deadline, j.created_at, u.name AS posted_by
     FROM jobs j JOIN users u ON u.id = j.user_id
     WHERE j.status = 'approved'
     ORDER BY j.created_at DESC
     LIMIT 3"
);
$jobsStmt->execute();
$recentJobs = $jobsStmt->fetchAll();

$eventsStmt = db()->prepare(
    "SELECT e.id, e.title, e.event_date, e.event_time, e.venue,
            (SELECT COUNT(*) FROM event_rsvps r WHERE r.event_id = e.id) AS rsvp_count
     FROM events e
     WHERE e.status = 'approved' AND e.event_date >= CURDATE()
     ORDER BY e.event_date ASC, e.event_time ASC
     LIMIT 3"
);
$eventsStmt->execute();
$upcomingEvents = $eventsStmt->fetchAll();

$batchStmt = db()->prepare(
    "SELECT a.batch_year, COUNT(*) AS people
     FROM alumni a JOIN users u ON u.id = a.user_id
     WHERE u.status = 'approved'
     GROUP BY a.batch_year
     ORDER BY a.batch_year DESC
     LIMIT 6"
);
$batchStmt->execute();
$batches = $batchStmt->fetchAll();

$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';
?>

<section class="container">
    <div class="hero">
        <div class="hero-inner">
            <span class="eyebrow" style="color:#a5f3fc">Your network, always close</span>
            <h1>Once a student, always part of the family.</h1>
            <p>Find old classmates, discover opportunities shared by alumni, and never miss a reunion. This is the home of our growing alumni community.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="<?= e(url('alumni.php')) ?>">Browse the directory</a>
                <a class="btn btn-outline" href="<?= e(url(is_logged_in() ? 'events.php' : 'register.php')) ?>"><?= is_logged_in() ? 'See upcoming events' : 'Join the association' ?></a>
            </div>
        </div>
    </div>

    <div class="grid grid-4 stats">
        <div class="card stat-card"><span class="stat-icon">A</span><div><div class="stat-value"><?= (int) $stats['alumni_count'] ?></div><div class="stat-label">Approved alumni</div></div></div>
        <div class="card stat-card"><span class="stat-icon">J</span><div><div class="stat-value"><?= (int) $stats['job_count'] ?></div><div class="stat-label">Open opportunities</div></div></div>
        <div class="card stat-card"><span class="stat-icon">E</span><div><div class="stat-value"><?= (int) $stats['event_count'] ?></div><div class="stat-label">Upcoming events</div></div></div>
        <div class="card stat-card"><span class="stat-icon">B</span><div><div class="stat-value"><?= (int) $stats['batch_count'] ?></div><div class="stat-label">Batches connected</div></div></div>
    </div>

    <div class="section">
        <div class="section-head">
            <div><span class="eyebrow">Opportunities</span><h2>Latest jobs from alumni</h2></div>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('jobs.php')) ?>">View all jobs &rarr;</a>
        </div>
        <?php if (!$recentJobs): ?>
            <div class="card empty-state"><h3>No jobs yet</h3><p>Be the first to share an opportunity with the network.</p></div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($recentJobs as $job): ?>
                    <article class="card job-card">
                        <div class="card-body">
                            <div class="job-head">
                                <div><h3 class="card-title"><a href="<?= e(url('jobs.php?id=' . (int) $job['id'])) ?>"><?= e($job['title']) ?></a></h3><div class="job-company"><?= e($job['company']) ?></div></div>
                                <span class="badge badge-primary"><?= e($job['job_type']) ?></span>
                            </div>
                            <div class="job-meta"><span>&#128205; <?= e($job['location']) ?></span><span>&#128197; Apply by <?= e(format_date($job['deadline'])) ?></span></div>
                        </div>
                        <div class="card-footer"><span class="small muted">Shared by <?= e($job['posted_by']) ?></span><a class="btn btn-outline btn-sm" href="<?= e(url('jobs.php?id=' . (int) $job['id'])) ?>">View details</a></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="section">
        <div class="section-head">
            <div><span class="eyebrow">Get together</span><h2>Upcoming events</h2></div>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('events.php')) ?>">View all events &rarr;</a>
        </div>
        <?php if (!$upcomingEvents): ?>
            <div class="card empty-state"><h3>Nothing scheduled</h3><p>Check back soon for the next alumni gathering.</p></div>
        <?php else: ?>
            <div class="grid grid-3">
                <?php foreach ($upcomingEvents as $event): ?>
                    <article class="card event-card">
                        <div class="card-body">
                            <div class="event-row">
                                <div class="event-date"><span class="event-day"><?= e(date('d', strtotime((string) $event['event_date']))) ?></span><span class="event-month"><?= e(date('M', strtotime((string) $event['event_date']))) ?></span></div>
                                <div><h3 class="card-title"><a href="<?= e(url('events.php?id=' . (int) $event['id'])) ?>"><?= e($event['title']) ?></a></h3><div class="small muted"><?= e($event['venue']) ?></div></div>
                            </div>
                            <div class="event-meta"><span>&#128336; <?= e($event['event_time'] ? date('g:i A', strtotime((string) $event['event_time'])) : 'Time TBA') ?></span><span>&#128101; <?= (int) $event['rsvp_count'] ?> going</span></div>
                        </div>
                        <div class="card-footer"><span class="badge badge-success">Upcoming</span><a class="btn btn-outline btn-sm" href="<?= e(url('events.php?id=' . (int) $event['id'])) ?>">Event details</a></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($batches): ?>
        <div class="section">
            <div class="section-head"><div><span class="eyebrow">Find your people</span><h2>Browse by passing batch</h2></div></div>
            <div class="tag-list">
                <?php foreach ($batches as $batch): ?>
                    <a class="badge badge-primary" style="padding:.5rem .9rem;font-size:.85rem" href="<?= e(url('alumni.php?batch=' . (int) $batch['batch_year'])) ?>">Class of <?= (int) $batch['batch_year'] ?> · <?= (int) $batch['people'] ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="section">
        <div class="card" style="padding:2rem;text-align:center;background:linear-gradient(120deg,#eef2ff,#ccfbf1);border-color:#c7d2fe">
            <h2>Give back to the next generation</h2>
            <p class="muted">Share a job, host a meetup or simply update your profile so classmates can find you.</p>
            <div class="hero-actions" style="justify-content:center">
                <?php if (is_logged_in()): ?>
                    <a class="btn btn-primary" href="<?= e(url('edit_profile.php')) ?>">Update my profile</a>
                    <a class="btn btn-outline" href="<?= e(url('post_job.php')) ?>">Post a job</a>
                <?php else: ?>
                    <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Create your alumni account</a>
                    <a class="btn btn-outline" href="<?= e(url('login.php')) ?>">I already have an account</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
