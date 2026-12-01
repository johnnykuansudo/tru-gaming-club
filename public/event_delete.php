<?php
// Admin-only: confirm (GET) and delete (POST) an event.
require_once __DIR__ . '/../includes/events.php';

$user = require_role('admin');
$event = event_from_url();
$registrants = event_registrants($event['event_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    delete_event($event);
    $count = count($registrants);
    flash("Deleted event {$event['event_name']} and its $count registration(s).");
    header('Location: events.php');
    exit;
}

$pageTitle = 'Delete event';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Delete <?= e($event['event_name']) ?>?</h1>

<div class="card border-danger shadow-sm" style="max-width: 40rem;">
    <div class="card-body">
        <p>
            <strong><?= e($event['event_name']) ?></strong> (<?= e($event['game_title']) ?>,
            <?= e(format_event_date($event['event_date'])) ?>) will be permanently deleted.
        </p>

        <?php if (!$registrants): ?>
            <p>Nobody is registered for this event, so no registrations will be removed.</p>
        <?php else: ?>
            <p>
                Its <strong><?= count($registrants) ?></strong> registration(s) will also be deleted.
                These members will no longer be signed up:
            </p>
            <ul>
                <?php foreach ($registrants as $registrant): ?>
                    <li><?= e($registrant['real_name']) ?> (<?= e($registrant['gamertag']) ?>)</li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <p>The members themselves and their login accounts are <strong>not</strong> deleted.</p>
        <p class="text-muted small mb-0">
            Why: the foreign key <code>registrations.event_id</code> uses <code>ON DELETE CASCADE</code>,
            so deleting an event deletes its registrations, and nothing else. This can't be undone.
        </p>
    </div>
    <div class="card-footer d-flex gap-2">
        <form method="post" action="event_delete.php?id=<?= $event['event_id'] ?>" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger">Delete event</button>
        </form>
        <a href="event_view.php?id=<?= $event['event_id'] ?>" class="btn btn-outline-secondary">Cancel</a>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
