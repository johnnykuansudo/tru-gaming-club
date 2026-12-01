<?php
// Admin-only: edit a member's login account and profile.
require_once __DIR__ . '/../includes/members.php';

$user = require_role('admin');
$member = member_from_url();

// Admins can't change their own role, so they can't lock themselves out of the admin pages.
$isSelf = $member['user_id'] === $user['user_id'];

$data = $member + ['password' => '', 'password_confirm' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = read_member_form();
    if ($isSelf) {
        $data['role'] = $member['role'];
    }
    $errors = validate_member($data, false, $member['user_id']);

    if (!$errors) {
        try {
            update_member($member, $data);
            flash("Saved changes to {$data['real_name']}.");
            header("Location: member_view.php?id={$member['member_id']}");
            exit;
        } catch (PDOException $e) {
            if (!is_duplicate_key($e)) {
                throw $e;
            }
            $errors['username'] = 'That username is already taken.';
        }
    }
}

$isCreate = false;
$formAction = "member_edit.php?id={$member['member_id']}";
$cancelUrl = "member_view.php?id={$member['member_id']}";

$pageTitle = 'Edit member';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Edit <?= e($member['real_name']) ?></h1>
<?php require __DIR__ . '/../includes/member_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
