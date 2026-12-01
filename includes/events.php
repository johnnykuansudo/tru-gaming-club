<?php
// Shared code for the event pages: loading, validating, and saving events.
// Any logged-in user can browse events; only Admins can create, edit, or delete them.

require_once __DIR__ . '/auth.php';

// The form fields, in the order they appear on the form.
const EVENT_FIELDS = ['event_name', 'game_title', 'event_date', 'location', 'max_players'];

// Upper limit for max_players, to catch typos like 10000.
const EVENT_MAX_PLAYERS_LIMIT = 1000;

// Longest search text accepted by events.php and event_search.php.
const EVENT_SEARCH_MAX_LENGTH = 100;

// Events whose name or game title contains $query, with registration counts, ordered by date.
// An empty $query returns every event. The search text is a prepared-statement parameter,
// and %, _ and ! inside it are escaped so they match literally instead of acting as wildcards.
function search_events(string $query): array
{
    $sql = 'SELECT e.event_id, e.event_name, e.game_title, e.event_date, e.location, e.max_players,
                   COUNT(r.registration_id) AS registered
            FROM events e
            LEFT JOIN registrations r ON r.event_id = e.event_id';
    $params = [];

    if ($query !== '') {
        $pattern = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query) . '%';
        $sql .= " WHERE e.event_name LIKE ? ESCAPE '!' OR e.game_title LIKE ? ESCAPE '!'";
        $params = [$pattern, $pattern];
    }

    $sql .= ' GROUP BY e.event_id ORDER BY e.event_date';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// The line shown above the results, e.g. '2 event(s) match "rocket".'
function event_search_message(string $query, int $count): string
{
    if ($query === '') {
        return $count === 0 ? 'No events yet.' : "Showing all $count event(s).";
    }
    return $count === 0 ? "No events match \"$query\"." : "$count event(s) match \"$query\".";
}

// What the events list shows for one event. Used for the page and the JSON search results.
function event_summary(array $event): array
{
    return [
        'event_id'    => (int) $event['event_id'],
        'event_name'  => $event['event_name'],
        'game_title'  => $event['game_title'],
        'date'        => format_event_date($event['event_date']),
        'location'    => $event['location'],
        'registered'  => (int) $event['registered'],
        'max_players' => (int) $event['max_players'],
        'is_past'     => is_past_event($event),
    ];
}

// One event plus how many members are registered for it, or null if the ID doesn't exist.
function find_event(int $eventId): ?array
{
    $stmt = db()->prepare(
        'SELECT e.event_id, e.event_name, e.game_title, e.event_date, e.location, e.max_players,
                COUNT(r.registration_id) AS registered
         FROM events e
         LEFT JOIN registrations r ON r.event_id = e.event_id
         WHERE e.event_id = ?
         GROUP BY e.event_id'
    );
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();
    if (!$event) {
        return null;
    }
    $event['event_id'] = (int) $event['event_id'];
    $event['max_players'] = (int) $event['max_players'];
    $event['registered'] = (int) $event['registered'];
    return $event;
}

// The event named by ?id= in the URL. Shows a 404 page if it doesn't exist.
function event_from_url(): array
{
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $event = $id ? find_event($id) : null;

    if ($event === null) {
        http_response_code(404);
        $pageTitle = 'Event not found';
        require __DIR__ . '/header.php';
        echo '<div class="alert alert-warning">That event does not exist.</div>';
        echo '<a href="events.php" class="btn btn-secondary">Back to events</a>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $event;
}

// The members registered for an event, for the detail and delete pages.
function event_registrants(int $eventId): array
{
    $stmt = db()->prepare(
        'SELECT m.real_name, m.gamertag
         FROM registrations r
         JOIN members m ON m.member_id = r.member_id
         WHERE r.event_id = ?
         ORDER BY m.real_name'
    );
    $stmt->execute([$eventId]);
    return $stmt->fetchAll();
}

// "2026-12-05 18:00:00" (database) <-> "2026-12-05T18:00" (datetime-local input).
function event_date_for_input(string $dbDate): string
{
    return date('Y-m-d\TH:i', strtotime($dbDate));
}

// "Sat, Dec 5, 2026, 6:00 PM" for showing on pages.
function format_event_date(string $dbDate): string
{
    return date('D, M j, Y, g:i A', strtotime($dbDate));
}

function is_past_event(array $event): bool
{
    return strtotime($event['event_date']) < time();
}

// Empty form values for the "Add event" page.
function blank_event_form(): array
{
    return array_fill_keys(EVENT_FIELDS, '');
}

// An existing event's values, in the same shape as the form.
function event_form_values(array $event): array
{
    return [
        'event_name'  => $event['event_name'],
        'game_title'  => $event['game_title'],
        'event_date'  => event_date_for_input($event['event_date']),
        'location'    => $event['location'],
        'max_players' => (string) $event['max_players'],
    ];
}

// The submitted form values, trimmed. Anything that isn't a plain string becomes ''.
function read_event_form(): array
{
    $data = [];
    foreach (EVENT_FIELDS as $field) {
        $value = $_POST[$field] ?? '';
        $data[$field] = is_string($value) ? trim($value) : '';
    }
    return $data;
}

// Server-side validation. Returns ['field' => 'error message'], empty if everything is valid.
// $event is the event being edited (null when creating a new one).
function validate_event(array $data, ?array $event): array
{
    $errors = [];

    // Text fields: [label, max length]. All are required.
    $textRules = [
        'event_name' => ['Event name', 100],
        'game_title' => ['Game title', 100],
        'location'   => ['Location', 100],
    ];
    foreach ($textRules as $field => [$label, $max]) {
        if ($data[$field] === '') {
            $errors[$field] = "$label is required.";
        } elseif (mb_strlen($data[$field]) > $max) {
            $errors[$field] = "$label must be $max characters or fewer.";
        }
    }

    // Date and time from the datetime-local input, e.g. 2026-12-05T18:00.
    // New events must be in the future. When editing, a past date is only
    // allowed if it wasn't changed (so old events can still be corrected).
    $date = DateTime::createFromFormat('!Y-m-d\TH:i', $data['event_date']);
    if ($date === false || $date->format('Y-m-d\TH:i') !== $data['event_date']) {
        $errors['event_date'] = 'Enter a valid date and time.';
    } else {
        $unchanged = $event !== null && $data['event_date'] === event_date_for_input($event['event_date']);
        if (!$unchanged && $date->getTimestamp() <= time()) {
            $errors['event_date'] = 'Event date must be in the future.';
        }
    }

    // max_players: a whole number from 1 to the limit. ctype_digit rejects "-3", "1.5", "1e3", and "".
    $limit = EVENT_MAX_PLAYERS_LIMIT;
    if (!ctype_digit($data['max_players']) || (int) $data['max_players'] < 1) {
        $errors['max_players'] = 'Max players must be a whole number of at least 1.';
    } elseif ((int) $data['max_players'] > $limit) {
        $errors['max_players'] = "Max players must be $limit or fewer.";
    } elseif ($event !== null && (int) $data['max_players'] < $event['registered']) {
        // Quick check for the form. update_event() checks again while holding the lock.
        $errors['max_players'] = too_many_registered_message($event['registered']);
    }

    return $errors;
}

// The values to store: the date in database format and max_players as a number.
function event_params(array $data): array
{
    return [
        $data['event_name'],
        $data['game_title'],
        DateTime::createFromFormat('!Y-m-d\TH:i', $data['event_date'])->format('Y-m-d H:i:s'),
        $data['location'],
        (int) $data['max_players'],
    ];
}

// Creates an event and returns its new event_id.
function create_event(array $data): int
{
    $stmt = db()->prepare(
        'INSERT INTO events (event_name, game_title, event_date, location, max_players) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute(event_params($data));
    return (int) db()->lastInsertId();
}

function too_many_registered_message(int $registered): string
{
    return "$registered members are already registered, so max players can't be lower than that.";
}

// Locks the event's row until the transaction ends. register_for_event() and
// update_event() both take this lock first, so they run one at a time per event.
// Returns false if the event no longer exists.
function lock_event(int $eventId): array|false
{
    $stmt = db()->prepare('SELECT event_id, event_date, max_players FROM events WHERE event_id = ? FOR UPDATE');
    $stmt->execute([$eventId]);
    return $stmt->fetch();
}

function count_event_registrations(int $eventId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM registrations WHERE event_id = ?');
    $stmt->execute([$eventId]);
    return (int) $stmt->fetchColumn();
}

// Saves the changes. Returns validation errors (empty array = saved).
// The registration count is re-checked while holding the event lock, so a
// registration can't sneak in between the check and the update.
function update_event(array $event, array $data): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if (!lock_event($event['event_id'])) {
            $pdo->rollBack();
            return ['event_name' => 'This event was deleted by someone else.'];
        }

        $registered = count_event_registrations($event['event_id']);
        if ((int) $data['max_players'] < $registered) {
            $pdo->rollBack();
            return ['max_players' => too_many_registered_message($registered)];
        }

        $stmt = $pdo->prepare(
            'UPDATE events
             SET event_name = ?, game_title = ?, event_date = ?, location = ?, max_players = ?
             WHERE event_id = ?'
        );
        $stmt->execute([...event_params($data), $event['event_id']]);

        $pdo->commit();
        return [];
    } catch (PDOException $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Deletes the event. The foreign key registrations.event_id (ON DELETE CASCADE)
// then deletes its registrations. Members and their login accounts are not affected.
function delete_event(array $event): void
{
    $stmt = db()->prepare('DELETE FROM events WHERE event_id = ?');
    $stmt->execute([$event['event_id']]);
}
