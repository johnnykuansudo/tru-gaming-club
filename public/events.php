<?php
// Event list. Any logged-in user can browse; only Admins see the add/edit/delete buttons.
require_once __DIR__ . '/../includes/events.php';

$user = require_login();
$isAdmin = $user['role'] === 'admin';

$events = db()->query(
    'SELECT e.event_id, e.event_name, e.game_title, e.event_date, e.location, e.max_players,
            COUNT(r.registration_id) AS registered
     FROM events e
     LEFT JOIN registrations r ON r.event_id = e.event_id
     GROUP BY e.event_id
     ORDER BY e.event_date'
)->fetchAll();

$pageTitle = 'Events';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 m-0">Events</h1>
    <?php if ($isAdmin): ?>
        <a href="event_create.php" class="btn btn-primary">Add event</a>
    <?php endif; ?>
</div>

<?php if (!$events): ?>
    <p>No events yet.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle bg-white shadow-sm">
            <thead>
                <tr>
                    <th>Event</th><th>Game</th><th>Date</th><th>Location</th>
                    <th>Players</th><th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($events as $event): ?>
                    <?php $id = (int) $event['event_id']; ?>
                    <tr>
                        <td>
                            <?= e($event['event_name']) ?>
                            <?php if (is_past_event($event)): ?>
                                <span class="badge bg-secondary">Past</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($event['game_title']) ?></td>
                        <td class="text-nowrap"><?= e(format_event_date($event['event_date'])) ?></td>
                        <td><?= e($event['location']) ?></td>
                        <td><?= (int) $event['registered'] ?> / <?= (int) $event['max_players'] ?></td>
                        <td class="text-end text-nowrap">
                            <a href="event_view.php?id=<?= $id ?>" class="btn btn-sm btn-outline-primary">View</a>
                            <?php if ($isAdmin): ?>
                                <a href="event_edit.php?id=<?= $id ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                <a href="event_delete.php?id=<?= $id ?>" class="btn btn-sm btn-outline-danger">Delete</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
