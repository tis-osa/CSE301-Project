<?php
declare(strict_types=1);

// Data access for events (T2). Only reads for now; T3 adds create, edit and cancel
final class EventRepository {
    private const SELECT = 'SELECT e.id, e.title, e.description, e.category, e.event_date AS date,
        TIME_FORMAT(e.start_time, "%H:%i") AS startTime,
        TIME_FORMAT(e.end_time, "%H:%i") AS endTime,
        v.name AS venueName, u.name AS organizerName, e.status
        FROM events e JOIN venues v ON v.id = e.venue_id JOIN users u ON u.id = e.organizer_id';

    // Open events from $from on that match the optional filters, in date order (US-02 AC1)
    public function searchOpen(
        string $from,
        ?string $to,
        ?string $category,
        ?string $keyword,
    ): array {
        $sql = self::SELECT . " WHERE e.status = 'OPEN' AND e.event_date >= ?";
        $args = [$from];
        if ($to !== null) {
            $sql .= ' AND e.event_date <= ?';
            $args[] = $to;
        }
        if ($category !== null) {
            $sql .= ' AND e.category = ?';
            $args[] = $category;
        }
        if ($keyword !== null) {
            $sql .= " AND (e.title LIKE ? ESCAPE '!' OR e.description LIKE ? ESCAPE '!')";
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword) . '%';
            array_push($args, $like, $like);
        }
        return $this->fetchAll($sql . ' ORDER BY e.event_date, e.start_time', $args);
    }

    // The next few open events, shown when a search finds nothing (US-02 AC2)
    public function upcomingOpen(string $from, int $limit): array {
        $sql =
            self::SELECT .
            " WHERE e.status = 'OPEN' AND e.event_date >= ?
            ORDER BY e.event_date, e.start_time LIMIT " .
            max(1, $limit);
        return $this->fetchAll($sql, [$from]);
    }

    // One event if it is open, otherwise null, so hidden events cannot be opened by id
    public function findOpen(int $id): ?array {
        $rows = $this->fetchAll(self::SELECT . " WHERE e.id = ? AND e.status = 'OPEN'", [$id]);
        return $rows[0] ?? null;
    }

    private function fetchAll(string $sql, array $args): array {
        $statement = Database::pdo()->prepare($sql);
        $statement->execute($args);
        return $statement->fetchAll();
    }
}
