<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$user = current_user();
$q = get_query('q');
$timeframe = get_query('timeframe');
$venue = get_query('venue');
$sort = get_query('sort');

/* RSVP toggle */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        set_flash('Your form session expired. Please reload the page and try again.', 'error');
        redirect('events.php');
    }
    if (!is_approved()) {
        set_flash('Log in with an approved account to RSVP.', 'error');
        redirect('events.php');
    }
    $eventId = (int) ($_POST['event_id'] ?? 0);
    $action = (string) ($_POST['rsvp_action'] ?? '');

    if ($eventId > 0 && in_array($action, ['join', 'cancel'], true)) {
        $check = db()->prepare("SELECT id, status FROM events WHERE id = :id LIMIT 1");
        $check->execute([':id' => $eventId]);
        $eventRow = $check->fetch();
        if ($eventRow && ($eventRow['status'] === 'approved' || is_admin())) {
            if ($action === 'join') {
                $rsvp = db()->prepare('INSERT IGNORE INTO event_rsvps (event_id, user_id) VALUES (:event_id, :user_id)');
                $rsvp->execute([':event_id' => $eventId, ':user_id' => (int) $user['id']]);
                set_flash('You are confirmed for the event.');
            } else {
                $rsvp = db()->prepare('DELETE FROM event_rsvps WHERE event_id = :event_id AND user_id = :user_id');
                $rsvp->execute([':event_id' => $eventId, ':user_id' => (int) $user['id']]);
                set_flash('Your RSVP has been cancelled.');
            }
        }
    }

    $parsed = [];
    parse_str((string) ($_POST['return_query'] ?? ''), $parsed);
    $returnParams = [];
    foreach (['q', 'timeframe', 'venue', 'sort', 'id'] as $key) {
        if (isset($parsed[$key]) && is_string($parsed[$key]) && $parsed[$key] !== '') {
            $returnParams[$key] = $parsed[$key];
        }
    }
    redirect('events.php' . ($returnParams ? '?' . http_build_query($returnParams) : ''));
}

$detailId = (is_string($_GET['id'] ?? null) && ctype_digit((string) $_GET['id'])) ? (int) $_GET['id'] : 0;
$detail = null;
$attendees = [];

if ($detailId > 0) {
    $conditions = ['e.id = :id'];
    $params = [':id' => $detailId];
    if (!is_admin()) {
        if ($user) {
            $conditions[] = "(e.status = 'approved' OR e.user_id = :viewer)";
            $params[':viewer'] = (int) $user['id'];
        } else {
            $conditions[] = "e.status = 'approved'";
        }
    }
    $detailStmt = db()->prepare(
        "SELECT e.*, u.name AS hosted_by,
                (SELECT COUNT(*) FROM event_rsvps r WHERE r.event_id = e.id) AS rsvp_count
         FROM events e JOIN users u ON u.id = e.user_id
         WHERE " . implode(' AND ', $conditions) . " LIMIT 1"
    );
    $detailStmt->execute($params);
    $detail = $detailStmt->fetch() ?: null;
    $detailIsPast = $detail && $detail['event_date'] < date('Y-m-d');

    if ($detail) {
        $attendeeStmt = db()->prepare(
            'SELECT u.id, u.name FROM event_rsvps r JOIN users u ON u.id = r.user_id
             WHERE r.event_id = :event_id ORDER BY r.created_at ASC LIMIT 12'
        );
        $attendeeStmt->execute([':event_id' => $detailId]);
        $attendees = $attendeeStmt->fetchAll();
    }
}

$where = [];
$params = [];
if (is_admin()) {
    // Admins see pending events as well.
} elseif ($user) {
    $where[] = "(e.status = 'approved' OR e.user_id = :viewer)";
    $params[':viewer'] = (int) $user['id'];
} else {
    $where[] = "e.status = 'approved'";
}
if ($q !== '') {
    $where[] = '(e.title LIKE :q1 OR e.description LIKE :q2 OR e.venue LIKE :q3)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
}
if ($venue !== '') {
    $where[] = 'e.venue LIKE :venue';
    $params[':venue'] = '%' . $venue . '%';
}
if ($timeframe === 'upcoming') {
    $where[] = 'e.event_date >= CURDATE()';
} elseif ($timeframe === 'past') {
    $where[] = 'e.event_date < CURDATE()';
}

$orderBy = match ($sort) {
    'newest' => 'e.created_at DESC',
    'latest' => 'e.event_date DESC',
    default => 'e.event_date ASC, e.event_time ASC',
};

$myRsvpSql = $user
    ? '(SELECT COUNT(*) FROM event_rsvps mine WHERE mine.event_id = e.id AND mine.user_id = :viewer_rsvp) AS my_rsvp,'
    : '0 AS my_rsvp,';
if ($user) {
    $params[':viewer_rsvp'] = (int) $user['id'];
}

$sql = "SELECT e.id, e.title, e.event_date, e.event_time, e.venue, e.description,
               e.rsvp_info, e.status, e.user_id, u.name AS hosted_by,
               (SELECT COUNT(*) FROM event_rsvps r WHERE r.event_id = e.id) AS rsvp_count,
               " . $myRsvpSql . "
               CASE WHEN e.event_date < CURDATE() THEN 1 ELSE 0 END AS is_past
        FROM events e JOIN users u ON u.id = e.user_id
        " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
        ORDER BY " . $orderBy;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$pageTitle = 'Events';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div><span class="eyebrow">Stay connected</span><h1>Events &amp; reunions</h1><p class="lead">Find your next meetup, reserve a seat and see who else is going.</p></div>
        <div class="page-head-actions">
            <?php if (is_logged_in()): ?><a class="btn btn-primary" href="<?= e(url('create_event.php')) ?>">Create event</a><?php else: ?><a class="btn btn-primary" href="<?= e(url('login.php')) ?>">Log in to RSVP</a><?php endif; ?>
        </div>
    </div>

    <?php if ($detail): ?>
        <section class="card mb-2" style="border-color:#c7d2fe">
            <div class="card-body">
                <div class="job-head">
                    <div>
                        <span class="eyebrow"><?= $detailIsPast ? 'Past event' : 'Event details' ?></span>
                        <h2><?= e($detail['title']) ?></h2>
                        <div class="job-company">Hosted by <?= e($detail['hosted_by']) ?></div>
                    </div>
                    <div class="tag-list">
                        <?php if ($detail['status'] === 'pending'): ?><span class="badge badge-warning">Awaiting approval</span><?php else: ?><span class="badge badge-success">Published</span><?php endif; ?>
                    </div>
                </div>
                <div class="event-meta">
                    <span>&#128197; <?= e(format_date($detail['event_date'], 'l, F j, Y')) ?></span>
                    <span>&#128336; <?= e($detail['event_time'] ? date('g:i A', strtotime((string) $detail['event_time'])) : 'Time TBA') ?></span>
                    <span>&#128205; <?= e($detail['venue']) ?></span>
                    <span>&#128101; <?= (int) $detail['rsvp_count'] ?> confirmed</span>
                </div>
                <hr style="border:0;border-top:1px solid var(--line);margin:1.2rem 0">
                <h3>About this event</h3><p style="white-space:pre-line"><?= e($detail['description']) ?></p>
                <?php if (!empty($detail['rsvp_info'])): ?><div class="demo-box"><strong>Registration / RSVP:</strong> <?= e($detail['rsvp_info']) ?></div><?php endif; ?>
                <?php if ($attendees): ?><p class="mt-2 small muted">Going: <?= e(implode(', ', array_column($attendees, 'name'))) ?><?= (int) $detail['rsvp_count'] > count($attendees) ? ' and others' : '' ?></p><?php endif; ?>
            </div>
            <div class="card-footer">
                <a class="btn btn-ghost btn-sm" href="<?= e(url('events.php')) ?>">&larr; All events</a>
                <?php if (is_approved() || is_admin()): ?>
                    <?php
                    $myRsvpStmt = db()->prepare('SELECT 1 FROM event_rsvps WHERE event_id = :event_id AND user_id = :user_id');
                    $myRsvpStmt->execute([':event_id' => $detailId, ':user_id' => (int) $user['id']]);
                    $going = (bool) $myRsvpStmt->fetchColumn();
                    $extraQuery = filter_query(['q', 'timeframe', 'venue', 'sort']);
                    $returnQuery = 'id=' . $detailId . ($extraQuery !== '' ? '&' . $extraQuery : '');
                    ?>
                    <form class="inline-form" method="post" action="<?= e(url('events.php')) ?>">
                        <?= csrf_input() ?>
                        <input type="hidden" name="event_id" value="<?= (int) $detailId ?>">
                        <input type="hidden" name="rsvp_action" value="<?= $going ? 'cancel' : 'join' ?>">
                        <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
                        <button class="btn <?= $going ? 'btn-danger' : 'btn-accent' ?> btn-sm" type="submit"><?= $going ? 'Cancel my RSVP' : 'RSVP / Join event' ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <form class="card filter-bar" method="get" action="<?= e(url('events.php')) ?>">
        <div class="filter-grid">
            <div class="form-group"><label class="form-label" for="q">Keyword</label><input class="form-control" id="q" name="q" type="search" placeholder="Event name or keyword" value="<?= e($q) ?>"></div>
            <div class="form-group"><label class="form-label" for="timeframe">When</label><select class="form-select" id="timeframe" name="timeframe"><option value="">All events</option><option value="upcoming" <?= $timeframe === 'upcoming' ? 'selected' : '' ?>>Upcoming</option><option value="past" <?= $timeframe === 'past' ? 'selected' : '' ?>>Past</option></select></div>
            <div class="form-group"><label class="form-label" for="venue">Venue</label><input class="form-control" id="venue" name="venue" type="search" placeholder="Place or Online" value="<?= e($venue) ?>"></div>
            <div class="form-group"><label class="form-label" for="sort">Sort by</label><select class="form-select" id="sort" name="sort"><option value="date" <?= $sort === 'date' || $sort === '' ? 'selected' : '' ?>>Event date (soonest)</option><option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Event date (latest)</option><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Recently added</option></select></div>
            <div class="filter-actions"><button class="btn btn-primary" type="submit">Search events</button><a class="btn btn-ghost" href="<?= e(url('events.php')) ?>">Reset</a></div>
        </div>
    </form>

    <p class="filter-summary"><strong><?= count($events) ?></strong> event<?= count($events) === 1 ? '' : 's' ?> found.</p>

    <?php if (!$events): ?>
        <div class="card empty-state mt-2"><div class="empty-icon">E</div><h3>No events found</h3><p>Try another search, or create the next alumni meetup.</p></div>
    <?php else: ?>
        <div class="grid grid-3 mt-2">
            <?php foreach ($events as $event): ?>
                <article class="card event-card">
                    <div class="card-body">
                        <div class="event-row">
                            <div class="event-date">
                                <span class="event-day"><?= e(date('d', strtotime((string) $event['event_date']))) ?></span>
                                <span class="event-month"><?= e(date('M', strtotime((string) $event['event_date']))) ?></span>
                            </div>
                            <div>
                                <h3 class="card-title"><a href="<?= e(url('events.php?id=' . (int) $event['id'])) ?>"><?= e($event['title']) ?></a></h3>
                                <div class="small muted"><?= e($event['venue']) ?></div>
                            </div>
                        </div>
                        <div class="event-meta">
                            <span>&#128336; <?= e($event['event_time'] ? date('g:i A', strtotime((string) $event['event_time'])) : 'Time TBA') ?></span>
                            <span>&#128101; <?= (int) $event['rsvp_count'] ?> going</span>
                        </div>
                        <div class="mt-2 tag-list">
                            <span class="badge <?= $event['is_past'] ? 'badge-neutral' : 'badge-success' ?>"><?= $event['is_past'] ? 'Past event' : 'Upcoming' ?></span>
                            <?php if ($event['status'] === 'pending'): ?><span class="badge badge-warning">Pending approval</span><?php endif; ?>
                            <?php if (!empty($event['my_rsvp'])): ?><span class="badge badge-info">You're going</span><?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer">
                        <a class="btn btn-outline btn-sm" href="<?= e(url('events.php?id=' . (int) $event['id'])) ?>">Details &amp; RSVP</a>
                        <?php if (is_approved() || is_admin()): ?>
                            <form class="inline-form" method="post" action="<?= e(url('events.php')) ?>">
                                <?= csrf_input() ?>
                                <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
                                <input type="hidden" name="rsvp_action" value="<?= !empty($event['my_rsvp']) ? 'cancel' : 'join' ?>">
                                <input type="hidden" name="return_query" value="<?= e(filter_query(['q', 'timeframe', 'venue', 'sort'])) ?>">
                                <button class="btn <?= !empty($event['my_rsvp']) ? 'btn-danger' : 'btn-accent' ?> btn-sm" type="submit"><?= !empty($event['my_rsvp']) ? 'Cancel' : 'RSVP' ?></button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
