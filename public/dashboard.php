<?php
// Protected landing page: any logged-in user (admin or member) can see it.
require_once __DIR__ . '/../includes/auth.php';

$user = require_login();

// Load the member profile linked to this login account.
$stmt = db()->prepare(
    'SELECT real_name, gamertag, email, program, favorite_game, gaming_platform, join_date
     FROM members WHERE user_id = ?'
);
$stmt->execute([$user['user_id']]);
$profile = $stmt->fetch();

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Welcome, <?= e($user['username']) ?></h1>
<p>You are logged in as <strong><?= e($user['role']) ?></strong>.</p>
<p><a href="events.php" class="btn btn-primary">Browse events</a></p>

<?php if ($profile): ?>
    <div class="card shadow-sm" style="max-width: 32rem;">
        <div class="card-header">My member profile</div>
        <ul class="list-group list-group-flush">
            <li class="list-group-item"><strong>Name:</strong> <?= e($profile['real_name']) ?></li>
            <li class="list-group-item"><strong>Gamertag:</strong> <?= e($profile['gamertag']) ?></li>
            <li class="list-group-item"><strong>Email:</strong> <?= e($profile['email']) ?></li>
            <li class="list-group-item"><strong>Program:</strong> <?= e($profile['program']) ?></li>
            <li class="list-group-item"><strong>Favorite game:</strong> <?= e($profile['favorite_game']) ?></li>
            <li class="list-group-item"><strong>Platform:</strong> <?= e($profile['gaming_platform']) ?></li>
            <li class="list-group-item"><strong>Joined:</strong> <?= e($profile['join_date']) ?></li>
        </ul>
    </div>
<?php else: ?>
    <div class="alert alert-warning">No member profile is linked to this account yet.</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
