<?php
declare(strict_types=1);

// US-02: search and view approved (OPEN) events.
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

    public function __construct(private EventRepository $events = new EventRepository()) {}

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

    // AC3: date, time, venue, description and status of one open event
    public function get(int $id): array {
        return $this->events->findOpen($id) ?? throw new HttpException(404, 'Event not found');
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
