<?php
declare(strict_types=1);

// US-04 (T6): students save events to their own calendar and remove them again
final class CalendarService {
    public function __construct(
        private EventRepository $events = new EventRepository(),
        private SavedEventRepository $saved = new SavedEventRepository(),
    ) {}

    // AC1: an open, upcoming event goes into the calendar. AC2: it cannot be saved twice
    public function save(int $eventId, array $user): array {
        $event =
            $this->events->findOpen($eventId) ?? throw new HttpException(404, 'Event not found');
        if ($event['date'] < date('Y-m-d')) {
            throw new HttpException(409, 'This event has already taken place');
        }
        if (!$this->saved->save($user['id'], $eventId)) {
            throw new HttpException(409, 'You have already saved this event');
        }
        return ['saved' => true, 'message' => 'Saved to your calendar'];
    }

    // AC3: it leaves the calendar and its reminder is cancelled with it
    public function remove(int $eventId, array $user): array {
        if (!$this->saved->remove($user['id'], $eventId)) {
            throw new HttpException(404, 'This event is not in your calendar');
        }
        return ['saved' => false, 'message' => 'Removed from your calendar'];
    }

    // Every saved event, cancelled ones included so they show as Cancelled (US-05 AC3)
    public function events(array $user): array {
        return $this->events->listSavedBy($user['id']);
    }
}
