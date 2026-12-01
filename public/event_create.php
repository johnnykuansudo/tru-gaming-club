<?php
// Admin-only: create an event.
require_once __DIR__ . '/../includes/events.php';

$user = require_role('admin');

$data = blank_event_form();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = read_event_form();
    $errors = validate_event($data, null);

    if (!$errors) {
        $eventId = create_event($data);
        flash("Created event {$data['event_name']}.");
        header("Location: event_view.php?id=$eventId");
        exit;
    }
}

$isCreate = true;
$formAction = 'event_create.php';
$cancelUrl = 'events.php';

$pageTitle = 'Add event';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Add event</h1>
<?php require __DIR__ . '/../includes/event_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
