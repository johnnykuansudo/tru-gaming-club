<?php
// Protected landing page: any logged-in user (admin or member) can see it.
// Admins get live club counts; Members get upcoming events and their own registrations.
// Both keep their member profile card.
require_once __DIR__ . '/../includes/dashboard.php';

$user = require_login();
$isAdmin = $user['role'] === 'admin';
$now = dashboard_now();

// Load the member profile linked to this login account.
$stmt = db()->prepare(
    'SELECT member_id, real_name, gamertag, email, program, favorite_game, gaming_platform, join_date
     FROM members WHERE user_id = ?'
);
$stmt->execute([$user['user_id']]);
$profile = $stmt->fetch();
$memberId = $profile ? (int) $profile['member_id'] : null;

if ($isAdmin) {
    $counts = admin_dashboard_counts($now);
} else {
    $upcoming = upcoming_events($now, $memberId, 5);
    $myRegistrations = $memberId !== null ? my_upcoming_registrations($memberId, $now) : [];
}

$pageTitle = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Welcome, <?= e($user['username']) ?></h1>
<p>You are logged in as <strong><?= e($user['role']) ?></strong>.</p>

<div class="row g-4">
    <div class="col-lg-8">
        <?php if ($isAdmin): ?>
            <h2 class="h5">Club at a glance</h2>
            <div class="row g-3 mb-3">
                <?php
                $tiles = [
                    ['Members', $counts['members'], 'members.php', 'Manage members'],
                    ['Upcoming events', $counts['upcoming_events'], 'events.php', 'Manage events'],
                    ['Registrations for upcoming events', $counts['upcoming_registrations'], 'events.php', 'See events'],
                ];
                ?>
                <?php foreach ($tiles as [$label, $count, $href, $linkText]): ?>
                    <div class="col-sm-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <div class="display-6 fw-semibold"><?= $count ?></div>
                                <div class="text-muted"><?= e($label) ?></div>
                            </div>
                            <div class="card-footer bg-white">
                                <a href="<?= e($href) ?>" class="stretched-link"><?= e($linkText) ?></a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="member_create.php" class="btn btn-outline-primary">Add member</a>
                <a href="event_create.php" class="btn btn-outline-primary">Add event</a>
                <a href="admin.php" class="btn btn-outline-secondary">Admin area</a>
            </div>
        <?php else: ?>
            <h2 class="h5">My upcoming registrations</h2>
            <?php if ($memberId === null): ?>
                <p class="text-muted">Your account has no member profile, so you can't register for events yet.</p>
            <?php elseif (!$myRegistrations): ?>
                <p class="text-muted">
                    You haven't registered for any upcoming events yet.
                    <a href="events.php">Browse events</a> to sign up.
                </p>
            <?php else: ?>
                <div class="list-group shadow-sm mb-4">
                    <?php foreach ($myRegistrations as $event): ?>
                        <a href="event_view.php?id=<?= (int) $event['event_id'] ?>" class="list-group-item list-group-item-action">
                            <div class="fw-semibold"><?= e($event['event_name']) ?></div>
                            <small class="text-muted">
                                <?= e($event['game_title']) ?> · <?= e(format_event_date($event['event_date'])) ?> · <?= e($event['location']) ?>
                            </small>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h2 class="h5">Upcoming events</h2>
            <?php if (!$upcoming): ?>
                <p class="text-muted">No upcoming events yet. Check back soon.</p>
            <?php else: ?>
                <div class="list-group shadow-sm mb-2">
                    <?php foreach ($upcoming as $event): ?>
                        <?php $spotsLeft = max(0, (int) $event['max_players'] - (int) $event['registered']); ?>
                        <a href="event_view.php?id=<?= (int) $event['event_id'] ?>"
                           class="list-group-item list-group-item-action d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <div class="fw-semibold"><?= e($event['event_name']) ?></div>
                                <small class="text-muted">
                                    <?= e($event['game_title']) ?> · <?= e(format_event_date($event['event_date'])) ?>
                                </small>
                            </div>
                            <?php if ($event['is_registered']): ?>
                                <span class="badge bg-success">Registered</span>
                            <?php elseif ($spotsLeft === 0): ?>
                                <span class="badge bg-danger">Full</span>
                            <?php else: ?>
                                <span class="badge bg-secondary text-nowrap"><?= $spotsLeft ?> left</span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
                <a href="events.php">See all events</a>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="col-lg-4">
        <?php if ($profile): ?>
            <div class="card shadow-sm">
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
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
