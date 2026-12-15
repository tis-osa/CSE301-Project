<?php
declare(strict_types=1);

// US-08 (T8): the organizer's interest report
final class ReportController {
    public function __construct(private ReportService $reports = new ReportService()) {}

    public function register(Router $router): void {
        $router->add(
            'GET',
            '/reports/interest',
            ['organizer'],
            fn($p, $u) => $this->reports->interest($u),
        );
    }
}
