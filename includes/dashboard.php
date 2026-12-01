<?php
// Queries for the role-based dashboard (public/dashboard.php).
// "Now" is passed in from PHP (America/Vancouver) instead of using MySQL's NOW(),
// because the MySQL server's clock can be in a different time zone.

require_once __DIR__ . '/registrations.php';

// The current date and time in the format stored in events.event_date.
function dashboard_now(): string
{
    return date('Y-m-d H:i:s');
}

// Admin: live club-wide counts.
function admin_dashboard_counts(string $now): array
{
    $stmt = db()->prepare(
        'SELECT
            (SELECT COUNT(*) FROM members) AS members,
            (SELECT COUNT(*) FROM events WHERE event_date > ?) AS upcoming_events,
            (SELECT COUNT(*) FROM registrations r
             JOIN events e ON e.event_id = r.event_id
             WHERE e.event_date > ?) AS upcoming_registrations'
    );
    $stmt->execute([$now, $now]);
    return array_map('intval', $stmt->fetch());
}

// The next upcoming events with how many spots are left, and whether $memberId is registered.
// Only counts are used for other members, never their names.
function upcoming_events(string $now, ?int $memberId, int $limit): array
{
    $stmt = db()->prepare(
        'SELECT e.event_id, e.event_name, e.game_title, e.event_date, e.location, e.max_players,
                COUNT(r.registration_id) AS registered,
                MAX(r.member_id = ?) AS is_registered
         FROM events e
         LEFT JOIN registrations r ON r.event_id = e.event_id
         WHERE e.event_date > ?
         GROUP BY e.event_id
         ORDER BY e.event_date
         LIMIT ' . (int) $limit
    );
    $stmt->execute([$memberId ?? 0, $now]);
    return $stmt->fetchAll();
}

// The upcoming events this member is registered for, soonest first.
function my_upcoming_registrations(int $memberId, string $now): array
{
    $stmt = db()->prepare(
        'SELECT e.event_id, e.event_name, e.game_title, e.event_date, e.location
         FROM registrations r
         JOIN events e ON e.event_id = r.event_id
         WHERE r.member_id = ? AND e.event_date > ?
         ORDER BY e.event_date'
    );
    $stmt->execute([$memberId, $now]);
    return $stmt->fetchAll();
}
