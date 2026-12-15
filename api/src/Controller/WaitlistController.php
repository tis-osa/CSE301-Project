<?php
declare(strict_types=1);

// PB-02 (T7): Manage waitlist for the event's organizer, and for admins (FR-14)
final class WaitlistController {
    public function __construct(private WaitlistService $waitlist = new WaitlistService()) {}

    public function register(Router $router): void {
        $router->add(
            'GET',
            '/events/{id}/waitlist',
            ['organizer', 'admin'],
            fn($p, $u) => $this->waitlist->view((int) $p['id'], $u),
        );
    }
}
