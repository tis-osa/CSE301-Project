<?php
/**
 * T5 integration tests: PB-01 admin approval (FR-07, FR-08, FR-17).
 * Draft -> publish -> waiting -> approved or rejected with a reason -> edit and publish again.
 */
require __DIR__ . '/helpers.php';

db()->exec("DELETE FROM notifications WHERE message LIKE '%T5TEST%'"); // clean up an earlier run
db()->exec("DELETE FROM events WHERE title LIKE 'T5TEST%'");
db()
    ->prepare(
        "INSERT IGNORE INTO users (name, email, password_hash, role)
        VALUES ('Other Organizer', 'other.organizer@jeffquant.test', ?, 'organizer')",
    )
    ->execute([password_hash('Password123!', PASSWORD_DEFAULT)]);
$venueId = (int) db()->query('SELECT id FROM venues ORDER BY id DESC LIMIT 1')->fetchColumn();

/** A valid event; $changes replaces some of its fields. */
function event(array $changes = []): array {
    global $venueId;
    return $changes + [
        'title' => 'T5TEST Career Fair',
        'description' => 'Meet employers from the region.',
        'category' => 'Career',
        'date' => day(10),
        'startTime' => '09:00',
        'endTime' => '12:00',
        'venueId' => $venueId,
    ];
}

function status(int $id): string {
    $statement = db()->prepare('SELECT status FROM events WHERE id = ?');
    $statement->execute([$id]);
    return (string) $statement->fetchColumn();
}

function visibleToStudents(int $id): bool {
    [, $r] = call('student', 'GET', '/events?q=T5TEST');
    return in_array($id, array_map('intval', array_column($r['events'] ?? [], 'id')), true);
}

function organizerMessages(string $who): array {
    [, $r] = call($who, 'GET', '/notifications');
    $mine = array_filter(
        $r['notifications'] ?? [],
        fn($n) => str_contains($n['message'], 'T5TEST'),
    );
    return array_values(array_column($mine, 'message'));
}

login('student', 'student@jeffquant.test');
login('organizer', 'organizer@jeffquant.test');
login('other', 'other.organizer@jeffquant.test');
login('admin', 'admin@jeffquant.test');

echo "Drafts stay private\n";
[$code, $e] = call('organizer', 'POST', '/events', event());
$id = (int) $e['id'];
check('a new event is a DRAFT', $code === 200 && $e['status'] === 'DRAFT');
check('students cannot find it', !visibleToStudents($id));
check('or open it (404)', call('student', 'GET', "/events/$id")[0] === 404);
check(
    'the admin does not see drafts in Approvals',
    !in_array($id, array_map('intval', array_column(call('admin', 'GET', '/approvals')[1], 'id'))),
);

echo "FR-07: publishing sends it to the admin\n";
check(
    'another organizer cannot publish it (403)',
    call('other', 'POST', "/events/$id/submit")[0] === 403,
);
[$code, $r] = call('organizer', 'POST', "/events/$id/submit");
check(
    'organizer publishes it -> waiting for approval',
    $code === 200 && $r['status'] === 'PENDING_APPROVAL',
);
check('FR-17: still hidden from students', !visibleToStudents($id));
check('publishing twice -> 409', call('organizer', 'POST', "/events/$id/submit")[0] === 409);
[$code, $r] = call('organizer', 'PUT', "/events/$id", event(['startTime' => '10:00']));
check(
    'it cannot be edited while waiting (409)',
    $code === 409 && str_contains($r['error'], 'Withdraw'),
);
[$code, $r] = call('organizer', 'POST', "/events/$id/withdraw");
check('organizer withdraws it back to DRAFT', $code === 200 && $r['status'] === 'DRAFT');
check(
    'then edits it',
    call('organizer', 'PUT', "/events/$id", event(['startTime' => '10:00']))[0] === 200,
);
check('withdrawing a draft -> 409', call('organizer', 'POST', "/events/$id/withdraw")[0] === 409);
call('organizer', 'POST', "/events/$id/submit");

echo "Only the admin reviews\n";
check('students cannot open Approvals (403)', call('student', 'GET', '/approvals')[0] === 403);
check('organizers cannot open Approvals (403)', call('organizer', 'GET', '/approvals')[0] === 403);
check(
    'organizers cannot approve (403)',
    call('organizer', 'POST', "/events/$id/approve")[0] === 403,
);
[$code, $pending] = call('admin', 'GET', '/approvals');
check(
    'the admin sees it in Approvals',
    $code === 200 && in_array($id, array_map('intval', array_column($pending, 'id'))),
);

echo "FR-08: rejecting needs a reason, which the organizer sees\n";
[$code, $r] = call('admin', 'POST', "/events/$id/reject", ['comment' => '  ']);
check('reject without a reason -> 422', $code === 422 && status($id) === 'PENDING_APPROVAL');
[$code, $r] = call('admin', 'POST', "/events/$id/reject", [
    'comment' => 'Main Hall is closed that week',
]);
check('reject with a reason -> REJECTED', $code === 200 && $r['status'] === 'REJECTED');
check(
    'the reason is saved on the event',
    $r['rejectionComment'] === 'Main Hall is closed that week',
);
$messages = organizerMessages('organizer');
check(
    'the organizer is notified with the reason',
    count($messages) === 1 && str_contains($messages[0], 'Main Hall is closed that week'),
);
check('the rejected event stays hidden', !visibleToStudents($id));

echo "The organizer fixes it and publishes again\n";
check(
    'a rejected event can be edited',
    call(
        'organizer',
        'PUT',
        "/events/$id",
        event(['startTime' => '13:00', 'endTime' => '15:00']),
    )[0] === 200,
);
[$code, $r] = call('organizer', 'POST', "/events/$id/submit");
check(
    'and published again -> waiting, reason cleared',
    $code === 200 && $r['status'] === 'PENDING_APPROVAL' && $r['rejectionComment'] === null,
);

echo "Approving publishes it for students\n";
[$code, $r] = call('admin', 'POST', "/events/$id/approve");
check('approve -> OPEN', $code === 200 && $r['status'] === 'OPEN');
check('students can now find it', visibleToStudents($id));
check('and open it', call('student', 'GET', "/events/$id")[0] === 200);
check(
    'the organizer is told it was approved',
    str_contains(organizerMessages('organizer')[0] ?? '', 'was approved'),
);
check('approving again -> 409', call('admin', 'POST', "/events/$id/approve")[0] === 409);
check(
    'approved: the organizer cannot edit it (409)',
    call('organizer', 'PUT', "/events/$id", event())[0] === 409,
);
check('or cancel it (409)', call('organizer', 'POST', "/events/$id/cancel")[0] === 409);
check(
    'the admin can edit it',
    call(
        'admin',
        'PUT',
        "/events/$id",
        event(['startTime' => '13:30', 'endTime' => '15:00']),
    )[0] === 200,
);

echo "T4: the slot is checked again on publishing\n";
[, $late] = call(
    'other',
    'POST',
    '/events',
    event(['title' => 'T5TEST Late Booking', 'date' => day(11)]),
);
[, $first] = call(
    'organizer',
    'POST',
    '/events',
    event(['title' => 'T5TEST First Booking', 'date' => day(11)]),
);
call('organizer', 'POST', "/events/{$first['id']}/submit");
[$code, $r] = call('other', 'POST', "/events/{$late['id']}/submit");
check(
    'a draft whose slot was taken meanwhile cannot be published (409)',
    $code === 409 && str_contains($r['error'], 'T5TEST First Booking'),
);

echo "Unknown events\n";
check('unknown event -> 404', call('admin', 'POST', '/events/999999/approve')[0] === 404);

db()->exec("DELETE FROM notifications WHERE message LIKE '%T5TEST%'");
db()->exec("DELETE FROM events WHERE title LIKE 'T5TEST%'");
finish();
