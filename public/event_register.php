<?php
// Registers the logged-in user (Admin or Member) for an event. POST only, with a CSRF token.
require_once __DIR__ . '/../includes/registrations.php';

$user = require_login();
$event = event_from_url();
$viewUrl = "event_view.php?id={$event['event_id']}";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $viewUrl");
    exit;
}
verify_csrf();

// Work out who is registering from the session, not from anything in the form.
$memberId = member_id_for_user($user['user_id']);

if ($memberId === null) {
    flash('Your account has no member profile, so you cannot register for events. Ask an Admin to add one.', 'warning');
} else {
    $result = register_for_event($memberId, $event['event_id']);
    $messages = [
        'registered'         => ["You are registered for {$event['event_name']}.", 'success'],
        'already_registered' => ['You are already registered for this event.', 'warning'],
        'full'               => ['Sorry, this event is full.', 'danger'],
        'past'               => ['This event has already started, so registration is closed.', 'danger'],
        'not_found'          => ['That event no longer exists.', 'danger'],
    ];
    [$message, $type] = $messages[$result];
    flash($message, $type);

    if ($result === 'not_found') {
        header('Location: events.php');
        exit;
    }
}

header("Location: $viewUrl");
exit;
