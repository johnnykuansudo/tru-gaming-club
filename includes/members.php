<?php
// Shared code for the Admin member pages: loading, validating, and saving members.
// A "member" here means a login account (users) plus its linked profile (members).

require_once __DIR__ . '/auth.php';

const MEMBER_ROLES = ['admin', 'member'];

// The form fields, in the order they appear on the form.
const MEMBER_FIELDS = [
    'username', 'role', 'real_name', 'gamertag', 'email',
    'program', 'favorite_game', 'gaming_platform', 'join_date',
];

// One member and its login account, or null if the ID doesn't exist.
function find_member(int $memberId): ?array
{
    $stmt = db()->prepare(
        'SELECT m.member_id, m.user_id, m.real_name, m.gamertag, m.email, m.program,
                m.favorite_game, m.gaming_platform, m.join_date,
                u.username, u.role, u.created_at
         FROM members m
         JOIN users u ON u.user_id = m.user_id
         WHERE m.member_id = ?'
    );
    $stmt->execute([$memberId]);
    $member = $stmt->fetch();
    if (!$member) {
        return null;
    }
    $member['member_id'] = (int) $member['member_id'];
    $member['user_id'] = (int) $member['user_id'];
    return $member;
}

// The member named by ?id= in the URL. Shows a 404 page if it doesn't exist.
function member_from_url(): array
{
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $member = $id ? find_member($id) : null;

    if ($member === null) {
        http_response_code(404);
        $pageTitle = 'Member not found';
        require __DIR__ . '/header.php';
        echo '<div class="alert alert-warning">That member does not exist.</div>';
        echo '<a href="members.php" class="btn btn-secondary">Back to members</a>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $member;
}

// Empty form values for the "Add member" page.
function blank_member_form(): array
{
    $data = array_fill_keys(MEMBER_FIELDS, '');
    $data['role'] = 'member';
    $data['join_date'] = date('Y-m-d');
    return $data;
}

// The submitted form values, trimmed. Anything that isn't a plain string becomes ''.
function read_member_form(): array
{
    $data = [];
    foreach (MEMBER_FIELDS as $field) {
        $value = $_POST[$field] ?? '';
        $data[$field] = is_string($value) ? trim($value) : '';
    }
    // Passwords are not trimmed: spaces are allowed in passwords.
    foreach (['password', 'password_confirm'] as $field) {
        $value = $_POST[$field] ?? '';
        $data[$field] = is_string($value) ? $value : '';
    }
    return $data;
}

// Server-side validation. Returns ['field' => 'error message'], empty if everything is valid.
// $userId is the account being edited (null when creating a new member).
function validate_member(array $data, bool $passwordRequired, ?int $userId): array
{
    $errors = [];

    // Username: 3-50 letters, digits, dots, dashes, or underscores, and not taken.
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $data['username'])) {
        $errors['username'] = 'Username must be 3-50 characters: letters, numbers, dot, dash, or underscore.';
    } else {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE username = ? AND user_id <> ?');
        $stmt->execute([$data['username'], $userId ?? 0]);
        if ($stmt->fetch()) {
            $errors['username'] = 'That username is already taken.';
        }
    }

    if (!in_array($data['role'], MEMBER_ROLES, true)) {
        $errors['role'] = 'Choose a valid role.';
    }

    // Password: required when creating, optional when editing (blank = keep current).
    // bcrypt only uses the first 72 bytes, so longer passwords are rejected.
    if ($passwordRequired || $data['password'] !== '') {
        if (strlen($data['password']) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        } elseif (strlen($data['password']) > 72) {
            $errors['password'] = 'Password must be 72 characters or fewer.';
        } elseif ($data['password'] !== $data['password_confirm']) {
            $errors['password_confirm'] = 'The passwords do not match.';
        }
    }

    // Text fields: [label, max length, required?]
    $textRules = [
        'real_name'       => ['Real name', 100, true],
        'gamertag'        => ['Gamertag', 50, true],
        'email'           => ['Email', 100, true],
        'program'         => ['Program', 100, true],
        'favorite_game'   => ['Favorite game', 100, false],
        'gaming_platform' => ['Gaming platform', 50, false],
    ];
    foreach ($textRules as $field => [$label, $max, $required]) {
        if ($required && $data[$field] === '') {
            $errors[$field] = "$label is required.";
        } elseif (mb_strlen($data[$field]) > $max) {
            $errors[$field] = "$label must be $max characters or fewer.";
        }
    }

    if (!isset($errors['email']) && filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Enter a valid email address.';
    }

    // Join date: a real calendar date in YYYY-MM-DD form, not in the future.
    $date = DateTime::createFromFormat('!Y-m-d', $data['join_date']);
    if ($date === false || $date->format('Y-m-d') !== $data['join_date']) {
        $errors['join_date'] = 'Enter a valid date.';
    } elseif ($data['join_date'] > date('Y-m-d')) {
        $errors['join_date'] = 'Join date cannot be in the future.';
    }

    return $errors;
}

// Optional fields are stored as NULL when left blank.
function null_if_blank(string $value): ?string
{
    return $value === '' ? null : $value;
}

// True if a database error is a duplicate value in a UNIQUE column (MySQL error 1062).
function is_duplicate_key(PDOException $e): bool
{
    return ($e->errorInfo[1] ?? null) === 1062;
}

// Creates the login account and its member profile together. Returns the new member_id.
function create_member(array $data): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)');
        $stmt->execute([$data['username'], password_hash($data['password'], PASSWORD_DEFAULT), $data['role']]);
        $userId = (int) $pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'INSERT INTO members (user_id, real_name, gamertag, email, program, favorite_game, gaming_platform, join_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId, $data['real_name'], $data['gamertag'], $data['email'], $data['program'],
            null_if_blank($data['favorite_game']), null_if_blank($data['gaming_platform']), $data['join_date'],
        ]);
        $memberId = (int) $pdo->lastInsertId();

        $pdo->commit();
        return $memberId;
    } catch (PDOException $e) {
        $pdo->rollBack(); // Undo the users row too, so we never keep half a member.
        throw $e;
    }
}

// Updates the login account and member profile together.
// The password only changes when a new one was entered.
function update_member(array $member, array $data): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('UPDATE users SET username = ?, role = ? WHERE user_id = ?');
        $stmt->execute([$data['username'], $data['role'], $member['user_id']]);

        if ($data['password'] !== '') {
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?');
            $stmt->execute([password_hash($data['password'], PASSWORD_DEFAULT), $member['user_id']]);
        }

        $stmt = $pdo->prepare(
            'UPDATE members
             SET real_name = ?, gamertag = ?, email = ?, program = ?,
                 favorite_game = ?, gaming_platform = ?, join_date = ?
             WHERE member_id = ?'
        );
        $stmt->execute([
            $data['real_name'], $data['gamertag'], $data['email'], $data['program'],
            null_if_blank($data['favorite_game']), null_if_blank($data['gaming_platform']), $data['join_date'],
            $member['member_id'],
        ]);

        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// How many events this member is registered for.
function count_registrations(int $memberId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM registrations WHERE member_id = ?');
    $stmt->execute([$memberId]);
    return (int) $stmt->fetchColumn();
}

// Deletes the member's login account. The foreign keys (ON DELETE CASCADE) then
// delete the member profile, and deleting the profile deletes its registrations.
function delete_member(array $member): void
{
    $stmt = db()->prepare('DELETE FROM users WHERE user_id = ?');
    $stmt->execute([$member['user_id']]);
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
