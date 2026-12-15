<?php
/**
 * T8 integration tests: US-08 interest report.
 * Adds its own events (titles start with "T8TEST"), and students save them through the API.
 */
require __DIR__ . '/helpers.php';

db()->exec("DELETE FROM events WHERE title LIKE 'T8TEST%'"); // clean up an earlier run
$addUser = db()->prepare(
    'INSERT IGNORE INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)',
);
$hash = password_hash('Password123!', PASSWORD_DEFAULT);
$addUser->execute(['Other Student', 'other.student@jeffquant.test', $hash, 'student']);
$addUser->execute(['Other Organizer', 'other.organizer@jeffquant.test', $hash, 'organizer']);
$venueId = (int) db()->query('SELECT id FROM venues ORDER BY id LIMIT 1')->fetchColumn();
$organizerId = (int) db()
    ->query("SELECT id FROM users WHERE email = 'organizer@jeffquant.test'")
    ->fetchColumn();

// Adds an event of the organizer straight into the database and returns its id
function addEvent(string $title, int $days, string $status = 'OPEN'): int {
    global $venueId, $organizerId;
    db()
        ->prepare(
            "INSERT INTO events (title, description, category, event_date, start_time, end_time,
            venue_id, organizer_id, status) VALUES (?, 'About it', 'Social', ?, '10:00', '11:00', ?, ?, ?)",
        )
        ->execute([$title, day($days), $venueId, $organizerId, $status]);
    return (int) db()->lastInsertId();
}

// The report row of one event, or null if it is not in the report
function row(array $report, int $id): ?array {
    $rows = array_filter($report['events'], fn($e) => (int) $e['id'] === $id);
    return array_values($rows)[0] ?? null;
}

login('student', 'student@jeffquant.test');
login('other', 'other.student@jeffquant.test');
login('organizer', 'organizer@jeffquant.test');
login('rival', 'other.organizer@jeffquant.test');
login('admin', 'admin@jeffquant.test');
$popular = addEvent('T8TEST Popular Talk', 4);
$single = addEvent('T8TEST Single Save', 6);
$nobody = addEvent('T8TEST Nobody Came', 8);
call('student', 'POST', "/events/$popular/save");
call('other', 'POST', "/events/$popular/save");
call('student', 'POST', "/events/$single/save");
db()
    ->prepare('UPDATE saved_events SET saved_at = ? WHERE event_id = ?')
    ->execute([day(-1) . ' 12:00:00', $single]); // saved yesterday

echo "Only organizers see the report\n";
check('not logged in -> 401', call('guest', 'GET', '/reports/interest')[0] === 401);
check('student -> 403', call('student', 'GET', '/reports/interest')[0] === 403);
check('admin -> 403', call('admin', 'GET', '/reports/interest')[0] === 403);

echo "US-08 AC1: the number of saves per event and per date\n";
[$code, $report] = call('organizer', 'GET', '/reports/interest');
check('report opens (200)', $code === 200);
check('2 students saved the popular talk', (row($report, $popular)['saves'] ?? null) === 2);
check('1 student saved the other one', (row($report, $single)['saves'] ?? null) === 1);
$days = array_column($report['days'], 'saves', 'day');
check('per date: 1 save yesterday', ($days[day(-1)] ?? 0) >= 1);
check('per date: 2 saves today', ($days[day(0)] ?? 0) >= 2);
check(
    'the total adds up',
    $report['total'] === array_sum(array_column($report['events'], 'saves')),
);

echo "US-08 AC2: an event nobody saved shows 0\n";
check('nobody saved it -> 0, not missing', (row($report, $nobody)['saves'] ?? null) === 0);

echo "Each organizer sees only their own events\n";
[$code, $rival] = call('rival', 'GET', '/reports/interest');
check(
    'another organizer does not see these events',
    $code === 200 && row($rival, $popular) === null,
);
check(
    'their report works even with nothing to show',
    is_array($rival['events']) && is_array($rival['days']),
);

db()->exec("DELETE FROM events WHERE title LIKE 'T8TEST%'");
finish();
