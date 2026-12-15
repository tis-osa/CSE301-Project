<?php
declare(strict_types=1);

/**
 * One protected start page per role (US-01 AC1 and AC2). The Router checks the role before
 * the handler runs, so a student calling /organizer/home or /admin/home gets 403
 * The texts tell each role where to start
 */
final class HomeController {
    private const PAGES = [
        'student' => 'Browse events and save them to My calendar. Reminders come by email too.',
        'organizer' => 'Draft events under My events, then publish them for the admin to approve.',
        'admin' =>
            'Approve or reject events under Approvals. You can edit or cancel approved events.',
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
