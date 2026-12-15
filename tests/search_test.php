<?php
/**
 * T2 integration tests: US-02 browse and search events.
 * Adds its own events (titles start with "T2TEST") so it does not depend on the demo data
 */
require __DIR__ . '/helpers.php';

// Inserts test events straight into the test database and returns their ids by title
function addEvents(array $rows): array {
    $venue = (int) db()->query('SELECT id FROM venues LIMIT 1')->fetchColumn();
    $organizer = (int) db()
        ->query("SELECT id FROM users WHERE role = 'organizer' LIMIT 1")
        ->fetchColumn();
    $insert = db()->prepare(
        'INSERT INTO events (title, description, category, event_date, start_time, end_time, ' .
            'venue_id, organizer_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
    );
    $ids = [];
    foreach ($rows as [$title, $category, $offset, $status]) {
        $insert->execute([
            $title,
            "About $title",
            $category,
            day($offset),
            '10:00',
            '11:00',
            $venue,
            $organizer,
            $status,
        ]);
        $ids[$title] = (int) db()->lastInsertId();
    }
    return $ids;
}

db()->exec("DELETE FROM events WHERE title LIKE 'T2TEST%'"); // clean up an earlier run
$ids = addEvents([
    ['T2TEST Festival Late', 'Festival', 12, 'OPEN'],
    ['T2TEST Festival Early', 'Festival', 3, 'OPEN'],
    ['T2TEST Sports In Range', 'Sports', 4, 'OPEN'],
    ['T2TEST Festival Outside', 'Festival', 40, 'OPEN'],
    ['T2TEST Festival Pending', 'Festival', 5, 'PENDING_APPROVAL'],
    ['T2TEST Festival Past', 'Festival', -3, 'OPEN'],
    ['T2TEST 100% Discount', 'Social', 6, 'OPEN'],
]);

echo "Login is required\n";
[$code] = call('guest', 'GET', '/events');
check('not logged in -> 401', $code === 401);
[$code, $preview] = call('guest', 'GET', '/events/preview');
check('visitors get a preview of at most 3 events', $code === 200 && count($preview) <= 3);
$fields = ['title', 'date', 'startTime', 'endTime', 'category'];
$keys = array_keys($preview[0] ?? []);
sort($keys);
sort($fields);
check('the preview has no venue, description or id', $keys === $fields);
check(
    'the preview leaves out pending events',
    !in_array('T2TEST Festival Pending', array_column($preview, 'title')),
);
login('student', 'student@jeffquant.test');

echo "US-02 AC1: filter by date range and category, in date order\n";
$range = 'from=' . day(0) . '&to=' . day(30);
[$code, $r] = call('student', 'GET', "/events?$range&category=Festival&q=T2TEST");
$titles = array_column($r['events'] ?? [], 'title');
check(
    'only Festival events between the dates, earliest first',
    $titles === ['T2TEST Festival Early', 'T2TEST Festival Late'],
);
check('event outside the date range is left out', !in_array('T2TEST Festival Outside', $titles));
check(
    'pending (not approved) event is never listed',
    !in_array('T2TEST Festival Pending', $titles),
);
[$code, $r] = call('student', 'GET', '/events?q=T2TEST&from=' . day(-10));
check(
    'past events are not shown, even with an earlier "from"',
    !in_array('T2TEST Festival Past', array_column($r['events'], 'title')),
);
[$code, $r] = call('student', 'GET', '/events?q=' . urlencode('100%'));
check(
    'keyword search treats % as a normal character',
    array_column($r['events'], 'title') === ['T2TEST 100% Discount'],
);

echo "US-02 AC2: no match shows a message and the next upcoming events\n";
[$code, $r] = call('student', 'GET', '/events?q=zzzz-no-such-event');
check('no match -> empty events list', $code === 200 && $r['events'] === []);
$dates = array_column($r['upcoming'], 'date');
$sorted = $dates;
sort($sorted);
check('no match -> 1 to 3 upcoming events suggested', count($dates) >= 1 && count($dates) <= 3);
check('suggestions are upcoming and in date order', min($dates) >= day(0) && $sorted === $dates);
[$code, $r] = call('student', 'GET', '/events?category=Festival&q=T2TEST');
check('when something matches, no suggestions are sent', $r['upcoming'] === []);

echo "US-02 AC3: opening an event shows its details\n";
[$code, $e] = call('student', 'GET', '/events/' . $ids['T2TEST Sports In Range']);
$fields = ['date', 'startTime', 'endTime', 'venueName', 'description', 'status'];
check(
    'event shows date, time, venue, description and status',
    $code === 200 && !array_diff($fields, array_keys($e)),
);
check('event has no organizer email (privacy)', !str_contains(json_encode($e), '@'));
[$code] = call('student', 'GET', '/events/' . $ids['T2TEST Festival Pending']);
check('pending event cannot be opened by id (404)', $code === 404);
[$code] = call('student', 'GET', '/events/999999');
check('unknown event -> 404', $code === 404);

echo "Bad input\n";
[$code] = call('student', 'GET', '/events?from=2026-13-45');
check('invalid date -> 422', $code === 422);
[$code] = call('student', 'GET', '/events?category=Nonsense');
check('unknown category -> 422', $code === 422);
[$code] = call('student', 'GET', '/events?from=' . day(10) . '&to=' . day(2));
check('"to" before "from" -> 422', $code === 422);
[$code, $categories] = call('student', 'GET', '/categories');
check('categories list is available', $code === 200 && in_array('Festival', $categories, true));

db()->exec("DELETE FROM events WHERE title LIKE 'T2TEST%'");
finish();
