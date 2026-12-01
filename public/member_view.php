<?php
// Admin-only detail page for one member.
require_once __DIR__ . '/../includes/members.php';

$user = require_role('admin');
$member = member_from_url();
$registrations = count_registrations($member['member_id']);

$pageTitle = $member['real_name'];
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($member['real_name']) ?> <small class="text-muted"><?= e($member['gamertag']) ?></small></h1>

<div class="card shadow-sm mb-3" style="max-width: 40rem;">
    <ul class="list-group list-group-flush">
        <li class="list-group-item"><strong>Username:</strong> <?= e($member['username']) ?></li>
        <li class="list-group-item"><strong>Role:</strong> <?= e($member['role']) ?></li>
        <li class="list-group-item"><strong>Email:</strong> <?= e($member['email']) ?></li>
        <li class="list-group-item"><strong>Program:</strong> <?= e($member['program']) ?></li>
        <li class="list-group-item"><strong>Favorite game:</strong> <?= e($member['favorite_game'] ?? '—') ?></li>
        <li class="list-group-item"><strong>Gaming platform:</strong> <?= e($member['gaming_platform'] ?? '—') ?></li>
        <li class="list-group-item"><strong>Joined:</strong> <?= e($member['join_date']) ?></li>
        <li class="list-group-item"><strong>Event registrations:</strong> <?= $registrations ?></li>
        <li class="list-group-item"><strong>Account created:</strong> <?= e($member['created_at']) ?></li>
    </ul>
</div>

<div class="d-flex gap-2">
    <a href="member_edit.php?id=<?= $member['member_id'] ?>" class="btn btn-primary">Edit</a>
    <a href="member_delete.php?id=<?= $member['member_id'] ?>" class="btn btn-outline-danger">Delete</a>
    <a href="members.php" class="btn btn-outline-secondary">Back to members</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
