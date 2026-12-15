<?php
declare(strict_types=1);

// US-05 (T6): reminders and change or cancel notices, in-app and by email.
// T5: the organizer is told when the admin approves or rejects their event (FR-08)
final class NotificationService {
    private const REMINDER_WINDOW = 24 * 60 * 60; // seconds before the start (AC1)

    public function __construct(
        private NotificationRepository $notifications = new NotificationRepository(),
        private SavedEventRepository $saved = new SavedEventRepository(),
        private EventRepository $events = new EventRepository(),
        private UserRepository $users = new UserRepository(),
    ) {}

    // AC1: one reminder per saved event that starts within 24 hours. Run by the cron job and,
    // as a backup, on every API request (api/index.php). Returns how many were sent
    public function sendDueReminders(): int {
        $now = time();
        $from = date('Y-m-d H:i:s', $now);
        $until = date('Y-m-d H:i:s', $now + self::REMINDER_WINDOW);
        $sent = 0;
        foreach ($this->saved->dueReminders($from, $until) as $row) {
            if (!$this->saved->claimReminder((int) $row['id'], (int) $row['eventId'])) {
                continue; // another request is sending this one
            }
            $event = $this->events->findById((int) $row['eventId']);
            $message =
                "Reminder: {$event['title']} starts within 24 hours, " . self::when($event) . '.';
            $this->notify([$row], $event, 'Reminder', $message);
            $sent++;
        }
        return $sent;
    }

    // AC2: when the date, time or venue changes, everyone who saved it gets the old and new details
    public function eventChanged(array $old, array $new): void {
        if (self::when($old) === self::when($new)) {
            return; // only the title, description or category changed
        }
        if ($old['date'] !== $new['date'] || $old['startTime'] !== $new['startTime']) {
            $this->saved->resetReminders((int) $new['id']); // remind again for the new time
        }
        $message =
            "{$new['title']} has changed. Was: " .
            self::when($old) .
            '. Now: ' .
            self::when($new) .
            '.';
        $this->notify(
            $this->saved->recipients((int) $new['id']),
            $new,
            'Details updated',
            $message,
        );
    }

    // AC3: everyone who saved it is told; it stays in their calendar marked Cancelled
    public function eventCancelled(array $event): void {
        $message = "{$event['title']} on " . self::day($event) . ' has been cancelled.';
        $this->notify(
            $this->saved->recipients((int) $event['id']),
            $event,
            'Event cancelled',
            $message,
        );
    }

    // T7, FR-15: the first student on the waitlist got a place (PB-02: also by email)
    public function placeOpened(array $event, array $student): void {
        $message =
            "Good news: a place opened at {$event['title']}, " .
            self::when($event) .
            ". You're confirmed and it's in your calendar.";
        $this->notify([$student], $event, 'You got a place', $message);
    }

    // T5, FR-08: approved, or rejected with the admin's reason
    public function eventReviewed(array $event, ?string $comment): void {
        $organizer = $this->users->findById((int) $event['organizerId']);
        $message =
            $comment === null
                ? "{$event['title']} on " .
                    self::day($event) .
                    ' was approved and students can now see it.'
                : "{$event['title']} was rejected. Reason: $comment. You can edit it and publish it again.";
        $subject = $comment === null ? 'Event approved' : 'Event rejected';
        $this->notify([$organizer], $event, $subject, $message);
    }

    public function listFor(array $user): array {
        return [
            'unread' => $this->notifications->unreadCount($user['id']),
            'notifications' => $this->notifications->listFor($user['id']),
        ];
    }

    public function markAllRead(array $user): array {
        $this->notifications->markAllRead($user['id']);
        return ['unread' => 0];
    }

    private function notify(
        array $recipients,
        array $event,
        string $subject,
        string $message,
    ): void {
        foreach ($recipients as $recipient) {
            $this->notifications->add((int) $recipient['id'], (int) $event['id'], $message);
            Mailer::send($recipient['email'], "$subject: {$event['title']}", $message);
        }
    }

    // "Mon 14 Dec 2026, 12:00-16:00, Main Hall"
    private static function when(array $event): string {
        return self::day($event) .
            ", {$event['startTime']}-{$event['endTime']}, {$event['venueName']}";
    }

    private static function day(array $event): string {
        return date('D j M Y', strtotime($event['date']));
    }
}
