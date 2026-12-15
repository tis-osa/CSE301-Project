<?php
declare(strict_types=1);

// US-04 (T6): students save events to their own calendar and remove them again.
// T7: when the event is full, saving joins the waitlist instead (PB-02)
final class CalendarService {
    public function __construct(
        private EventRepository $events = new EventRepository(),
        private SavedEventRepository $saved = new SavedEventRepository(),
        private WaitlistService $waitlist = new WaitlistService(),
    ) {}

    // AC1: an open, upcoming event goes into the calendar. AC2: it cannot be saved twice
    public function save(int $eventId, array $user): array {
        $event =
            $this->events->findOpen($eventId) ?? throw new HttpException(404, 'Event not found');
        if ($event['date'] < date('Y-m-d')) {
            throw new HttpException(409, 'This event has already taken place');
        }
        $status = WaitlistService::isFull($event) ? 'WAITLIST' : 'CONFIRMED'; // T7, FR-13
        if (!$this->saved->save($user['id'], $eventId, $status)) {
            throw new HttpException(409, 'You have already saved this event');
        }
        $result = [
            'saved' => true,
            'savedStatus' => $status,
            'message' => 'Saved to your calendar',
        ];
        if ($status === 'WAITLIST') {
            $position = $this->waitlist->position($user['id'], $eventId);
            $result['waitlistPosition'] = $position;
            $result['message'] = "The event is full. You're number $position on the waitlist";
        }
        return $result;
    }

    // AC3: it leaves the calendar and its reminder is cancelled with it.
    // T7: a freed place goes to the first student on the waitlist (FR-15)
    public function remove(int $eventId, array $user): array {
        $status = $this->saved->statusOf($user['id'], $eventId);
        if ($status === null || !$this->saved->remove($user['id'], $eventId)) {
            throw new HttpException(404, 'This event is not in your calendar');
        }
        if ($status === 'CONFIRMED') {
            $this->waitlist->fillPlaces($eventId);
        }
        $message = $status === 'WAITLIST' ? 'You left the waitlist' : 'Removed from your calendar';
        return ['saved' => false, 'savedStatus' => null, 'message' => $message];
    }

    // Every saved event, cancelled ones included so they show as Cancelled (US-05 AC3)
    public function events(array $user): array {
        return $this->events->listSavedBy($user['id']);
    }
}
