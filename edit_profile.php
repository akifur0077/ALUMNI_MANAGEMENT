<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_login();
$user = current_user();

$stmt = db()->prepare(
    "SELECT a.* FROM alumni a WHERE a.user_id = :user_id LIMIT 1"
);
$stmt->execute([':user_id' => (int) $user['id']]);
$existing = $stmt->fetch() ?: [];

$values = [
    'full_name'  => $existing['full_name'] ?? $user['name'],
    'student_id' => $existing['student_id'] ?? '',
    'batch_year' => $existing['batch_year'] ?? '',
    'department' => $existing['department'] ?? '',
    'email'      => $user['email'],
    'phone'      => $existing['phone'] ?? '',
    'workplace'  => $existing['workplace'] ?? '',
    'job_role'   => $existing['job_role'] ?? '',
    'city'       => $existing['city'] ?? '',
    'country'    => $existing['country'] ?? 'Bangladesh',
    'bio'        => $existing['bio'] ?? '',
    'photo'      => $existing['photo'] ?? null,
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your form session expired. Please reload the page and try again.';
    }

    $textFields = ['full_name', 'student_id', 'department', 'phone', 'workplace', 'job_role', 'city', 'country', 'bio'];
    foreach ($textFields as $field) {
        $values[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $values['batch_year'] = trim((string) ($_POST['batch_year'] ?? ''));

    if ($values['full_name'] === '') {
        $errors[] = 'Full name is required.';
    }
    if ($values['student_id'] === '') {
        $errors[] = 'Student ID is required.';
    } else {
        $check = db()->prepare(
            'SELECT id FROM alumni WHERE student_id = :sid' . (!empty($existing['id']) ? ' AND id <> :id' : '') . ' LIMIT 1'
        );
        $checkParams = [':sid' => $values['student_id']];
        if (!empty($existing['id'])) {
            $checkParams[':id'] = (int) $existing['id'];
        }
        $check->execute($checkParams);
        if ($check->fetch()) {
            $errors[] = 'That student ID is already registered.';
        }
    }
    if (!ctype_digit($values['batch_year']) || strlen($values['batch_year']) !== 4) {
        $errors[] = 'Enter a valid four-digit passing year (for example, 2019).';
    }
    if ($values['department'] === '') {
        $errors[] = 'Department is required.';
    }
    if ($values['country'] === '') {
        $values['country'] = 'Bangladesh';
    }

    $newPhoto = null;
    $uploadError = null;
    if (isset($_FILES['photo']) && is_array($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['photo'];
        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $uploadError = 'The photo could not be uploaded. Please try again.';
        } elseif (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            $uploadError = 'The photo must be smaller than 2 MB.';
        } elseif (!is_uploaded_file((string) $file['tmp_name'])) {
            $uploadError = 'Invalid upload. Please choose a local image file.';
        } else {
            $mime = function_exists('finfo_open')
                ? (new finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name'])
                : mime_content_type((string) $file['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/gif'  => 'gif',
                'image/webp' => 'webp',
            ];
            if (!isset($allowed[$mime])) {
                $uploadError = 'Only JPG, PNG, GIF and WEBP images are allowed.';
            } else {
                $newPhoto = 'alumni_' . (int) $user['id'] . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
                $destination = __DIR__ . '/assets/uploads/' . $newPhoto;
                if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
                    $uploadError = 'The server could not save the photo. Check folder permissions.';
                    $newPhoto = null;
                }
            }
        }
    }
    if ($uploadError !== null) {
        $errors[] = $uploadError;
    }
    if ($newPhoto !== null) {
        $values['photo'] = $newPhoto;
    }

    if (!$errors) {
        try {
            db()->beginTransaction();

            $updateUser = db()->prepare('UPDATE users SET name = :name, updated_at = NOW() WHERE id = :id');
            $updateUser->execute([':name' => $values['full_name'], ':id' => (int) $user['id']]);

            $profileData = [
                ':user_id'    => (int) $user['id'],
                ':full_name'  => $values['full_name'],
                ':student_id' => $values['student_id'],
                ':batch_year' => (int) $values['batch_year'],
                ':department' => $values['department'],
                ':email'      => $user['email'],
                ':phone'      => $values['phone'] !== '' ? $values['phone'] : null,
                ':workplace'  => $values['workplace'] !== '' ? $values['workplace'] : null,
                ':job_role'   => $values['job_role'] !== '' ? $values['job_role'] : null,
                ':city'       => $values['city'] !== '' ? $values['city'] : null,
                ':country'    => $values['country'],
                ':photo'      => $values['photo'],
                ':bio'        => $values['bio'] !== '' ? $values['bio'] : null,
            ];

            if (!empty($existing['id'])) {
                $profileData[':id'] = (int) $existing['id'];
                $save = db()->prepare(
                    'UPDATE alumni SET full_name = :full_name, student_id = :student_id, batch_year = :batch_year,
                        department = :department, email = :email, phone = :phone, workplace = :workplace,
                        job_role = :job_role, city = :city, country = :country, photo = :photo, bio = :bio,
                        updated_at = NOW()
                     WHERE id = :id AND user_id = :user_id'
                );
            } else {
                $save = db()->prepare(
                    'INSERT INTO alumni (user_id, full_name, student_id, batch_year, department, email,
                        phone, workplace, job_role, city, country, photo, bio)
                     VALUES (:user_id, :full_name, :student_id, :batch_year, :department, :email,
                        :phone, :workplace, :job_role, :city, :country, :photo, :bio)'
                );
            }
            $save->execute($profileData);
            db()->commit();

            if ($newPhoto !== null && !empty($existing['photo']) && $existing['photo'] !== $newPhoto) {
                $oldFile = __DIR__ . '/assets/uploads/' . basename((string) $existing['photo']);
                if (is_file($oldFile)) {
                    unlink($oldFile);
                }
            }

            set_flash('Your profile has been saved.');
            redirect('profile.php');
        } catch (PDOException $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            if ($newPhoto !== null && is_file(__DIR__ . '/assets/uploads/' . $newPhoto)) {
                unlink(__DIR__ . '/assets/uploads/' . $newPhoto);
            }
            $errors[] = 'Could not save your profile because that student ID may already exist. Please check your details.';
        }
    } else {
        if ($newPhoto !== null && is_file(__DIR__ . '/assets/uploads/' . $newPhoto)) {
            unlink(__DIR__ . '/assets/uploads/' . $newPhoto);
        }
        $values['photo'] = $existing['photo'] ?? null;
        set_old($values);
    }
}

$values = take_old() ?: $values;

$pageTitle = 'Edit Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div><span class="eyebrow">Your account</span><h1>Edit profile</h1><p class="lead">Keep your details current so classmates and employers can find you.</p></div>
        <a class="btn btn-ghost" href="<?= e(url('profile.php')) ?>">&larr; View profile</a>
    </div>

    <?php if ($errors): ?>
        <div class="flash flash-error mb-2"><div><strong>Please fix the following:</strong><ul class="mb-0 mt-1"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
    <?php endif; ?>

    <form class="card form-card" method="post" action="<?= e(url('edit_profile.php')) ?>" enctype="multipart/form-data">
        <?= csrf_input() ?>
        <div class="card-body">
            <h2 class="mb-2">Personal information</h2>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="full_name">Full name <span class="required">*</span></label><input class="form-control" id="full_name" name="full_name" required value="<?= e($values['full_name']) ?>"></div>
                <div class="form-group"><label class="form-label" for="student_id">Student ID <span class="required">*</span></label><input class="form-control" id="student_id" name="student_id" required value="<?= e($values['student_id']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="batch_year">Passing batch / year <span class="required">*</span></label><input class="form-control" id="batch_year" name="batch_year" inputmode="numeric" maxlength="4" required placeholder="2019" value="<?= e($values['batch_year']) ?>"></div>
                <div class="form-group"><label class="form-label" for="department">Department <span class="required">*</span></label><input class="form-control" id="department" name="department" required placeholder="Computer Science" value="<?= e($values['department']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="email">Email</label><input class="form-control" id="email" value="<?= e($values['email']) ?>" readonly><span class="help-text">Your login email cannot be changed here.</span></div>
                <div class="form-group"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" placeholder="+880 1XXX-XXXXXX" value="<?= e($values['phone']) ?>"></div>
            </div>

            <h2 class="mb-2 mt-3">Current status</h2>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="workplace">Workplace / organisation</label><input class="form-control" id="workplace" name="workplace" placeholder="Company name" value="<?= e($values['workplace']) ?>"></div>
                <div class="form-group"><label class="form-label" for="job_role">Job role / designation</label><input class="form-control" id="job_role" name="job_role" placeholder="Software Engineer" value="<?= e($values['job_role']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="city">City</label><input class="form-control" id="city" name="city" placeholder="Dhaka" value="<?= e($values['city']) ?>"></div>
                <div class="form-group"><label class="form-label" for="country">Country</label><input class="form-control" id="country" name="country" value="<?= e($values['country']) ?>"></div>
            </div>
            <div class="form-group"><label class="form-label" for="bio">Short bio</label><textarea class="form-textarea" id="bio" name="bio" style="min-height:110px" placeholder="A few lines about your work and interests..."><?= e($values['bio']) ?></textarea></div>

            <h2 class="mb-2 mt-3">Profile photo</h2>
            <div class="form-group">
                <?php if (!empty($values['photo'])): ?>
                    <div class="mb-2"><span class="avatar"><img src="<?= e(url('assets/uploads/' . $values['photo'])) ?>" alt="Current profile photo"></span> <span class="small muted">Current photo</span></div>
                <?php endif; ?>
                <label class="form-label" for="photo">Choose a new image</label>
                <input class="form-control" id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
                <span class="help-text">JPG, PNG, GIF or WEBP · maximum 2 MB. Leave empty to keep the current photo.</span>
            </div>
        </div>
        <div class="card-footer">
            <a class="btn btn-ghost" href="<?= e(url('profile.php')) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit">Save profile</button>
        </div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
