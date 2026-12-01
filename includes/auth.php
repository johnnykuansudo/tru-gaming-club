<?php
// Sessions, login checks, role checks, and CSRF protection.
// Every page in public/ includes this file first.

require_once __DIR__ . '/db.php';

// TRU is in Kamloops, BC. Used for "today" in dates such as join_date.
date_default_timezone_set('America/Vancouver');

// The session cookie can't be read by JavaScript and isn't sent on cross-site POSTs.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Escape text before printing it into HTML.
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Bootstrap helpers for showing validation errors next to form fields.
function invalid_class(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="invalid-feedback">' . e($errors[$field]) . '</div>' : '';
}

// The logged-in user (user_id, username, role), or null if nobody is logged in.
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Send visitors who aren't logged in to the login page.
function require_login(): array
{
    $user = refresh_current_user();
    if ($user === null) {
        header('Location: login.php');
        exit;
    }
    return $user;
}

// The logged-in user, re-read from the database, or null if nobody is logged in.
// Re-reading on every request means a deleted account or a changed role takes
// effect right away instead of at the next login.
function refresh_current_user(): ?array
{
    $user = current_user();

    if ($user !== null) {
        $stmt = db()->prepare('SELECT user_id, username, role FROM users WHERE user_id = ?');
        $stmt->execute([$user['user_id']]);
        $row = $stmt->fetch();

        if ($row) {
            $user = [
                'user_id'  => (int) $row['user_id'],
                'username' => $row['username'],
                'role'     => $row['role'],
            ];
            $_SESSION['user'] = $user;
        } else {
            unset($_SESSION['user']);
            $user = null;
        }
    }

    return $user;
}

// Allow only users with the given role. Others get a 403 Forbidden page.
function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        http_response_code(403);
        $pageTitle = 'Access denied';
        require __DIR__ . '/header.php';
        echo '<div class="alert alert-danger">You do not have permission to view this page.</div>';
        echo '<a href="dashboard.php" class="btn btn-secondary">Back to dashboard</a>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $user;
}

// A one-time message shown at the top of the next page (see header.php).
// $type is a Bootstrap alert colour: 'success', 'warning', or 'danger'.
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// A random token stored in the session and placed in every form,
// so other websites can't submit our forms on the user's behalf.
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Invalid form submission. Go back, refresh the page, and try again.');
    }
}
