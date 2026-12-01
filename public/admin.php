<?php
// Admin-only page. The role check runs on the server before anything is shown,
// so typing this URL directly as a member still returns 403 Forbidden.
require_once __DIR__ . '/../includes/auth.php';

$user = require_role('admin');

// Read-only list of accounts and their linked profiles (member CRUD comes later).
$accounts = db()->query(
    'SELECT u.user_id, u.username, u.role, u.created_at, m.gamertag
     FROM users u
     LEFT JOIN members m ON m.user_id = u.user_id
     ORDER BY u.user_id'
)->fetchAll();

$pageTitle = 'Admin';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Admin area</h1>
<p>Only users with the <strong>admin</strong> role can see this page.</p>
<p><a href="members.php" class="btn btn-primary">Manage members</a></p>

<table class="table table-striped bg-white shadow-sm">
    <thead>
        <tr><th>ID</th><th>Username</th><th>Role</th><th>Gamertag</th><th>Created</th></tr>
    </thead>
    <tbody>
        <?php foreach ($accounts as $account): ?>
            <tr>
                <td><?= e((string) $account['user_id']) ?></td>
                <td><?= e($account['username']) ?></td>
                <td><?= e($account['role']) ?></td>
                <td><?= e($account['gamertag']) ?></td>
                <td><?= e($account['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/../includes/footer.php'; ?>
