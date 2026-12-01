<?php
// JSON endpoint for the live search on events.php. Any logged-in user (Admin or Member).
//   GET event_search.php?q=rocket
//   200 {"query": "rocket", "message": "...", "can_manage": false, "events": [...]}
//   400 / 401 {"error": "..."}
require_once __DIR__ . '/../includes/events.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function send_json(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// Not logged in: answer with JSON 401 instead of redirecting, so the page's JavaScript
// can show a clear message (fetch() would otherwise follow the redirect to the login page).
$user = refresh_current_user();
if ($user === null) {
    send_json(401, ['error' => 'Your session has ended. Please log in again.']);
}

// Release the session file now, so quick back-to-back searches don't wait for each other.
session_write_close();

$query = $_GET['q'] ?? '';
if (!is_string($query)) {
    send_json(400, ['error' => 'Invalid search.']);
}
$query = trim($query);
if (mb_strlen($query) > EVENT_SEARCH_MAX_LENGTH) {
    send_json(400, ['error' => 'Search text must be ' . EVENT_SEARCH_MAX_LENGTH . ' characters or fewer.']);
}

$events = search_events($query);

send_json(200, [
    'query'      => $query,
    'message'    => event_search_message($query, count($events)),
    // Only decides whether Edit/Delete buttons are drawn. Those pages check the role themselves.
    'can_manage' => $user['role'] === 'admin',
    'events'     => array_map('event_summary', $events),
]);
