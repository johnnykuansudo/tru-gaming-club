<?php
// Event detail. Any logged-in user can view it and register themselves;
// only Admins see the edit/delete buttons and the names of registered members.
require_once __DIR__ . '/../includes/registrations.php';

$user = require_login();
$isAdmin = $user['role'] === 'admin';
$event = event_from_url();
$registrants = event_registrants($event['event_id']);

$spotsLeft = max(0, $event['max_players'] - $event['registered']);
$isPast = is_past_event($event);

// The current user's registration status, worked out on the server on every page load.
$memberId = member_id_for_user($user['user_id']);
$isRegistered = $memberId !== null && is_registered($memberId, $event['event_id']);

$pageTitle = $event['event_name'];
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">
    <?= e($event['event_name']) ?>
    <?php if ($isPast): ?>
        <span class="badge bg-secondary align-middle fs-6">Past</span>
    <?php elseif ($spotsLeft === 0): ?>
        <span class="badge bg-danger align-middle fs-6">Full</span>
    <?php endif; ?>
</h1>

<div class="card shadow-sm mb-3" style="max-width: 40rem;">
    <ul class="list-group list-group-flush">
        <li class="list-group-item"><strong>Game:</strong> <?= e($event['game_title']) ?></li>
        <li class="list-group-item"><strong>Date:</strong> <?= e(format_event_date($event['event_date'])) ?></li>
        <li class="list-group-item"><strong>Location:</strong> <?= e($event['location']) ?></li>
        <li class="list-group-item">
            <strong>Players:</strong> <?= $event['registered'] ?> registered of <?= $event['max_players'] ?> spots
            (<?= $spotsLeft ?> left)
        </li>
    </ul>
</div>

<div class="card shadow-sm mb-3" style="max-width: 40rem;">
    <div class="card-body">
        <h2 class="h5">Your registration</h2>
        <?php if ($memberId === null): ?>
            <p class="mb-0 text-warning-emphasis">
                Your account has no member profile, so you cannot register for events. Ask an Admin to add one.
            </p>
        <?php elseif ($isRegistered): ?>
            <p class="mb-0"><span class="badge bg-success">Registered</span> You are registered for this event.</p>
        <?php elseif ($isPast): ?>
            <p class="mb-0">This event has already started, so registration is closed.</p>
        <?php elseif ($spotsLeft === 0): ?>
            <p class="mb-0">This event is full.</p>
        <?php else: ?>
            <p>You are not registered yet.</p>
            <form method="post" action="event_register.php?id=<?= $event['event_id'] ?>" class="m-0">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-success">Register</button>
            </form>
        <?php endif; ?>
    </div>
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
