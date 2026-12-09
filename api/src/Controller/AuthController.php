<?php
declare(strict_types=1);

/** US-01: login, logout and the current user. */
final class AuthController {
    public function __construct(private AuthService $auth, private ?array $user) {}

    public function register(Router $router): void {
        $router->add(
            'POST',
            '/login',
            [],
            fn($p, $u, $body) => $this->auth->login(
                (string) ($body['email'] ?? ''),
                (string) ($body['password'] ?? ''),
            ),
        );
        $router->add('POST', '/logout', [], function () {
            $this->auth->logout();
            return ['ok' => true];
        });
        $router->add('GET', '/me', [], fn() => ['user' => $this->user]);
    }
}
