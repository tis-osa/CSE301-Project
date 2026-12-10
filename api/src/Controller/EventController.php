<?php
declare(strict_types=1);

// US-02: browse, search and open events. Every logged-in role may use these routes
final class EventController {
    private const ALL = ['student', 'organizer', 'admin'];

    public function __construct(private EventService $events) {}

    public function register(Router $router): void {
        $router->add('GET', '/categories', self::ALL, fn() => EventService::CATEGORIES);
        $router->add('GET', '/events', self::ALL, fn() => $this->events->search($_GET));
        $router->add(
            'GET',
            '/events/{id}',
            self::ALL,
            fn($p) => $this->events->get((int) $p['id']),
        );
    }
}
