<?php
declare(strict_types=1);

// US-02: browse, search and open events (every logged-in role)
// US-06 (T3): organizers create events; the event's organizer or an admin edits or cancels it
final class EventController {
    private const ALL = ['student', 'organizer', 'admin'];
    private const MANAGERS = ['organizer', 'admin'];

    public function __construct(private EventService $events) {}

    public function register(Router $router): void {
        $router->add('GET', '/categories', self::ALL, fn() => EventService::CATEGORIES);
        $router->add('GET', '/events', self::ALL, fn() => $this->events->search($_GET));
        // visitors get a preview only (before /events/{id}, so "preview" is not read as an id)
        $router->add('GET', '/events/preview', [], fn() => $this->events->preview());
        $router->add(
            'GET',
            '/events/{id}',
            self::ALL,
            fn($p, $u) => $this->events->get((int) $p['id'], $u),
        );
        $router->add('GET', '/venues', self::MANAGERS, fn() => $this->events->venues());
        $router->add('GET', '/my-events', ['organizer'], fn($p, $u) => $this->events->mine($u));
        $router->add(
            'POST',
            '/events',
            ['organizer'],
            fn($p, $u, $body) => $this->events->create($body, $u),
        );
        $router->add(
            'PUT',
            '/events/{id}',
            self::MANAGERS,
            fn($p, $u, $body) => $this->events->update((int) $p['id'], $body, $u),
        );
        $router->add(
            'POST',
            '/events/{id}/cancel',
            self::MANAGERS,
            fn($p, $u) => $this->events->cancel((int) $p['id'], $u),
        );
    }
}
