<?php

// T4 integration tests: US-07 detect clashes
// The booked events are added straight into the database, so the tests do not depend on how an organizer's event gets approved (T5).

require __DIR__ . '/helpers.php';

db()->exec("DELETE FROM events WHERE title LIKE 'T4TEST%'"); // clean up an earlier run
$venues = db()->query('SELECT id FROM venues ORDER BY id LIMIT 2')->fetchAll(PDO::FETCH_COLUMN);
[$hall, $otherVenue] = array_map('intval', $venues);
$organizerId = (int) db()
    ->query("SELECT id FROM users WHERE email = 'organizer@jeffquant.test'")
    ->fetchColumn();
$date = day(8);

// Books a slot straight in the database: 14:00-16:00 in the hall unless changed
function book(
    string $title,
    string $status,
    int $venue,
    string $start = '14:00',
    string $end = '16:00',
): int {
    global $date, $organizerId;
    db()
        ->prepare(
            'INSERT INTO events (title, description, category, event_date, start_time, end_time,
            venue_id, organizer_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        )
        ->execute([$title, 'Booked', 'Other', $date, $start, $end, $venue, $organizerId, $status]);
    return (int) db()->lastInsertId();
}

/** A new event for the organizer to submit; $changes replaces some fields. */
function newEvent(array $changes = []): array {
    global $date, $hall;
    return $changes + [
        'title' => 'T4TEST New Event',
        'description' => 'Trying a slot.',
        'category' => 'Other',
        'date' => $date,
        'startTime' => '15:00',
        'endTime' => '17:00',
        'venueId' => $hall,
    ];
}

login('organizer', 'organizer@jeffquant.test');
book('T4TEST Booked Talk', 'OPEN', $hall);

echo "US-07 AC1: an overlapping event in the same venue is denied and named\n";
[$code, $r] = call('organizer', 'POST', '/events', newEvent());
check('15:00 in a venue booked 14:00-16:00 -> 409', $code === 409);
check(
    'the message names the conflicting event',
    str_contains($r['error'] ?? '', 'T4TEST Booked Talk'),
);
check('and its time', str_contains($r['error'] ?? '', '14:00-16:00'));
check(
    'the conflicting event is also sent as data',
    ($r['clash']['title'] ?? '') === 'T4TEST Booked Talk',
);
$overlaps = [
    'starts earlier, ends inside' => ['13:00', '14:30'],
    'inside the booked slot' => ['14:30', '15:30'],
    'covers the whole slot' => ['13:00', '17:00'],
    'exactly the same slot' => ['14:00', '16:00'],
];
foreach ($overlaps as $name => [$start, $end]) {
    $body = newEvent(['startTime' => $start, 'endTime' => $end]);
    check("$name -> 409", call('organizer', 'POST', '/events', $body)[0] === 409);
}
$count = db()->query("SELECT COUNT(*) FROM events WHERE title = 'T4TEST New Event'")->fetchColumn();
check('nothing was saved', (int) $count === 0);
book('T4TEST Pending Talk', 'PENDING_APPROVAL', $otherVenue, '10:00', '11:00');
$body = newEvent(['venueId' => $otherVenue, 'startTime' => '10:30', 'endTime' => '11:30']);
check(
    'an event waiting for approval also blocks the slot',
    call('organizer', 'POST', '/events', $body)[0] === 409,
);

echo "US-07 AC2: no clash, the event is created normally\n";
[$code] = call(
    'organizer',
    'POST',
    '/events',
    newEvent(['startTime' => '16:00', 'endTime' => '17:00']),
);
check('starting when the booked one ends (16:00) is fine', $code === 200);
[$code] = call(
    'organizer',
    'POST',
    '/events',
    newEvent(['title' => 'T4TEST Morning', 'startTime' => '12:00', 'endTime' => '14:00']),
);
check('ending when the booked one starts (14:00) is fine', $code === 200);
$body = newEvent(['title' => 'T4TEST Other Room', 'venueId' => $otherVenue]);
check('same time in another venue is fine', call('organizer', 'POST', '/events', $body)[0] === 200);
$body = newEvent(['title' => 'T4TEST Next Day', 'date' => day(9)]);
check(
    'same venue and time on another day is fine',
    call('organizer', 'POST', '/events', $body)[0] === 200,
);
book('T4TEST Cancelled Talk', 'CANCELLED', $hall, '18:00', '20:00');
$body = newEvent(['title' => 'T4TEST Evening', 'startTime' => '18:00', 'endTime' => '20:00']);
check(
    'a cancelled event does not block its slot',
    call('organizer', 'POST', '/events', $body)[0] === 200,
);

echo "Editing checks clashes too\n";
$morning = (int) db()->query("SELECT id FROM events WHERE title = 'T4TEST Morning'")->fetchColumn();
$edit = newEvent(['title' => 'T4TEST Morning', 'startTime' => '12:00', 'endTime' => '13:30']);
check(
    'saving an event in its own slot is not a clash',
    call('organizer', 'PUT', "/events/$morning", $edit)[0] === 200,
);
$edit = newEvent(['title' => 'T4TEST Morning', 'startTime' => '13:00', 'endTime' => '15:00']);
[$code, $r] = call('organizer', 'PUT', "/events/$morning", $edit);
check(
    'moving it into the booked slot -> 409',
    $code === 409 && str_contains($r['error'], 'T4TEST Booked Talk'),
);

db()->exec("DELETE FROM events WHERE title LIKE 'T4TEST%'");
finish();
