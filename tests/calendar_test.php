<?php
/**
 * T6 integration tests: US-04 save to my calendar and US-05 reminders and notifications.
 * Uses its own events (titles start with "T6TEST") and a second student account.
 */
require __DIR__ . '/helpers.php';

db()->exec("DELETE FROM events WHERE title LIKE 'T6TEST%'"); // clean up an earlier run
db()->exec(
    "DELETE FROM notifications WHERE user_id IN (SELECT id FROM users WHERE email LIKE '%student@jeffquant.test')",
);
db()
    ->prepare(
        "INSERT IGNORE INTO users (name, email, password_hash, role)
        VALUES ('Other Student', 'other.student@jeffquant.test', ?, 'student')",
    )
    ->execute([password_hash('Password123!', PASSWORD_DEFAULT)]);
$venueId = (int) db()->query('SELECT id FROM venues ORDER BY id LIMIT 1')->fetchColumn();
$organizerId = (int) db()
    ->query("SELECT id FROM users WHERE email = 'organizer@jeffquant.test'")
    ->fetchColumn();

/** Adds an event straight into the database, $hours from now, and returns its id. */
function addEvent(string $title, int $hours, string $status = 'OPEN'): int {
    global $venueId, $organizerId;
    $start = time() + $hours * 3600;
    db()
        ->prepare(
            'INSERT INTO events (title, description, category, event_date, start_time, end_time,
            venue_id, organizer_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        )
        ->execute([
            $title,
            'About it',
            'Social',
            date('Y-m-d', $start),
            date('H:i', $start),
            '23:59',
            $venueId,
            $organizerId,
            $status,
        ]);
    return (int) db()->lastInsertId();
}

/** The messages a user has about one event. */
function messages(string $who, int $eventId): array {
    [, $r] = call($who, 'GET', '/notifications');
    $mine = array_filter($r['notifications'] ?? [], fn($n) => (int) $n['eventId'] === $eventId);
    return array_values(array_column($mine, 'message'));
}

function calendarIds(string $who): array {
    [, $events] = call($who, 'GET', '/my-calendar');
    return array_map('intval', array_column($events ?? [], 'id'));
}

login('student', 'student@jeffquant.test');
login('other', 'other.student@jeffquant.test');
login('organizer', 'organizer@jeffquant.test');
login('admin', 'admin@jeffquant.test'); // T5: only an admin changes approved events
$later = addEvent('T6TEST Film Night', 5 * 24);
$soon = addEvent('T6TEST Coffee Morning', 2);

echo "Only students have a calendar\n";
check('not logged in -> 401', call('guest', 'POST', "/events/$later/save")[0] === 401);
check('organizer cannot save (403)', call('organizer', 'POST', "/events/$later/save")[0] === 403);
check(
    'organizer cannot open a calendar (403)',
    call('organizer', 'GET', '/my-calendar')[0] === 403,
);

echo "US-04 AC1: saving puts the event in my calendar with a confirmation\n";
[$code, $r] = call('student', 'POST', "/events/$later/save");
check(
    'save -> 200 with a confirmation message',
    $code === 200 && $r['message'] === 'Saved to your calendar',
);
[, $calendar] = call('student', 'GET', '/my-calendar');
$saved = array_values(array_filter($calendar, fn($e) => (int) $e['id'] === $later))[0] ?? [];
check('it is in my calendar', $saved !== []);
check(
    'with the right date, time and venue',
    ($saved['date'] ?? '') === date('Y-m-d', time() + 5 * 86400) &&
        isset($saved['startTime'], $saved['venueName']),
);
check('another student\'s calendar is not affected', !in_array($later, calendarIds('other')));

echo "US-04 AC2: a saved event shows Saved and cannot be saved twice\n";
check('the event says saved: true', call('student', 'GET', "/events/$later")[1]['saved'] === true);
check(
    'for another student it says saved: false',
    call('other', 'GET', "/events/$later")[1]['saved'] === false,
);
[$code, $r] = call('student', 'POST', "/events/$later/save");
check('saving again -> 409', $code === 409 && $r['error'] === 'You have already saved this event');
check('unknown event -> 404', call('student', 'POST', '/events/999999/save')[0] === 404);
$pending = addEvent('T6TEST Pending Talk', 48, 'PENDING_APPROVAL');
check(
    'a pending event cannot be saved (404)',
    call('student', 'POST', "/events/$pending/save")[0] === 404,
);

echo "US-04 AC3: removing takes it out of my calendar and cancels its reminder\n";
$removed = addEvent('T6TEST Removed Quiz', 5 * 24);
call('student', 'POST', "/events/$removed/save");
[$code, $r] = call('student', 'DELETE', "/events/$removed/save");
check('remove -> 200', $code === 200 && $r['saved'] === false);
check('it is no longer in my calendar', !in_array($removed, calendarIds('student')));
check('removing it again -> 404', call('student', 'DELETE', "/events/$removed/save")[0] === 404);
db()
    ->prepare('UPDATE events SET event_date = ?, start_time = ? WHERE id = ?')
    ->execute([date('Y-m-d', time() + 7200), date('H:i', time() + 7200), $removed]);
call('student', 'GET', '/me'); // any request runs the reminder check
check('no reminder for the removed event', messages('student', $removed) === []);

echo "US-05 AC1: a reminder arrives once, within 24 hours of the start\n";
call('student', 'POST', "/events/$soon/save");
call('student', 'GET', '/me'); // the next request sends it
$reminders = messages('student', $soon);
check(
    'reminder for the event 2 hours away',
    count($reminders) === 1 && str_starts_with($reminders[0], 'Reminder: T6TEST Coffee Morning'),
);
call('student', 'GET', '/me');
check('it is not sent twice', count(messages('student', $soon)) === 1);
check('no reminder yet for the event 5 days away', messages('student', $later) === []);
call('other', 'POST', "/events/$soon/save");
$output = shell_exec(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/../api/cron/reminders.php'));
check(
    'the cron script sends the other student\'s reminder',
    str_contains((string) $output, 'reminders sent: 1'),
);
check('the other student has it', count(messages('other', $soon)) === 1);

echo "US-05 AC2: a time or venue change (by the admin, T5) notifies everyone who saved it\n";
[, $event] = call('organizer', 'GET', "/events/$later");
$edit = array_intersect_key(
    $event,
    array_flip(['title', 'description', 'category', 'date', 'startTime', 'endTime', 'venueId']),
);
$oldStart = $event['startTime'];
call('admin', 'PUT', "/events/$later", ['startTime' => '06:00', 'endTime' => '07:00'] + $edit);
$changed = messages('student', $later);
check('the student who saved it is told', count($changed) === 1);
check(
    'the message has the old and the new time',
    str_contains($changed[0] ?? '', 'Was: ') &&
        str_contains($changed[0] ?? '', $oldStart) &&
        str_contains($changed[0] ?? '', '06:00-07:00'),
);
check('a student who did not save it is not told', messages('other', $later) === []);
call(
    'organizer',
    'PUT',
    "/events/$later",
    ['startTime' => '06:00', 'endTime' => '07:00', 'description' => 'New text'] + $edit,
);
check('changing only the description sends nothing', count(messages('student', $later)) === 1);

echo "US-05 AC3: a cancelled event is marked Cancelled and students are told\n";
call('admin', 'POST', "/events/$later/cancel");
$cancelled = messages('student', $later);
check(
    'the student is told it is cancelled',
    count($cancelled) === 2 && str_ends_with($cancelled[0], 'has been cancelled.'),
);
[, $calendar] = call('student', 'GET', '/my-calendar');
$statuses = array_column($calendar, 'status', 'id');
check('it stays in my calendar as CANCELLED', ($statuses[$later] ?? '') === 'CANCELLED');

echo "Notifications\n";
[, $r] = call('student', 'GET', '/notifications');
check('unread count matches the new notifications', $r['unread'] === 3);
check(
    'POST /notifications/read -> unread 0',
    call('student', 'POST', '/notifications/read')[1]['unread'] === 0,
);
[, $r] = call('student', 'GET', '/notifications');
check(
    'they are now all read',
    $r['unread'] === 0 && !in_array(true, array_column($r['notifications'], 'unread'), true),
);
check(
    'organizers can open notifications too',
    call('organizer', 'GET', '/notifications')[0] === 200,
);
check(
    'read needs the custom header (CSRF)',
    (function () {
        global $base;
        $ch = curl_init("$base/api/notifications/read");
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true]);
        curl_exec($ch);
        return curl_getinfo($ch, CURLINFO_HTTP_CODE) === 403;
    })(),
);

db()->exec("DELETE FROM notifications WHERE message LIKE '%T6TEST%'");
db()->exec("DELETE FROM events WHERE title LIKE 'T6TEST%'");
finish();
