<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_approved();
$user = current_user();

$jobTypes = ['Full-time', 'Part-time', 'Internship', 'Contract', 'Remote'];
$values = [
    'title' => '', 'company' => '', 'location' => '', 'job_type' => 'Full-time',
    'description' => '', 'application_link' => '', 'application_email' => '',
    'deadline' => date('Y-m-d', strtotime('+30 days')),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your form session expired. Please reload the page and try again.';
    }
    foreach (['title', 'company', 'location', 'description', 'application_link', 'application_email', 'deadline'] as $field) {
        $values[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $values['job_type'] = (string) ($_POST['job_type'] ?? 'Full-time');

    if ($values['title'] === '') { $errors[] = 'Job title is required.'; }
    if ($values['company'] === '') { $errors[] = 'Company name is required.'; }
    if ($values['location'] === '') { $errors[] = 'Location is required.'; }
    if ($values['description'] === '') { $errors[] = 'Description is required.'; }
    if (!in_array($values['job_type'], $jobTypes, true)) { $errors[] = 'Choose a valid job type.'; }

    $deadline = DateTime::createFromFormat('Y-m-d', $values['deadline']);
    if (!$deadline || $deadline->format('Y-m-d') !== $values['deadline']) {
        $errors[] = 'Enter a valid application deadline.';
    } elseif ($values['deadline'] < date('Y-m-d')) {
        $errors[] = 'The deadline cannot be in the past.';
    }
    if ($values['application_link'] !== '' && !filter_var($values['application_link'], FILTER_VALIDATE_URL)) {
        $errors[] = 'Enter a complete application link, including https://';
    }
    if ($values['application_email'] !== '' && !filter_var($values['application_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid application email address.';
    }
    if ($values['application_link'] === '' && $values['application_email'] === '') {
        $errors[] = 'Add an application link or an application email so people can apply.';
    }

    if (!$errors) {
        $status = $user['role'] === 'admin' ? 'approved' : 'pending';
        $insert = db()->prepare(
            'INSERT INTO jobs (user_id, title, company, location, job_type, description,
                               application_link, application_email, deadline, status)
             VALUES (:user_id, :title, :company, :location, :job_type, :description,
                     :application_link, :application_email, :deadline, :status)'
        );
        $insert->execute([
            ':user_id' => (int) $user['id'],
            ':title' => $values['title'],
            ':company' => $values['company'],
            ':location' => $values['location'],
            ':job_type' => $values['job_type'],
            ':description' => $values['description'],
            ':application_link' => $values['application_link'] !== '' ? $values['application_link'] : null,
            ':application_email' => $values['application_email'] !== '' ? $values['application_email'] : null,
            ':deadline' => $values['deadline'],
            ':status' => $status,
        ]);
        set_flash($status === 'approved' ? 'The job is now live on the board.' : 'Your job was submitted and is waiting for admin approval.');
        redirect('jobs.php');
    }
    set_old($values);
}
$values = take_old() ?: $values;

$pageTitle = 'Post a Job';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div><span class="eyebrow">Share an opportunity</span><h1>Post a job</h1><p class="lead">Help another alumnus land their next role. Posts are reviewed by an admin before appearing publicly.</p></div>
        <a class="btn btn-ghost" href="<?= e(url('jobs.php')) ?>">&larr; Back to jobs</a>
    </div>

    <?php if ($errors): ?>
        <div class="flash flash-error mb-2"><div><strong>Please fix the following:</strong><ul class="mb-0 mt-1"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
    <?php endif; ?>

    <form class="card form-card" method="post" action="<?= e(url('post_job.php')) ?>">
        <?= csrf_input() ?>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="title">Job title <span class="required">*</span></label><input class="form-control" id="title" name="title" required placeholder="e.g. Frontend Developer" value="<?= e($values['title']) ?>"></div>
                <div class="form-group"><label class="form-label" for="company">Company <span class="required">*</span></label><input class="form-control" id="company" name="company" required placeholder="e.g. Acme Ltd." value="<?= e($values['company']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="location">Location <span class="required">*</span></label><input class="form-control" id="location" name="location" required placeholder="Dhaka or Remote" value="<?= e($values['location']) ?>"></div>
                <div class="form-group"><label class="form-label" for="job_type">Job type</label><select class="form-select" id="job_type" name="job_type"><?php foreach ($jobTypes as $option): ?><option value="<?= e($option) ?>" <?= $values['job_type'] === $option ? 'selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="form-group"><label class="form-label" for="description">Description <span class="required">*</span></label><textarea class="form-textarea" id="description" name="description" required placeholder="Responsibilities, requirements and a short note about the team..."><?= e($values['description']) ?></textarea></div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="application_link">Application link</label><input class="form-control" id="application_link" name="application_link" type="url" placeholder="https://example.com/apply" value="<?= e($values['application_link']) ?>"><span class="help-text">Include https:// at the start.</span></div>
                <div class="form-group"><label class="form-label" for="application_email">Or application email</label><input class="form-control" id="application_email" name="application_email" type="email" placeholder="jobs@company.com" value="<?= e($values['application_email']) ?>"></div>
            </div>
            <div class="form-group"><label class="form-label" for="deadline">Application deadline <span class="required">*</span></label><input class="form-control" id="deadline" name="deadline" type="date" min="<?= e(date('Y-m-d')) ?>" required value="<?= e($values['deadline']) ?>"></div>
        </div>
        <div class="card-footer"><a class="btn btn-ghost" href="<?= e(url('jobs.php')) ?>">Cancel</a><button class="btn btn-primary" type="submit">Submit job</button></div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
