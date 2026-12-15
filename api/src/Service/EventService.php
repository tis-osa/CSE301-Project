<?php
declare(strict_types=1);

// US-02: search and view approved (OPEN) events. US-06 (T3): create, edit and cancel events.
// T6: edits and cancellations notify the students who saved the event (US-05)
// T7: an optional limit of places; raising it moves waiting students up (PB-02)
// T4: an event cannot overlap another one in the same venue (US-07)
// T5: new events start as drafts; once approved only an admin may change them (PB-01)
final class EventService {
    public const CATEGORIES = [
        'Academic',
        'Festival',
        'Sports',
        'Social',
        'Career',
        'Workshop',
        'Other',
    ];
    private const SUGGESTION_COUNT = 3;
    // US-06 AC2: the fields a new or edited event needs, with the names shown to the user
    private const REQUIRED = [
        'title' => 'title',
        'date' => 'date',
        'startTime' => 'start time',
        'endTime' => 'end time',
        'venueId' => 'venue',
        'description' => 'description',
    ];
    // T5: new events are drafts; ApprovalService sends them to the admin
    private const NEW_EVENT_STATUS = 'DRAFT';
    // T5: which statuses each role may edit or cancel, and why the organizer cannot otherwise
    private const CHANGEABLE = ['organizer' => ['DRAFT', 'REJECTED'], 'admin' => ['OPEN']];
    private const LOCKED = [
        'PENDING_APPROVAL' => 'This event is waiting for approval. Withdraw it to make changes',
        'OPEN' => 'Approved events can only be changed by an admin',
    ];

    public function __construct(
        private EventRepository $events = new EventRepository(),
        private SavedEventRepository $saved = new SavedEventRepository(),
        private NotificationService $notifier = new NotificationService(),
        private WaitlistService $waitlist = new WaitlistService(),
    ) {}

    /**
     * Returns ['events' => matches, 'upcoming' => suggestions]. Suggestions are only filled when
     * nothing matches, so the page can show "No events found" plus the next events (AC2).
     */
    public function search(array $query): array {
        $today = date('Y-m-d');
        $from = $this->dateOrNull($query, 'from');
        $from = $from === null || $from < $today ? $today : $from; // only upcoming events
        $to = $this->dateOrNull($query, 'to');
        if ($to !== null && $to < $from) {
            throw new HttpException(422, 'The "to" date must be after the "from" date');
        }
        $events = $this->events->searchOpen(
            $from,
            $to,
            $this->category($query),
            $this->keyword($query),
        );
        $upcoming = $events ? [] : $this->events->upcomingOpen($today, self::SUGGESTION_COUNT);
        return ['events' => $events, 'upcoming' => $upcoming];
    }

    // Visitors see the next 3 open events with no venue, description or id. The rest needs a login
    public function preview(): array {
        $keep = array_flip(['title', 'date', 'startTime', 'endTime', 'category']);
        $events = $this->events->upcomingOpen(date('Y-m-d'), self::SUGGESTION_COUNT);
        return array_map(fn($event) => array_intersect_key($event, $keep), $events);
    }

    // AC3: date, time, venue, description and status of one open event.
    // T6: "saved" tells the page to show Saved instead of the Save button (US-04 AC2)
    public function get(int $id, array $user): array {
        $event = $this->events->findOpen($id) ?? throw new HttpException(404, 'Event not found');
        $status = $this->saved->statusOf($user['id'], $id); // T7: CONFIRMED, WAITLIST or null
        return $event + [
            'saved' => $status !== null,
            'savedStatus' => $status,
            'waitlistPosition' => $this->waitlist->position($user['id'], $id),
        ];
    }

    public function venues(): array {
        return $this->events->venues();
    }

    // "My events": every event of the logged-in organizer, including cancelled ones
    public function mine(array $user): array {
        return $this->events->listByOrganizer($user['id']);
    }

    // US-06 AC1: a valid event is saved and shows up in search
    public function create(array $body, array $user): array {
        $e = $this->validate($body);
        $this->checkClash($e); // T4: US-07
        $id = $this->events->create($e, $user['id'], self::NEW_EVENT_STATUS);
        return $this->events->findById($id);
    }

    // US-06 AC3: the change is saved, so every student sees it at once
    public function update(int $id, array $body, array $user): array {
        $old = $this->findChangeable($id, $user);
        $e = $this->validate($body);
        $this->checkClash($e, $id); // T4: the event never clashes with itself
        $this->events->update($id, $e);
        $new = $this->events->findById($id);
        $this->notifier->eventChanged($old, $new); // T6: US-05 AC2
        $this->waitlist->fillPlaces($id); // T7: more places, so waiting students move up
        return $this->events->findById($id);
    }

    // US-06 AC3: a cancelled event disappears from search (only OPEN events are listed)
    public function cancel(int $id, array $user): array {
        $this->findChangeable($id, $user);
        $this->events->setStatus($id, 'CANCELLED');
        $event = $this->events->findById($id);
        $this->notifier->eventCancelled($event); // T6: US-05 AC3
        return $event;
    }

    // T4, US-07 AC1: denies a slot that overlaps an open or pending event in the same venue and
    // names that event. AC2: no clash, nothing happens. Public so T5 can check again on publish
    public function checkClash(array $e, int $ignoreId = 0): void {
        $clash = $this->events->findClash($e, $ignoreId);
        if ($clash) {
            $message =
                "This clashes with \"{$clash['title']}\" in {$clash['venueName']} on " .
                "{$clash['date']}, {$clash['startTime']}-{$clash['endTime']}. " .
                'Please choose another time or venue.';
            throw new HttpException(409, $message, ['clash' => $clash]);
        }
    }

    // Only the event's organizer or an admin may change it, and only while it is upcoming
    // The organizer changes their own drafts and rejected events; an admin changes approved ones.
    // Either way only while the event is upcoming
    private function findChangeable(int $id, array $user): array {
        $event = $this->events->findById($id) ?? throw new HttpException(404, 'Event not found');
        if ($user['role'] !== 'admin' && (int) $event['organizerId'] !== $user['id']) {
            throw new HttpException(403, 'You can only change your own events');
        }
        if ($event['date'] < date('Y-m-d')) {
            throw new HttpException(409, 'Past events cannot be edited'); // FR-16
        }
        if (!in_array($event['status'], self::CHANGEABLE[$user['role']], true)) {
            $reason =
                $user['role'] === 'admin'
                    ? 'Admins can only change approved events'
                    : self::LOCKED[$event['status']] ?? 'This event can no longer be changed';
            throw new HttpException(409, $reason);
        }
        return $event;
    }

    // US-06 AC2: checks a new or edited event and returns the clean values
    private function validate(array $body): array {
        $e = $this->requiredFields($body);
        $this->checkDateAndTimes($e);
        $e['venueId'] = (int) $e['venueId'];
        if (!$this->events->venueExists($e['venueId'])) {
            throw new HttpException(422, 'Unknown venue');
        }
        $e['category'] = $this->category($body) ?? 'Other';
        $e['capacity'] = $this->capacity($body);
        $e['title'] = mb_substr($e['title'], 0, 150);
        $e['description'] = mb_substr($e['description'], 0, 2000);
        return $e;
    }

    // T7: how many students can STA. Empty means no limit
    private function capacity(array $body): ?int {
        $places = trim((string) ($body['capacity'] ?? ''));
        if ($places === '') {
            return null;
        }
        if (!ctype_digit($places) || (int) $places < 1 || (int) $places > 100000) {
            throw new HttpException(
                422,
                'Places must be a whole number from 1, or empty for no limit',
            );
        }
        return (int) $places;
    }

    // Names every missing field at once, e.g. "Please fill in: title, venue"
    private function requiredFields(array $body): array {
        $e = [];
        foreach (array_keys(self::REQUIRED) as $key) {
            $e[$key] = trim((string) ($body[$key] ?? ''));
        }
        $missing = array_keys(array_filter($e, fn($value) => $value === ''));
        if ($missing) {
            $names = array_map(fn($key) => self::REQUIRED[$key], $missing);
            $message = 'Please fill in: ' . implode(', ', $names);
            throw new HttpException(422, $message, ['missing' => $missing]);
        }
        return $e;
    }

    private function checkDateAndTimes(array $e): void {
        $date = DateTime::createFromFormat('!Y-m-d', $e['date']);
        if (!$date || $date->format('Y-m-d') !== $e['date']) {
            throw new HttpException(422, 'Invalid date (use YYYY-MM-DD)');
        }
        if ($e['date'] < date('Y-m-d')) {
            throw new HttpException(422, 'The date cannot be in the past');
        }
        foreach (['startTime', 'endTime'] as $key) {
            if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $e[$key])) {
                throw new HttpException(422, 'Invalid ' . self::REQUIRED[$key] . ' (use HH:MM)');
            }
        }
        if ($e['endTime'] <= $e['startTime']) {
            throw new HttpException(422, 'The end time must be after the start time');
        }
    }

    private function dateOrNull(array $query, string $key): ?string {
        $value = trim((string) ($query[$key] ?? ''));
        if ($value === '') {
            return null;
        }
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        if ($date === false || $date->format('Y-m-d') !== $value) {
            throw new HttpException(422, "Invalid $key date (use YYYY-MM-DD)");
        }
        return $value;
    }

    private function category(array $query): ?string {
        $value = trim((string) ($query['category'] ?? ''));
        if ($value === '') {
            return null;
        }
        if (!in_array($value, self::CATEGORIES, true)) {
            throw new HttpException(422, 'Unknown category');
        }
        return $value;
    }

    private function keyword(array $query): ?string {
        $value = trim((string) ($query['q'] ?? ''));
        return $value === '' ? null : mb_substr($value, 0, 100);
    }
}
