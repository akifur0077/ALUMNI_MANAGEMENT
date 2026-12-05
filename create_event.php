<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_approved();
$user = current_user();

$values = [
    'title' => '', 'event_date' => date('Y-m-d', strtotime('+21 days')),
    'event_time' => '18:00', 'venue' => '', 'description' => '', 'rsvp_info' => '',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your form session expired. Please reload the page and try again.';
    }
    foreach (['title', 'event_date', 'event_time', 'venue', 'description', 'rsvp_info'] as $field) {
        $values[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    if ($values['title'] === '') { $errors[] = 'Event title is required.'; }
    if ($values['venue'] === '') { $errors[] = 'Venue is required (use "Online" for virtual events).'; }
    if ($values['description'] === '') { $errors[] = 'Description is required.'; }

    $eventDate = DateTime::createFromFormat('Y-m-d', $values['event_date']);
    if (!$eventDate || $eventDate->format('Y-m-d') !== $values['event_date']) {
        $errors[] = 'Enter a valid event date.';
    } elseif ($values['event_date'] < date('Y-m-d')) {
        $errors[] = 'The event date cannot be in the past.';
    }
    if ($values['event_time'] !== '' && !DateTime::createFromFormat('H:i', $values['event_time'])) {
        $errors[] = 'Enter a valid event time.';
    }

    if (!$errors) {
        $status = $user['role'] === 'admin' ? 'approved' : 'pending';
        $insert = db()->prepare(
            'INSERT INTO events (user_id, title, event_date, event_time, venue, description, rsvp_info, status)
             VALUES (:user_id, :title, :event_date, :event_time, :venue, :description, :rsvp_info, :status)'
        );
        $insert->execute([
            ':user_id' => (int) $user['id'],
            ':title' => $values['title'],
            ':event_date' => $values['event_date'],
            ':event_time' => $values['event_time'] !== '' ? $values['event_time'] . ':00' : null,
            ':venue' => $values['venue'],
            ':description' => $values['description'],
            ':rsvp_info' => $values['rsvp_info'] !== '' ? $values['rsvp_info'] : null,
            ':status' => $status,
        ]);
        set_flash($status === 'approved' ? 'The event is now published.' : 'Your event was submitted and is waiting for admin approval.');
        redirect('events.php');
    }
    set_old($values);
}
$values = take_old() ?: $values;

$pageTitle = 'Create Event';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div><span class="eyebrow">Bring people together</span><h1>Create an event</h1><p class="lead">Reunions, meetups, webinars — share the details and let the community RSVP.</p></div>
        <a class="btn btn-ghost" href="<?= e(url('events.php')) ?>">&larr; Back to events</a>
    </div>

    <?php if ($errors): ?>
        <div class="flash flash-error mb-2"><div><strong>Please fix the following:</strong><ul class="mb-0 mt-1"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
    <?php endif; ?>

    <form class="card form-card" method="post" action="<?= e(url('create_event.php')) ?>">
        <?= csrf_input() ?>
        <div class="card-body">
            <div class="form-group"><label class="form-label" for="title">Event title <span class="required">*</span></label><input class="form-control" id="title" name="title" required placeholder="e.g. Annual Alumni Reunion" value="<?= e($values['title']) ?>"></div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="event_date">Date <span class="required">*</span></label><input class="form-control" id="event_date" name="event_date" type="date" min="<?= e(date('Y-m-d')) ?>" required value="<?= e($values['event_date']) ?>"></div>
                <div class="form-group"><label class="form-label" for="event_time">Time</label><input class="form-control" id="event_time" name="event_time" type="time" value="<?= e($values['event_time']) ?>"></div>
            </div>
            <div class="form-group"><label class="form-label" for="venue">Venue <span class="required">*</span></label><input class="form-control" id="venue" name="venue" required placeholder="Hall, address or Online (Zoom)" value="<?= e($values['venue']) ?>"></div>
            <div class="form-group"><label class="form-label" for="description">Description <span class="required">*</span></label><textarea class="form-textarea" id="description" name="description" required placeholder="What will happen, who should come, and what to bring..."><?= e($values['description']) ?></textarea></div>
            <div class="form-group"><label class="form-label" for="rsvp_info">Registration / RSVP information</label><input class="form-control" id="rsvp_info" name="rsvp_info" placeholder="e.g. RSVP by 10 Dec at events@alumni.test" value="<?= e($values['rsvp_info']) ?>"><span class="help-text">Shown with the event details. Members can also RSVP directly on the event page.</span></div>
        </div>
        <div class="card-footer"><a class="btn btn-ghost" href="<?= e(url('events.php')) ?>">Cancel</a><button class="btn btn-primary" type="submit">Submit event</button></div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
