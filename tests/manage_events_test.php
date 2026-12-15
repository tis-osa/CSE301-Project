<?php
/**
 * T3 integration tests: US-06 create, edit and cancel events. Updated in T5: new events are
 * drafts, and once approved only an admin can edit or cancel them.
 * Uses its own events (titles start with "T3TEST") and a second organizer account.
 */
require __DIR__ . '/helpers.php';

db()->exec("DELETE FROM events WHERE title LIKE 'T3TEST%'"); // clean up an earlier run
db()
    ->prepare(
        "INSERT IGNORE INTO users (name, email, password_hash, role)
        VALUES ('Other Organizer', 'other.organizer@jeffquant.test', ?, 'organizer')",
    )
    ->execute([password_hash('Password123!', PASSWORD_DEFAULT)]);
$venueId = (int) db()->query('SELECT id FROM venues ORDER BY id LIMIT 1')->fetchColumn();

// A valid event: $changes replaces some of its fields
function event(array $changes = []): array {
    global $venueId;
    return $changes + [
        'title' => 'T3TEST Quiz Night',
        'description' => 'Teams of four, prizes for the top three.',
        'category' => 'Social',
        'date' => day(6),
        'startTime' => '18:00',
        'endTime' => '20:00',
        'venueId' => $venueId,
    ];
}

function countTestEvents(): int {
    return (int) db()
        ->query("SELECT COUNT(*) FROM events WHERE title LIKE 'T3TEST%'")
        ->fetchColumn();
}

// T5: the organizer publishes the event and the admin approves it, so students can see it
function publishAndApprove(int $id): void {
    call('organizer', 'POST', "/events/$id/submit");
    call('admin', 'POST', "/events/$id/approve");
}

function searchTitles(string $keyword): array {
    [, $r] = call('student', 'GET', '/events?q=' . urlencode($keyword));
    return array_column($r['events'] ?? [], 'title');
}

login('student', 'student@jeffquant.test');
login('organizer', 'organizer@jeffquant.test');
login('other', 'other.organizer@jeffquant.test');
login('admin', 'admin@jeffquant.test');

echo "Only organizers can create events\n";
check('not logged in -> 401', call('guest', 'POST', '/events', event())[0] === 401);
check('student -> 403', call('student', 'POST', '/events', event())[0] === 403);
check(
    'admin -> 403 (admins edit and cancel only)',
    call('admin', 'POST', '/events', event())[0] === 403,
);
check('student cannot open My events (403)', call('student', 'GET', '/my-events')[0] === 403);
[$code, $venues] = call('organizer', 'GET', '/venues');
check(
    'organizer gets the venue list',
    $code === 200 && isset($venues[0]['id'], $venues[0]['name']),
);

echo "US-06 AC1: a complete event is saved, and appears in search once approved (T5)\n";
[$code, $created] = call('organizer', 'POST', '/events', event());
$id = (int) ($created['id'] ?? 0);
check('event is created (200) as a DRAFT', $code === 200 && $created['status'] === 'DRAFT');
check('a draft is not in the student search', searchTitles('T3TEST Quiz') === []);
publishAndApprove($id);
check(
    'once published and approved it appears in search',
    searchTitles('T3TEST Quiz') === ['T3TEST Quiz Night'],
);
[, $mine] = call('organizer', 'GET', '/my-events');
check(
    'it is listed under My events',
    in_array($id, array_map('intval', array_column($mine, 'id'))),
);

echo "US-06 AC2: a missing field is refused and named\n";
$before = countTestEvents();
[$code, $r] = call('organizer', 'POST', '/events', event(['title' => '', 'venueId' => '']));
check('missing title and venue -> 422', $code === 422);
check(
    'the message names both fields',
    str_contains($r['error'], 'title') && str_contains($r['error'], 'venue'),
);
check('the missing fields are listed', ($r['missing'] ?? []) === ['title', 'venueId']);
[$code, $r] = call('organizer', 'POST', '/events', []);
check('empty form -> all 6 required fields named', $code === 422 && count($r['missing']) === 6);
check('nothing was saved', countTestEvents() === $before);

echo "Bad values are refused\n";
$bad = [
    'date in the past' => ['date' => day(-1)],
    'invalid date' => ['date' => '2026-02-30'],
    'invalid time' => ['startTime' => '25:00'],
    'end time before start time' => ['startTime' => '20:00', 'endTime' => '18:00'],
    'unknown venue' => ['venueId' => 999999],
    'unknown category' => ['category' => 'Nonsense'],
];
foreach ($bad as $name => $changes) {
    check("$name -> 422", call('organizer', 'POST', '/events', event($changes))[0] === 422);
}

echo "US-06 AC3: the organizer edits drafts; after approval only an admin edits (T5)\n";
[, $draft] = call(
    'organizer',
    'POST',
    '/events',
    event(['title' => 'T3TEST Draft Talk', 'startTime' => '10:00', 'endTime' => '11:00']),
);
$draftId = (int) $draft['id'];
$draftEdit = event(['title' => 'T3TEST Draft Talk', 'startTime' => '10:30', 'endTime' => '11:30']);
[$code, $r] = call('organizer', 'PUT', "/events/$draftId", $draftEdit);
check('organizer edits own draft (200)', $code === 200 && $r['startTime'] === '10:30');
check(
    'another organizer cannot edit it (403)',
    call('other', 'PUT', "/events/$draftId", $draftEdit)[0] === 403,
);
check(
    'student cannot edit it (403)',
    call('student', 'PUT', "/events/$draftId", $draftEdit)[0] === 403,
);
check(
    'edit with a missing field -> 422',
    call('organizer', 'PUT', "/events/$draftId", event(['date' => '']))[0] === 422,
);
check(
    'editing an unknown event -> 404',
    call('organizer', 'PUT', '/events/999999', event())[0] === 404,
);
$edit = event([
    'title' => 'T3TEST Quiz Night (moved)',
    'startTime' => '19:00',
    'endTime' => '21:00',
]);
[$code, $r] = call('organizer', 'PUT', "/events/$id", $edit);
check(
    'organizer cannot edit an approved event (409)',
    $code === 409 && $r['error'] === 'Approved events can only be changed by an admin',
);
[$code, $r] = call('admin', 'PUT', "/events/$id", $edit);
check('admin edits the approved event (200)', $code === 200 && $r['startTime'] === '19:00');
[, $seen] = call('student', 'GET', "/events/$id");
check(
    'student sees the new title and time straight away',
    ($seen['title'] ?? '') === $edit['title'] && ($seen['startTime'] ?? '') === '19:00',
);

echo "US-06 AC3: cancelling\n";
check(
    'another organizer cannot cancel a draft (403)',
    call('other', 'POST', "/events/$draftId/cancel")[0] === 403,
);
check(
    'an admin cannot cancel a draft (409)',
    call('admin', 'POST', "/events/$draftId/cancel")[0] === 409,
);
[$code, $r] = call('organizer', 'POST', "/events/$draftId/cancel");
check('organizer cancels own draft', $code === 200 && $r['status'] === 'CANCELLED');
[, $mine] = call('organizer', 'GET', '/my-events');
$statuses = array_column($mine, 'status', 'id');
check('My events still shows it as CANCELLED', ($statuses[$draftId] ?? '') === 'CANCELLED');
check(
    'a cancelled event cannot be edited (409)',
    call('organizer', 'PUT', "/events/$draftId", event())[0] === 409,
);
check('or cancelled twice (409)', call('organizer', 'POST', "/events/$draftId/cancel")[0] === 409);
check(
    'organizer cannot cancel an approved event (409)',
    call('organizer', 'POST', "/events/$id/cancel")[0] === 409,
);
[$code, $r] = call('admin', 'POST', "/events/$id/cancel");
check('admin cancels the approved event', $code === 200 && $r['status'] === 'CANCELLED');
check('it is gone from the student search', searchTitles('T3TEST Quiz') === []);
check('students can no longer open it (404)', call('student', 'GET', "/events/$id")[0] === 404);

echo "FR-16: past events cannot be changed\n";
$organizerId = db()
    ->query("SELECT id FROM users WHERE email = 'organizer@jeffquant.test'")
    ->fetchColumn();
db()
    ->prepare(
        "INSERT INTO events (title, description, category, event_date, start_time, end_time,
        venue_id, organizer_id, status) VALUES ('T3TEST Past', 'x', 'Other', ?, '10:00', '11:00', ?, ?, 'OPEN')",
    )
    ->execute([day(-2), $venueId, $organizerId]);
$pastId = (int) db()->lastInsertId();
[$code, $r] = call('organizer', 'PUT', "/events/$pastId", event());
check(
    'editing a past event -> 409 "Past events cannot be edited"',
    $code === 409 && $r['error'] === 'Past events cannot be edited',
);
check(
    'an admin cannot cancel a past event either (409)',
    call('admin', 'POST', "/events/$pastId/cancel")[0] === 409,
);

db()->exec("DELETE FROM notifications WHERE message LIKE '%T3TEST%'"); // T5 approval notices
db()->exec("DELETE FROM events WHERE title LIKE 'T3TEST%'");
finish();
