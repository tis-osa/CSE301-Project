<?php
declare(strict_types=1);

// PB-02 (T7): places, the waitlist, and moving waiting students up when a place opens
final class WaitlistService {
    public function __construct(
        private EventRepository $events = new EventRepository(),
        private SavedEventRepository $saved = new SavedEventRepository(),
        private NotificationService $notifier = new NotificationService(),
    ) {}

    // FR-13: true once every place is taken. No limit (capacity NULL) is never full
    public static function isFull(array $event): bool {
        return $event['capacity'] !== null && (int) $event['confirmed'] >= (int) $event['capacity'];
    }

    // 1 for the first student waiting, 2 for the next... or null if they are not waiting
    public function position(int $userId, int $eventId): ?int {
        $ids = array_column($this->saved->waitlist($eventId), 'id');
        $index = array_search($userId, array_map('intval', $ids), true);
        return $index === false ? null : $index + 1;
    }

    // FR-15, PB-02: while there are free places, the first student waiting gets one and is told.
    // Runs when a confirmed student removes the event and when an admin raises the limit
    public function fillPlaces(int $eventId): void {
        $event = $this->events->findById($eventId);
        foreach ($this->saved->waitlist($eventId) as $student) {
            if (self::isFull($event)) {
                return;
            }
            $this->saved->confirm((int) $student['id'], $eventId);
            $this->notifier->placeOpened($event, $student);
            $event['confirmed']++;
        }
    }

    // FR-14: Manage waitlist. Only the number confirmed, and waiting students by name and place
    // in line, never their email addresses (FR-18)
    public function view(int $eventId, array $user): array {
        $event =
            $this->events->findById($eventId) ?? throw new HttpException(404, 'Event not found');
        if ($user['role'] !== 'admin' && (int) $event['organizerId'] !== $user['id']) {
            throw new HttpException(403, 'You can only see the waitlist of your own events');
        }
        $names = array_column($this->saved->waitlist($eventId), 'name');
        $waiting = array_map(
            fn($name, $i) => ['position' => $i + 1, 'name' => $name],
            $names,
            array_keys($names),
        );
        return [
            'capacity' => $event['capacity'],
            'confirmed' => $event['confirmed'],
            'waiting' => $waiting,
        ];
    }
}
