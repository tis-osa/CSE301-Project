<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

// Sends a JSON response and stops
function respond(mixed $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

// T6, US-05 AC1: a backup for the cron job, so reminders also go out when the site is used
try {
    (new NotificationService())->sendDueReminders();
} catch (Throwable $e) {
    error_log('Reminders: ' . $e->getMessage()); // never stop the request because of this
}

try {
    AuthService::startSession($config);
    Request::requireCustomHeader();
    $auth = new AuthService();
    $user = $auth->current();
    $router = new Router($auth, $user);
    (new AuthController($auth, $user))->register($router);
    (new HomeController())->register($router);
    (new EventController(new EventService()))->register($router);
    (new CalendarController())->register($router);
    (new WaitlistController())->register($router);
    (new ReportController())->register($router);
    (new ApprovalController())->register($router);
    respond($router->dispatch($_SERVER['REQUEST_METHOD'], Request::path()));
} catch (HttpException $e) {
    respond(['error' => $e->getMessage()] + $e->extra, $e->status);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(['error' => 'Server error'], 500); // never leak internals
}
