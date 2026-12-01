<?php
// Event detail. Any logged-in user can view; only Admins see the edit/delete buttons.
require_once __DIR__ . '/../includes/events.php';

$user = require_login();
$isAdmin = $user['role'] === 'admin';
$event = event_from_url();
$registrants = event_registrants($event['event_id']);

$pageTitle = $event['event_name'];
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">
    <?= e($event['event_name']) ?>
    <?php if (is_past_event($event)): ?>
        <span class="badge bg-secondary align-middle fs-6">Past</span>
    <?php endif; ?>
</h1>

<div class="card shadow-sm mb-3" style="max-width: 40rem;">
    <ul class="list-group list-group-flush">
        <li class="list-group-item"><strong>Game:</strong> <?= e($event['game_title']) ?></li>
        <li class="list-group-item"><strong>Date:</strong> <?= e(format_event_date($event['event_date'])) ?></li>
        <li class="list-group-item"><strong>Location:</strong> <?= e($event['location']) ?></li>
        <li class="list-group-item">
            <strong>Players:</strong> <?= $event['registered'] ?> registered of <?= $event['max_players'] ?> spots
        </li>
    </ul>
</div>

<?php if ($isAdmin): ?>
    <h2 class="h5">Registered members</h2>
    <?php if (!$registrants): ?>
        <p class="text-muted">Nobody has registered yet.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($registrants as $registrant): ?>
                <li><?= e($registrant['real_name']) ?> (<?= e($registrant['gamertag']) ?>)</li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
<?php endif; ?>

<div class="d-flex gap-2">
    <?php if ($isAdmin): ?>
        <a href="event_edit.php?id=<?= $event['event_id'] ?>" class="btn btn-primary">Edit</a>
        <a href="event_delete.php?id=<?= $event['event_id'] ?>" class="btn btn-outline-danger">Delete</a>
    <?php endif; ?>
    <a href="events.php" class="btn btn-outline-secondary">Back to events</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
