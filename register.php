<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('index.php');
}

$fields = ['name', 'email', 'student_id', 'batch_year', 'department', 'phone', 'workplace', 'job_role', 'city', 'country'];
$values = array_fill_keys($fields, '');
$values['country'] = 'Bangladesh';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $errors[] = 'Your form session expired. Please reload the page and try again.';
    }
    foreach ($fields as $field) {
        $values[$field] = trim((string) ($_POST[$field] ?? ''));
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if ($values['name'] === '') { $errors[] = 'Full name is required.'; }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) { $errors[] = 'Enter a valid email address.'; }
    if (strlen($password) < 8) { $errors[] = 'Password must be at least 8 characters long.'; }
    if ($password !== $confirm) { $errors[] = 'The two passwords do not match.'; }
    if ($values['student_id'] === '') { $errors[] = 'Student ID is required.'; }
    if (!ctype_digit($values['batch_year']) || strlen($values['batch_year']) !== 4) { $errors[] = 'Enter a valid four-digit passing year.'; }
    if ($values['department'] === '') { $errors[] = 'Department is required.'; }
    if ($values['country'] === '') { $values['country'] = 'Bangladesh'; }

    if ($values['email'] !== '') {
        $emailCheck = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $emailCheck->execute([':email' => strtolower($values['email'])]);
        if ($emailCheck->fetch()) { $errors[] = 'That email address is already registered.'; }
    }
    if ($values['student_id'] !== '') {
        $idCheck = db()->prepare('SELECT id FROM alumni WHERE student_id = :sid LIMIT 1');
        $idCheck->execute([':sid' => $values['student_id']]);
        if ($idCheck->fetch()) { $errors[] = 'That student ID is already registered.'; }
    }

    if (!$errors) {
        try {
            db()->beginTransaction();

            $userInsert = db()->prepare(
                "INSERT INTO users (name, email, password, role, status) VALUES (:name, :email, :password, 'alumni', 'pending')"
            );
            $userInsert->execute([
                ':name' => $values['name'],
                ':email' => strtolower($values['email']),
                ':password' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $newUserId = (int) db()->lastInsertId();

            $profileInsert = db()->prepare(
                'INSERT INTO alumni (user_id, full_name, student_id, batch_year, department, email,
                                     phone, workplace, job_role, city, country)
                 VALUES (:user_id, :full_name, :student_id, :batch_year, :department, :email,
                         :phone, :workplace, :job_role, :city, :country)'
            );
            $profileInsert->execute([
                ':user_id' => $newUserId,
                ':full_name' => $values['name'],
                ':student_id' => $values['student_id'],
                ':batch_year' => (int) $values['batch_year'],
                ':department' => $values['department'],
                ':email' => strtolower($values['email']),
                ':phone' => $values['phone'] !== '' ? $values['phone'] : null,
                ':workplace' => $values['workplace'] !== '' ? $values['workplace'] : null,
                ':job_role' => $values['job_role'] !== '' ? $values['job_role'] : null,
                ':city' => $values['city'] !== '' ? $values['city'] : null,
                ':country' => $values['country'],
            ]);

            db()->commit();
            set_flash('Registration received. An admin will approve your account before it appears in the directory. You can log in now.');
            redirect('login.php');
        } catch (PDOException $exception) {
            if (db()->inTransaction()) { db()->rollBack(); }
            $errors[] = 'Could not complete registration because that email or student ID may already exist.';
        }
    }
    set_old($values);
}
$values = take_old() ?: $values;

$pageTitle = 'Register';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div><span class="eyebrow">Join the network</span><h1>Alumni registration</h1><p class="lead">Create your account and profile. An admin approves new members before they appear in the public directory.</p></div>
        <a class="btn btn-ghost" href="<?= e(url('login.php')) ?>">Already registered? Log in</a>
    </div>

    <?php if ($errors): ?>
        <div class="flash flash-error mb-2"><div><strong>Please fix the following:</strong><ul class="mb-0 mt-1"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div></div>
    <?php endif; ?>

    <form class="card form-card" method="post" action="<?= e(url('register.php')) ?>">
        <?= csrf_input() ?>
        <div class="card-body">
            <h2 class="mb-2">Account</h2>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="name">Full name <span class="required">*</span></label><input class="form-control" id="name" name="name" required value="<?= e($values['name']) ?>"></div>
                <div class="form-group"><label class="form-label" for="email">Email <span class="required">*</span></label><input class="form-control" id="email" name="email" type="email" required value="<?= e($values['email']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="password">Password <span class="required">*</span></label><input class="form-control" id="password" name="password" type="password" minlength="8" required><span class="help-text">At least 8 characters. Stored as a secure hash.</span></div>
                <div class="form-group"><label class="form-label" for="confirm_password">Confirm password <span class="required">*</span></label><input class="form-control" id="confirm_password" name="confirm_password" type="password" minlength="8" required></div>
            </div>

            <h2 class="mb-2 mt-3">Alumni details</h2>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="student_id">Student ID <span class="required">*</span></label><input class="form-control" id="student_id" name="student_id" required value="<?= e($values['student_id']) ?>"></div>
                <div class="form-group"><label class="form-label" for="batch_year">Passing batch / year <span class="required">*</span></label><input class="form-control" id="batch_year" name="batch_year" inputmode="numeric" maxlength="4" required placeholder="2022" value="<?= e($values['batch_year']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="department">Department <span class="required">*</span></label><input class="form-control" id="department" name="department" required value="<?= e($values['department']) ?>"></div>
                <div class="form-group"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" value="<?= e($values['phone']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="workplace">Workplace</label><input class="form-control" id="workplace" name="workplace" value="<?= e($values['workplace']) ?>"></div>
                <div class="form-group"><label class="form-label" for="job_role">Job role / designation</label><input class="form-control" id="job_role" name="job_role" value="<?= e($values['job_role']) ?>"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label" for="city">City</label><input class="form-control" id="city" name="city" value="<?= e($values['city']) ?>"></div>
                <div class="form-group"><label class="form-label" for="country">Country</label><input class="form-control" id="country" name="country" value="<?= e($values['country']) ?>"></div>
            </div>
            <p class="small muted mb-0">You can add a photo and bio after logging in by editing your profile.</p>
        </div>
        <div class="card-footer"><a class="btn btn-ghost" href="<?= e(url('index.php')) ?>">Cancel</a><button class="btn btn-primary" type="submit">Create account</button></div>
    </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
