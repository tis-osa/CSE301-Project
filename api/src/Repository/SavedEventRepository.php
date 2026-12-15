<?php
declare(strict_types=1);

// T6: the saved_events table, which events each student saved (US-04) and their reminders (US-05).
// T7: each save is CONFIRMED (has a place) or on the WAITLIST, first come first served
final class SavedEventRepository {
    // T7: CONFIRMED, WAITLIST, or null if this student has not saved it
    public function statusOf(int $userId, int $eventId): ?string {
        $sql = 'SELECT status FROM saved_events WHERE user_id = ? AND event_id = ?';
        return $this->fetchAll($sql, [$userId, $eventId])[0]['status'] ?? null;
    }

    // False if it was already saved: the primary key stops a second copy (US-04 AC2)
    public function save(int $userId, int $eventId, string $status): bool {
        $statement = Database::pdo()->prepare(
            'INSERT IGNORE INTO saved_events (user_id, event_id, status) VALUES (?, ?, ?)',
        );
        $statement->execute([$userId, $eventId, $status]);
        return $statement->rowCount() === 1;
    }

    // T7: the waiting students in order, first in line first (FR-15)
    public function waitlist(int $eventId): array {
        $sql = "SELECT u.id, u.name, u.email FROM saved_events s JOIN users u ON u.id = s.user_id
            WHERE s.event_id = ? AND s.status = 'WAITLIST' ORDER BY s.saved_at, s.user_id";
        return $this->fetchAll($sql, [$eventId]);
    }

    public function confirm(int $userId, int $eventId): void {
        Database::pdo()
            ->prepare(
                "UPDATE saved_events SET status = 'CONFIRMED' WHERE user_id = ? AND event_id = ?",
            )
            ->execute([$userId, $eventId]);
    }

    // Deleting the row also cancels its reminder (US-04 AC3). False if it was not saved
    public function remove(int $userId, int $eventId): bool {
        $statement = Database::pdo()->prepare(
            'DELETE FROM saved_events WHERE user_id = ? AND event_id = ?',
        );
        $statement->execute([$userId, $eventId]);
        return $statement->rowCount() === 1;
    }

    // Everyone who saved an event, to tell them about a change or cancellation (US-05)
    public function recipients(int $eventId): array {
        $sql = 'SELECT u.id, u.email FROM saved_events s JOIN users u ON u.id = s.user_id
            WHERE s.event_id = ?';
        return $this->fetchAll($sql, [$eventId]);
    }

    // Saved open events starting between $from and $until whose reminder has not been sent
    public function dueReminders(string $from, string $until): array {
        $sql = "SELECT u.id, u.email, s.event_id AS eventId FROM saved_events s
            JOIN users u ON u.id = s.user_id JOIN events e ON e.id = s.event_id
            WHERE s.reminded_at IS NULL AND e.status = 'OPEN' AND s.status = 'CONFIRMED'
            AND TIMESTAMP(e.event_date, e.start_time) BETWEEN ? AND ?";
        return $this->fetchAll($sql, [$from, $until]);
    }

    // Marks one reminder as sent. False if another request got there first, so it is sent once
    public function claimReminder(int $userId, int $eventId): bool {
        $statement = Database::pdo()->prepare(
            'UPDATE saved_events SET reminded_at = NOW()
            WHERE user_id = ? AND event_id = ? AND reminded_at IS NULL',
        );
        $statement->execute([$userId, $eventId]);
        return $statement->rowCount() === 1;
    }

    // After a date or time change the event needs a new reminder for its new time
    public function resetReminders(int $eventId): void {
        Database::pdo()
            ->prepare('UPDATE saved_events SET reminded_at = NULL WHERE event_id = ?')
            ->execute([$eventId]);
    }

    private function fetchAll(string $sql, array $args): array {
        $statement = Database::pdo()->prepare($sql);
        $statement->execute($args);
        return $statement->fetchAll();
    }
}
