<?php
declare(strict_types=1);

// US-08 (T8): how many students saved the organizer's events, per event and per day
final class ReportService {
    public function __construct(private ReportRepository $reports = new ReportRepository()) {}

    // AC1: saves per event and per date. AC2: an event nobody saved shows 0, not an error
    public function interest(array $user): array {
        $events = $this->reports->savesPerEvent($user['id']);
        return [
            'total' => array_sum(array_column($events, 'saves')),
            'events' => $events,
            'days' => $this->reports->savesPerDay($user['id']),
        ];
    }
}
