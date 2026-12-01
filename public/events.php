<?php
// Event list with live search. Any logged-in user can browse; only Admins see the add/edit/delete buttons.
// The page works without JavaScript (the search form submits ?q=...); js/event-search.js
// upgrades it to update the results as you type, using event_search.php.
require_once __DIR__ . '/../includes/events.php';

$user = require_login();
$isAdmin = $user['role'] === 'admin';

$query = $_GET['q'] ?? '';
$query = is_string($query) ? mb_substr(trim($query), 0, EVENT_SEARCH_MAX_LENGTH) : '';
$events = array_map('event_summary', search_events($query));

$pageTitle = 'Events';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 m-0">Events</h1>
    <?php if ($isAdmin): ?>
        <a href="event_create.php" class="btn btn-primary">Add event</a>
    <?php endif; ?>
</div>

<form id="event-search-form" method="get" action="events.php" role="search" class="mb-2" style="max-width: 32rem;">
    <label for="event-search" class="form-label">Search by event name or game title</label>
    <div class="input-group">
        <input type="search" class="form-control" id="event-search" name="q" value="<?= e($query) ?>"
               maxlength="<?= EVENT_SEARCH_MAX_LENGTH ?>" placeholder="e.g. Rocket League" autocomplete="off">
        <button type="submit" class="btn btn-outline-secondary">Search</button>
    </div>
</form>

<p id="event-search-status" class="text-muted" aria-live="polite">
    <?= e(event_search_message($query, count($events))) ?>
</p>

<div id="event-results" class="table-responsive" <?= $events ? '' : 'hidden' ?>>
    <table class="table table-striped align-middle bg-white shadow-sm">
        <thead>
            <tr>
                <th>Event</th><th>Game</th><th>Date</th><th>Location</th>
                <th>Players</th><th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody id="event-rows">
            <?php foreach ($events as $event): ?>
                <?php $id = $event['event_id']; ?>
                <tr>
                    <td>
                        <?= e($event['event_name']) ?>
                        <?php if ($event['is_past']): ?>
                            <span class="badge bg-secondary">Past</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($event['game_title']) ?></td>
                    <td class="text-nowrap"><?= e($event['date']) ?></td>
                    <td><?= e($event['location']) ?></td>
                    <td><?= $event['registered'] ?> / <?= $event['max_players'] ?></td>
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

<script src="js/event-search.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
