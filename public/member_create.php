<?php
// Admin-only: create a login account and its member profile.
require_once __DIR__ . '/../includes/members.php';

$user = require_role('admin');

$data = blank_member_form();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = read_member_form();
    $errors = validate_member($data, true, null);

    if (!$errors) {
        try {
            $memberId = create_member($data);
            flash("Created member {$data['real_name']} with username {$data['username']}.");
            header("Location: member_view.php?id=$memberId");
            exit;
        } catch (PDOException $e) {
            // Someone else took the username between our check and the insert.
            if (!is_duplicate_key($e)) {
                throw $e;
            }
            $errors['username'] = 'That username is already taken.';
        }
    }
}

$isCreate = true;
$isSelf = false;
$formAction = 'member_create.php';
$cancelUrl = 'members.php';

$pageTitle = 'Add member';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Add member</h1>
<?php require __DIR__ . '/../includes/member_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
