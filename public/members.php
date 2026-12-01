<?php
// Admin-only list of all club members.
require_once __DIR__ . '/../includes/members.php';

$user = require_role('admin');

$members = db()->query(
    'SELECT m.member_id, m.real_name, m.gamertag, m.program, m.join_date, u.username, u.role
     FROM members m
     JOIN users u ON u.user_id = m.user_id
     ORDER BY m.real_name'
)->fetchAll();

$pageTitle = 'Members';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 m-0">Members</h1>
    <a href="member_create.php" class="btn btn-primary">Add member</a>
</div>

<?php if (!$members): ?>
    <p>No members yet.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle bg-white shadow-sm">
            <thead>
                <tr>
                    <th>Name</th><th>Gamertag</th><th>Username</th><th>Role</th>
                    <th>Program</th><th>Joined</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($members as $member): ?>
                    <?php $id = (int) $member['member_id']; ?>
                    <tr>
                        <td><?= e($member['real_name']) ?></td>
                        <td><?= e($member['gamertag']) ?></td>
                        <td><?= e($member['username']) ?></td>
                        <td><span class="badge bg-secondary"><?= e($member['role']) ?></span></td>
                        <td><?= e($member['program']) ?></td>
                        <td><?= e($member['join_date']) ?></td>
                        <td class="text-end text-nowrap">
                            <a href="member_view.php?id=<?= $id ?>" class="btn btn-sm btn-outline-primary">View</a>
                            <a href="member_edit.php?id=<?= $id ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                            <a href="member_delete.php?id=<?= $id ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
