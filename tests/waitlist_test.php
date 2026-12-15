<?php
/**
 * T7 integration tests: PB-02 waitlist (FR-13, FR-14, FR-15, FR-18).
 * An event with 2 places and four students: two get a place, two wait, and places move up.
 */
require __DIR__ . '/helpers.php';

db()->exec("DELETE FROM notifications WHERE message LIKE '%T7TEST%'"); // clean up an earlier run
db()->exec("DELETE FROM events WHERE title LIKE 'T7TEST%'");
$addUser = db()->prepare(
    'INSERT IGNORE INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)',
);
$hash = password_hash('Password123!', PASSWORD_DEFAULT);
$students = [
    'a' => ['Ibrahim Student', 'student@jeffquant.test'],
    'b' => ['Other Student', 'other.student@jeffquant.test'],
    'c' => ['Third Student', 'third.student@jeffquant.test'],
    'd' => ['Fourth Student', 'fourth.student@jeffquant.test'],
];
foreach ($students as [$name, $email]) {
    $addUser->execute([$name, $email, $hash, 'student']);
}
$addUser->execute(['Other Organizer', 'other.organizer@jeffquant.test', $hash, 'organizer']);
$venueId = (int) db()->query('SELECT id FROM venues ORDER BY id LIMIT 1')->fetchColumn();
$organizerId = (int) db()
    ->query("SELECT id FROM users WHERE email = 'organizer@jeffquant.test'")
    ->fetchColumn();

/** Adds an open event straight into the database, $hours from now, and returns its id. */
function addEvent(string $title, ?int $capacity, int $hours = 72): int {
    global $venueId, $organizerId;
    $start = time() + $hours * 3600;
    db()
        ->prepare(
            "INSERT INTO events (title, description, category, event_date, start_time, end_time,
            venue_id, organizer_id, status, capacity) VALUES (?, 'About it', 'Social', ?, ?, '23:59', ?, ?, 'OPEN', ?)",
        )
        ->execute([
            $title,
            date('Y-m-d', $start),
            date('H:i', $start),
            $venueId,
            $organizerId,
            $capacity,
        ]);
    return (int) db()->lastInsertId();
}

function messages(string $who, int $eventId): array {
    [, $r] = call($who, 'GET', '/notifications');
    $mine = array_filter($r['notifications'] ?? [], fn($n) => (int) $n['eventId'] === $eventId);
    return array_values(array_column($mine, 'message'));
}

foreach ($students as $who => [, $email]) {
    login($who, $email);
}
login('organizer', 'organizer@jeffquant.test');
login('rival', 'other.organizer@jeffquant.test');
login('admin', 'admin@jeffquant.test');
$event = addEvent('T7TEST Robot Workshop', 2);

echo "FR-13: places fill up, then students join the waitlist\n";
[$code, $r] = call('a', 'POST', "/events/$event/save");
check('1st student gets a place', $code === 200 && $r['savedStatus'] === 'CONFIRMED');
call('b', 'POST', "/events/$event/save");
[, $e] = call('c', 'GET', "/events/$event");
check('with 2 of 2 places taken the event is full', $e['capacity'] === 2 && $e['confirmed'] === 2);
[$code, $r] = call('c', 'POST', "/events/$event/save");
check(
    '3rd student joins the waitlist as number 1',
    $code === 200 && $r['savedStatus'] === 'WAITLIST' && $r['waitlistPosition'] === 1,
);
check('and is told so', str_contains($r['message'], 'number 1 on the waitlist'));
[, $r] = call('d', 'POST', "/events/$event/save");
check('4th student is number 2', $r['waitlistPosition'] === 2);
[, $e] = call('d', 'GET', "/events/$event");
check(
    'the event shows their waitlist place',
    $e['savedStatus'] === 'WAITLIST' && $e['waitlistPosition'] === 2,
);
check('joining twice -> 409', call('c', 'POST', "/events/$event/save")[0] === 409);
[, $calendar] = call('c', 'GET', '/my-calendar');
$mine = array_column($calendar, 'savedStatus', 'id');
check('My calendar marks it as waitlist', ($mine[$event] ?? '') === 'WAITLIST');

echo "FR-14, FR-18: Manage waitlist shows the count and the names in order, no emails\n";
[$code, $w] = call('organizer', 'GET', "/events/$event/waitlist");
check('organizer opens it (200)', $code === 200);
check(
    '2 of 2 confirmed, as numbers only',
    $w['confirmed'] === 2 && $w['capacity'] === 2 && !isset($w['confirmedNames']),
);
check(
    'waiting students by name, in order',
    array_column($w['waiting'], 'name') === ['Third Student', 'Fourth Student'],
);
check('with their place in line', array_column($w['waiting'], 'position') === [1, 2]);
check('no email address anywhere', !str_contains(json_encode($w), '@'));
check(
    'another organizer cannot see it (403)',
    call('rival', 'GET', "/events/$event/waitlist")[0] === 403,
);
check('a student cannot see it (403)', call('a', 'GET', "/events/$event/waitlist")[0] === 403);
check('an admin can', call('admin', 'GET', "/events/$event/waitlist")[0] === 200);

echo "FR-15, PB-02: a freed place goes to the first student waiting, who is notified\n";
[$code, $r] = call('a', 'DELETE', "/events/$event/save");
check('a confirmed student removes it', $code === 200);
[, $e] = call('c', 'GET', "/events/$event");
check('the 1st waiting student now has the place', $e['savedStatus'] === 'CONFIRMED');
$told = messages('c', $event);
check(
    'and is notified',
    count($told) === 1 &&
        str_starts_with($told[0], 'Good news: a place opened at T7TEST Robot Workshop'),
);
[, $e] = call('d', 'GET', "/events/$event");
check(
    'the next one moves up to number 1',
    $e['savedStatus'] === 'WAITLIST' && $e['waitlistPosition'] === 1,
);
check('nobody else was notified', messages('d', $event) === [] && messages('b', $event) === []);
[$code, $r] = call('d', 'DELETE', "/events/$event/save");
check(
    'a waiting student can leave the waitlist',
    $code === 200 && $r['message'] === 'You left the waitlist',
);
check(
    'which frees no place',
    call('organizer', 'GET', "/events/$event/waitlist")[1]['confirmed'] === 2,
);

echo "Raising the limit moves waiting students up\n";
call('d', 'POST', "/events/$event/save");
call('a', 'POST', "/events/$event/save");
[, $e] = call('admin', 'GET', "/events/$event");
$edit = array_intersect_key(
    $e,
    array_flip(['title', 'description', 'category', 'date', 'startTime', 'endTime', 'venueId']),
);
[$code] = call('admin', 'PUT', "/events/$event", ['capacity' => '3'] + $edit);
check('admin raises the limit to 3', $code === 200);
check(
    'the first waiting student gets the new place',
    call('d', 'GET', "/events/$event")[1]['savedStatus'] === 'CONFIRMED',
);
check('the next one still waits', call('a', 'GET', "/events/$event")[1]['waitlistPosition'] === 1);

echo "Places must be a sensible number\n";
foreach (['0', '-5', 'ten', '2.5'] as $bad) {
    $code = call('admin', 'PUT', "/events/$event", ['capacity' => $bad] + $edit)[0];
    check("\"$bad\" places -> 422", $code === 422);
}
$open = addEvent('T7TEST Open Lecture', null);
foreach (['a', 'b', 'c', 'd'] as $who) {
    call($who, 'POST', "/events/$open/save");
}
check(
    'no limit: everyone gets a place',
    call('d', 'GET', "/events/$open")[1]['savedStatus'] === 'CONFIRMED',
);

echo "Reminders only go to students with a place\n";
$soon = addEvent('T7TEST Soon Talk', 1, 2);
call('a', 'POST', "/events/$soon/save");
call('b', 'POST', "/events/$soon/save"); // waitlist
call('a', 'GET', '/me'); // any request sends due reminders
check('the confirmed student is reminded', count(messages('a', $soon)) === 1);
check('the waiting student is not', messages('b', $soon) === []);

db()->exec("DELETE FROM notifications WHERE message LIKE '%T7TEST%'");
db()->exec("DELETE FROM events WHERE title LIKE 'T7TEST%'");
finish();
