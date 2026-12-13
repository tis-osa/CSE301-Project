<?php
declare(strict_types=1);

// T6: a student's calendar (US-04) and everyone's notifications (US-05)
final class CalendarController {
    private const ALL = ['student', 'organizer', 'admin'];

    public function __construct(
        private CalendarService $calendar = new CalendarService(),
        private NotificationService $notifications = new NotificationService(),
    ) {}

    public function register(Router $router): void {
        $router->add('GET', '/my-calendar', ['student'], fn($p, $u) => $this->calendar->events($u));
        $router->add(
            'POST',
            '/events/{id}/save',
            ['student'],
            fn($p, $u) => $this->calendar->save((int) $p['id'], $u),
        );
        $router->add(
            'DELETE',
            '/events/{id}/save',
            ['student'],
            fn($p, $u) => $this->calendar->remove((int) $p['id'], $u),
        );
        $router->add(
            'GET',
            '/notifications',
            self::ALL,
            fn($p, $u) => $this->notifications->listFor($u),
        );
        $router->add(
            'POST',
            '/notifications/read',
            self::ALL,
            fn($p, $u) => $this->notifications->markAllRead($u),
        );
    }
}
