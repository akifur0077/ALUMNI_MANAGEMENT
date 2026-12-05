<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$q = get_query('q');
$batch = get_query('batch');
$department = get_query('department');
$workplace = get_query('workplace');
$city = get_query('city');
$view = get_query('view') === 'table' ? 'table' : 'cards';
$sort = get_query('sort');

$where = ["u.status = 'approved'"];
$params = [];

if ($q !== '') {
    $where[] = '(a.full_name LIKE :q1 OR a.student_id LIKE :q2 OR a.workplace LIKE :q3 OR a.job_role LIKE :q4)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
if ($batch !== '' && ctype_digit($batch) && strlen($batch) === 4) {
    $where[] = 'a.batch_year = :batch';
    $params[':batch'] = (int) $batch;
}
if ($department !== '') {
    $where[] = 'a.department = :department';
    $params[':department'] = $department;
}
if ($workplace !== '') {
    $where[] = 'a.workplace LIKE :workplace';
    $params[':workplace'] = '%' . $workplace . '%';
}
if ($city !== '') {
    $where[] = 'a.city LIKE :city';
    $params[':city'] = '%' . $city . '%';
}

$orderBy = match ($sort) {
    'name' => 'a.full_name ASC',
    'newest' => 'a.batch_year DESC, a.id DESC',
    default => 'a.batch_year DESC, a.full_name ASC',
};

$sql = "SELECT a.id, a.user_id, a.full_name, a.student_id, a.batch_year, a.department,
               a.email, a.phone, a.workplace, a.job_role, a.city, a.country, a.photo, a.bio
        FROM alumni a JOIN users u ON u.id = a.user_id
        WHERE " . implode(' AND ', $where) . " ORDER BY " . $orderBy;

$stmt = db()->prepare($sql);
$stmt->execute($params);
$alumni = $stmt->fetchAll();

$deptStmt = db()->prepare(
    "SELECT DISTINCT a.department FROM alumni a JOIN users u ON u.id = a.user_id
     WHERE u.status = 'approved' ORDER BY a.department ASC"
);
$deptStmt->execute();
$departments = $deptStmt->fetchAll(PDO::FETCH_COLUMN);

$batchStmt = db()->prepare(
    "SELECT DISTINCT a.batch_year FROM alumni a JOIN users u ON u.id = a.user_id
     WHERE u.status = 'approved' ORDER BY a.batch_year DESC"
);
$batchStmt->execute();
$batches = $batchStmt->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Alumni Directory';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-head">
        <div>
            <span class="eyebrow">Our community</span>
            <h1>Alumni directory</h1>
            <p class="lead">Search by name, passing batch, department, workplace or city. Contact details are visible to signed-in members.</p>
        </div>
        <?php if (is_logged_in()): ?>
            <div class="page-head-actions"><a class="btn btn-primary" href="<?= e(url('edit_profile.php')) ?>">Edit my profile</a></div>
        <?php else: ?>
            <div class="page-head-actions"><a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Add your profile</a></div>
        <?php endif; ?>
    </div>

    <form class="card filter-bar" method="get" action="<?= e(url('alumni.php')) ?>">
        <div class="filter-grid">
            <div class="form-group">
                <label class="form-label" for="q">Keyword</label>
                <input class="form-control" id="q" name="q" type="search" placeholder="Name, student ID, role..." value="<?= e($q) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="batch">Passing batch</label>
                <select class="form-select" id="batch" name="batch">
                    <option value="">All batches</option>
                    <?php foreach ($batches as $year): ?>
                        <option value="<?= (int) $year ?>" <?= $batch === (string) $year ? 'selected' : '' ?>><?= (int) $year ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="department">Department</label>
                <select class="form-select" id="department" name="department">
                    <option value="">All departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <option value="<?= e($dept) ?>" <?= $department === $dept ? 'selected' : '' ?>><?= e($dept) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="workplace">Workplace</label>
                <input class="form-control" id="workplace" name="workplace" type="search" placeholder="Organisation" value="<?= e($workplace) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="city">City</label>
                <input class="form-control" id="city" name="city" type="search" placeholder="City" value="<?= e($city) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="sort">Sort by</label>
                <select class="form-select" id="sort" name="sort">
                    <option value="batch" <?= $sort === 'batch' || $sort === '' ? 'selected' : '' ?>>Newest batch first</option>
                    <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name (A–Z)</option>
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Recently added</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label" for="view">View</label>
                <select class="form-select" id="view" name="view">
                    <option value="cards" <?= $view === 'cards' ? 'selected' : '' ?>>Profile cards</option>
                    <option value="table" <?= $view === 'table' ? 'selected' : '' ?>>Compact table</option>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit">Search</button>
                <a class="btn btn-ghost" href="<?= e(url('alumni.php')) ?>">Reset</a>
            </div>
        </div>
    </form>

    <p class="filter-summary">Showing <strong><?= count($alumni) ?></strong> alumni<?= $batch !== '' ? ' from the class of ' . e($batch) : '' ?>.</p>

    <?php if (!$alumni): ?>
        <div class="card empty-state mt-2">
            <div class="empty-icon">?</div>
            <h3>No matching alumni</h3>
            <p>Try a different keyword or clear the filters to see everyone.</p>
        </div>
    <?php elseif ($view === 'table'): ?>
        <div class="card table-wrap mt-2">
            <table class="table">
                <thead><tr><th>Name</th><th>Batch</th><th>Department</th><th>Workplace</th><th>Location</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($alumni as $person): ?>
                    <tr>
                        <td><strong><?= e($person['full_name']) ?></strong><br><span class="small muted"><?= e($person['student_id']) ?></span></td>
                        <td><?= (int) $person['batch_year'] ?></td>
                        <td><?= e($person['department']) ?></td>
                        <td><?= e($person['workplace'] ?: '—') ?></td>
                        <td><?= e($person['city'] ?: '—') ?></td>
                        <td><a class="btn btn-outline btn-sm" href="<?= e(url('profile.php?id=' . (int) $person['id'])) ?>">View</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="grid grid-3 mt-2">
            <?php foreach ($alumni as $person): ?>
                <article class="card alumni-card">
                    <div class="card-body">
                        <div class="alumni-top">
                            <span class="avatar">
                                <?php if (!empty($person['photo'])): ?>
                                    <img src="<?= e(url('assets/uploads/' . $person['photo'])) ?>" alt="<?= e($person['full_name']) ?>">
                                <?php else: ?>
                                    <?= initials((string) $person['full_name']) ?>
                                <?php endif; ?>
                            </span>
                            <div>
                                <h3 class="alumni-name"><?= e($person['full_name']) ?></h3>
                                <div class="alumni-role"><?= e($person['job_role'] ?: 'Alumni') ?><?= $person['workplace'] ? ' · ' . e($person['workplace']) : '' ?></div>
                            </div>
                        </div>
                        <div class="tag-list mt-2">
                            <span class="badge badge-primary">Class of <?= (int) $person['batch_year'] ?></span>
                            <span class="badge badge-neutral"><?= e($person['department']) ?></span>
                        </div>
                        <div class="alumni-details">
                            <div><strong>Location</strong><span><?= e(trim((string) $person['city'] . ', ' . (string) $person['country'], ', ') ?: '—') ?></span></div>
                            <?php if (is_logged_in()): ?>
                                <div><strong>Email</strong><span><?= e($person['email']) ?></span></div>
                                <?php if ($person['phone']): ?><div><strong>Phone</strong><span><?= e($person['phone']) ?></span></div><?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-footer">
                        <span class="small muted">ID <?= e($person['student_id']) ?></span>
                        <a class="btn btn-outline btn-sm" href="<?= e(url('profile.php?id=' . (int) $person['id'])) ?>">View profile</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
