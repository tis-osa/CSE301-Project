<?php
declare(strict_types=1);

// T8: counts of saved events for one organizer's interest report (US-08)
final class ReportRepository {
    // Every event of the organizer except drafts (which arrive with T5), with how many saved it.
    // LEFT JOIN keeps events nobody saved, which count 0 (AC2)
    public function savesPerEvent(int $organizerId): array {
        $sql = "SELECT e.id, e.title, e.event_date AS date, e.status, COUNT(s.user_id) AS saves
            FROM events e LEFT JOIN saved_events s ON s.event_id = e.id
            WHERE e.organizer_id = ? AND e.status <> 'DRAFT'
            GROUP BY e.id ORDER BY e.event_date, e.start_time";
        return $this->fetchAll($sql, [$organizerId]);
    }

    // How many saves of the organizer's events were made on each day, oldest first
    public function savesPerDay(int $organizerId): array {
        $sql = 'SELECT DATE(s.saved_at) AS day, COUNT(*) AS saves
            FROM saved_events s JOIN events e ON e.id = s.event_id
            WHERE e.organizer_id = ? GROUP BY DATE(s.saved_at) ORDER BY day';
        return $this->fetchAll($sql, [$organizerId]);
    }

    private function fetchAll(string $sql, array $args): array {
        $statement = Database::pdo()->prepare($sql);
        $statement->execute($args);
        return array_map(
            fn($row) => ['saves' => (int) $row['saves']] + $row, // a number, not "2"
            $statement->fetchAll(),
        );
    }
}
