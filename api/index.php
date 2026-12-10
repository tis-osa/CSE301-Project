<?php
declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

/** Sends a JSON response and stops. */
function respond(mixed $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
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
    respond($router->dispatch($_SERVER['REQUEST_METHOD'], Request::path()));
} catch (HttpException $e) {
    respond(['error' => $e->getMessage()] + $e->extra, $e->status);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(['error' => 'Server error'], 500); // never leak internals
}
