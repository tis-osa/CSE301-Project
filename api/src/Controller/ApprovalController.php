<?php
declare(strict_types=1);

// PB-01 (T5): organizers publish and withdraw their events; admins approve or reject them
final class ApprovalController {
    public function __construct(private ApprovalService $approvals = new ApprovalService()) {}

    public function register(Router $router): void {
        $router->add(
            'POST',
            '/events/{id}/submit',
            ['organizer'],
            fn($p, $u) => $this->approvals->submit((int) $p['id'], $u),
        );
        $router->add(
            'POST',
            '/events/{id}/withdraw',
            ['organizer'],
            fn($p, $u) => $this->approvals->withdraw((int) $p['id'], $u),
        );
        $router->add('GET', '/approvals', ['admin'], fn() => $this->approvals->pending());
        $router->add(
            'POST',
            '/events/{id}/approve',
            ['admin'],
            fn($p) => $this->approvals->approve((int) $p['id']),
        );
        $router->add(
            'POST',
            '/events/{id}/reject',
            ['admin'],
            fn($p, $u, $body) => $this->approvals->reject((int) $p['id'], $body),
        );
    }
}
