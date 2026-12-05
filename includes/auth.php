<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

/** Return the logged-in user (with basic alumni data), or null. */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT u.id, u.name, u.email, u.role, u.status, u.created_at,
                u.photo AS account_photo,
                a.id AS alumni_id, a.photo AS alumni_photo
         FROM users u
         LEFT JOIN alumni a ON a.user_id = u.id
         WHERE u.id = :id
         LIMIT 1'
    );
    $stmt->execute([':id' => (int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

function is_approved(): bool
{
    $user = current_user();
    return $user !== null && $user['status'] === 'approved';
}

/** Send guests to the login page. */
function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('Please log in to continue.', 'error');
        redirect('login.php');
    }
}

/** Send non-admins to the home page. */
function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        set_flash('You do not have permission to open that page.', 'error');
        redirect('index.php');
    }
}

/** Pending accounts may browse, but cannot publish jobs or events. */
function require_approved(): void
{
    require_login();
    if (!is_approved()) {
        set_flash('Your account is pending admin approval. You can post once it is approved.', 'error');
        redirect('index.php');
    }
}

/**
 * Verify credentials and create the session.
 * Returns [success, message].
 */
function attempt_login(string $email, string $password): array
{
    $email = strtolower(trim($email));

    $stmt = db()->prepare(
        'SELECT id, name, email, password, role, status
         FROM users WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string) $user['password'])) {
        return [false, 'Invalid email or password. Please try again.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];

    if ($user['status'] === 'pending') {
        return [true, 'You are logged in. An admin still needs to approve your account.'];
    }

    return [true, 'Welcome back, ' . $user['name'] . '!'];
}
