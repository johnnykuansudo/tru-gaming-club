<?php
// Event registration: a logged-in Admin or Member signs themselves up for an upcoming event.

require_once __DIR__ . '/events.php';

// The member profile linked to a login account, or null if it has none.
// The member_id always comes from here (the logged-in account), never from the form.
function member_id_for_user(int $userId): ?int
{
    $stmt = db()->prepare('SELECT member_id FROM members WHERE user_id = ? ORDER BY member_id LIMIT 1');
    $stmt->execute([$userId]);
    $memberId = $stmt->fetchColumn();
    return $memberId === false ? null : (int) $memberId;
}

function is_registered(int $memberId, int $eventId): bool
{
    $stmt = db()->prepare('SELECT 1 FROM registrations WHERE member_id = ? AND event_id = ?');
    $stmt->execute([$memberId, $eventId]);
    return (bool) $stmt->fetchColumn();
}

// Registers a member for an event. Returns one of:
//   'registered', 'not_found', 'past', 'full', 'already_registered'
function register_for_event(int $memberId, int $eventId): string
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // 1. Lock the event row. Other registrations and capacity edits for this
        //    event wait here until we commit, so the checks below can't go stale.
        $event = lock_event($eventId);
        if (!$event) {
            $pdo->rollBack();
            return 'not_found';
        }

        // 2. Check the rules. These reads happen after we hold the lock, so they
        //    see every registration committed before us.
        if (strtotime($event['event_date']) <= time()) {
            $pdo->rollBack();
            return 'past';
        }
        if (is_registered($memberId, $eventId)) {
            $pdo->rollBack();
            return 'already_registered';
        }
        if (count_event_registrations($eventId) >= (int) $event['max_players']) {
            $pdo->rollBack();
            return 'full';
        }

        // 3. Insert. UNIQUE(member_id, event_id) is the last line of defence against duplicates.
        $stmt = $pdo->prepare('INSERT INTO registrations (member_id, event_id) VALUES (?, ?)');
        $stmt->execute([$memberId, $eventId]);

        $pdo->commit();
        return 'registered';
    } catch (PDOException $e) {
        $pdo->rollBack();
        if (is_duplicate_key($e)) {
            return 'already_registered';
        }
        throw $e;
    }
}
