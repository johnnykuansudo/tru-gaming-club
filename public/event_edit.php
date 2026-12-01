<?php
// Admin-only: edit an event.
require_once __DIR__ . '/../includes/events.php';

$user = require_role('admin');
$event = event_from_url();

$data = event_form_values($event);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = read_event_form();
    $errors = validate_event($data, $event);

    if (!$errors) {
        $errors = update_event($event, $data);
    }
    if (!$errors) {
        flash("Saved changes to {$data['event_name']}.");
        header("Location: event_view.php?id={$event['event_id']}");
        exit;
    }
}

$isCreate = false;
$formAction = "event_edit.php?id={$event['event_id']}";
$cancelUrl = "event_view.php?id={$event['event_id']}";

$pageTitle = 'Edit event';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">Edit <?= e($event['event_name']) ?></h1>
<?php require __DIR__ . '/../includes/event_form.php'; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
