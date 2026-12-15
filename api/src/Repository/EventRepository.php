<?php
declare(strict_types=1);

// Data access for events and venues (T2 reads, T3 creates, edits and cancels, T4 clashes, T5 approvals, T6 saved events, T7 places)
final class EventRepository {
    // T7: capacity (NULL = no limit) and confirmed, how many students have a place
    private const COLUMNS = 'e.id, e.title, e.description, e.category, e.event_date AS date,
        TIME_FORMAT(e.start_time, "%H:%i") AS startTime,
        TIME_FORMAT(e.end_time, "%H:%i") AS endTime,
        e.venue_id AS venueId, v.name AS venueName,
        e.organizer_id AS organizerId, u.name AS organizerName, e.status, e.capacity,
        (SELECT COUNT(*) FROM saved_events c
            WHERE c.event_id = e.id AND c.status = "CONFIRMED") AS confirmed';
    private const FROM = ' FROM events e JOIN venues v ON v.id = e.venue_id
        JOIN users u ON u.id = e.organizer_id';
    private const SELECT = 'SELECT ' . self::COLUMNS . self::FROM;
        e.organizer_id AS organizerId, u.name AS organizerName, e.status,
        e.rejection_comment AS rejectionComment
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

    // T3: one event with any status, for editing and cancelling
    public function findById(int $id): ?array {
        return $this->fetchAll(self::SELECT . ' WHERE e.id = ?', [$id])[0] ?? null;
    }

    // T3: every event of one organizer, any status, soonest first ("My events")
    public function listByOrganizer(int $organizerId): array {
        $sql = self::SELECT . ' WHERE e.organizer_id = ? ORDER BY e.event_date, e.start_time';
        return $this->fetchAll($sql, [$organizerId]);
    }

    // T6: the events one student saved, any status, soonest first ("My calendar").
    // T7: savedStatus says whether they have a place or are on the waitlist
    public function listSavedBy(int $userId): array {
        $sql =
            'SELECT ' .
            self::COLUMNS .
            ', s.status AS savedStatus' .
            self::FROM .
            ' JOIN saved_events s ON s.event_id = e.id
            WHERE s.user_id = ? ORDER BY e.event_date, e.start_time';
        return $this->fetchAll($sql, [$userId]);
    }

    // T3: saves a new event and returns its id. $e comes from EventService::validate
    public function create(array $e, int $organizerId, string $status): int {
        $sql = 'INSERT INTO events (title, description, category, event_date, start_time,
            end_time, venue_id, capacity, organizer_id, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        Database::pdo()
            ->prepare($sql)
            ->execute([...$this->values($e), $organizerId, $status]);
        return (int) Database::pdo()->lastInsertId();
    }

    public function update(int $id, array $e): void {
        $sql = 'UPDATE events SET title = ?, description = ?, category = ?, event_date = ?,
            start_time = ?, end_time = ?, venue_id = ?, capacity = ? WHERE id = ?';
        Database::pdo()
            ->prepare($sql)
            ->execute([...$this->values($e), $id]);
    }

    // T5: $comment is the admin's reason for rejecting; any other change clears it
    public function setStatus(int $id, string $status, ?string $comment = null): void {
        Database::pdo()
            ->prepare('UPDATE events SET status = ?, rejection_comment = ? WHERE id = ?')
            ->execute([$status, $comment, $id]);
    }

    // T5: events waiting for the admin, soonest first
    public function listPending(): array {
        $sql =
            self::SELECT .
            " WHERE e.status = 'PENDING_APPROVAL' ORDER BY e.event_date, e.start_time";
        return $this->fetchAll($sql, []);
    }

    // T3: venues for the event form
    public function venues(): array {
        return $this->fetchAll('SELECT id, name FROM venues ORDER BY name', []);
    }

    public function venueExists(int $id): bool {
        return (bool) $this->fetchAll('SELECT id FROM venues WHERE id = ?', [$id]);
    }

    // T4: an open or pending event in the same venue whose time overlaps, or null.
    // Two slots overlap when each starts before the other ends, so 14:00-16:00 and 16:00-17:00 do not
    public function findClash(array $e, int $ignoreId): ?array {
        $sql =
            self::SELECT .
            " WHERE e.venue_id = ? AND e.event_date = ? AND e.id <> ?
            AND e.status IN ('OPEN', 'PENDING_APPROVAL') AND e.start_time < ? AND e.end_time > ?
            LIMIT 1";
        $args = [$e['venueId'], $e['date'], $ignoreId, $e['endTime'], $e['startTime']];
        return $this->fetchAll($sql, $args)[0] ?? null;
    }

    private function values(array $e): array {
        return [
            $e['title'],
            $e['description'],
            $e['category'],
            $e['date'],
            $e['startTime'],
            $e['endTime'],
            $e['venueId'],
            $e['capacity'],
        ];
    }

    private function fetchAll(string $sql, array $args): array {
        $statement = Database::pdo()->prepare($sql);
        $statement->execute($args);
        return $statement->fetchAll();
    }
}
