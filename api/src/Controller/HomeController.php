<?php
declare(strict_types=1);

/**
 * One protected start page per role (US-01 AC1 and AC2). The Router checks the role before
 * the handler runs, so a student calling /organizer/home or /admin/home gets 403.
 * T2, T3 and T5 replace these placeholders with the real event features.
 */
final class HomeController {
    private const PAGES = [
        'student' => 'Browse and save events (coming in T2 and T6).',
        'organizer' => 'Create and manage your events (coming in T3 and T4).',
        'admin' => 'Approve or reject submitted events (coming in T5).',
    ];

    public function register(Router $router): void {
        foreach (self::PAGES as $role => $text) {
            $router->add(
                'GET',
                "/$role/home",
                [$role],
                fn($p, $user) => [
                    'role' => $role,
                    'welcome' => "Welcome, {$user['name']}",
                    'next' => $text,
                ],
            );
        }
    }
}
