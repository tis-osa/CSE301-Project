<?php
declare(strict_types=1);

/**
 * One protected start page per role (US-01 AC1 and AC2). The Router checks the role before
 * the handler runs, so a student calling /organizer/home or /admin/home gets 403
 * The texts say which later task (T3 to T6) fills each page in
 */
final class HomeController {
    private const PAGES = [
        'student' => 'Browse and search events is ready. Saving them comes in T6.',
        'organizer' => 'You can browse events. Creating your own comes in T3 and T4.',
        'admin' => 'You can browse events. Approving them comes in T5.',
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
