<?php
declare(strict_types=1);

// T6: in-app notifications (US-05)
final class NotificationRepository {
    private const LIMIT = 30;

    public function add(int $userId, ?int $eventId, string $message): void {
        Database::pdo()
            ->prepare('INSERT INTO notifications (user_id, event_id, message) VALUES (?, ?, ?)')
            ->execute([$userId, $eventId, $message]);
    }

    // The newest notifications of one user, newest first
    public function listFor(int $userId): array {
        $statement = Database::pdo()->prepare(
            'SELECT id, event_id AS eventId, message, created_at AS createdAt,
            read_at IS NULL AS unread FROM notifications WHERE user_id = ?
            ORDER BY id DESC LIMIT ' . self::LIMIT,
        );
        $statement->execute([$userId]);
        return array_map(
            fn($row) => ['unread' => (bool) $row['unread']] + $row,
            $statement->fetchAll(),
        );
    }

    public function unreadCount(int $userId): int {
        $statement = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL',
        );
        $statement->execute([$userId]);
        return (int) $statement->fetchColumn();
    }

    public function markAllRead(int $userId): void {
        Database::pdo()
            ->prepare(
                'UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL',
            )
            ->execute([$userId]);
    }
}
