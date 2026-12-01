<?php
// Admin-only: confirm (GET) and delete (POST) a member.
require_once __DIR__ . '/../includes/members.php';

$user = require_role('admin');
$member = member_from_url();
$registrations = count_registrations($member['member_id']);

// Admins can't delete their own account. This also means at least one admin always remains.
$isSelf = $member['user_id'] === $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if ($isSelf) {
        http_response_code(403);
    } else {
        delete_member($member);
        flash("Deleted {$member['real_name']}, the login account {$member['username']}, and $registrations event registration(s).");
        header('Location: members.php');
        exit;
    }
}

$pageTitle = 'Delete member';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Delete <?= e($member['real_name']) ?>?</h1>

<?php if ($isSelf): ?>
    <div class="alert alert-warning">You can't delete your own account while you are logged in with it.</div>
    <a href="member_view.php?id=<?= $member['member_id'] ?>" class="btn btn-outline-secondary">Back</a>
<?php else: ?>
    <div class="card border-danger shadow-sm" style="max-width: 40rem;">
        <div class="card-body">
            <p>Deleting this member permanently removes:</p>
            <ul>
                <li>The member profile for <strong><?= e($member['real_name']) ?></strong> (gamertag <?= e($member['gamertag']) ?>).</li>
                <li>
                    The linked login account <strong><?= e($member['username']) ?></strong> (<?= e($member['role']) ?>).
                    They can no longer log in, and if they are logged in now, they are logged out on their next click.
                </li>
                <li>
                    Their <strong><?= $registrations ?></strong> event registration(s).
                    The events themselves are not deleted.
                </li>
            </ul>
            <p class="text-muted small mb-0">
                Why: the database deletes the login account, and its foreign keys (<code>ON DELETE CASCADE</code>)
                then delete the linked profile and that profile's registrations, so nothing is left behind.
                This can't be undone.
            </p>
        </div>
        <div class="card-footer d-flex gap-2">
            <form method="post" action="member_delete.php?id=<?= $member['member_id'] ?>" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger">Delete member and login account</button>
            </form>
            <a href="member_view.php?id=<?= $member['member_id'] ?>" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
