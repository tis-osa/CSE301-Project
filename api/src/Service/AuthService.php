<?php
declare(strict_types=1);
// US-01: login with roles. Sessions are server-side; passwords use password_hash.
final class AuthService {
    public function __construct(private UserRepository $users = new UserRepository()) {}
    public static function startSession(array $cfg): void {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => (bool) ($cfg['cookie_secure'] ?? false),
            'path' => '/',
        ]);
        session_name('jeffquant');
        session_start();
    }
    public function login(string $email, string $password): array {
        $u = $this->users->findByEmail(strtolower(trim($email)));
        // same message for unknown user and wrong password
        if (!$u || !password_verify($password, $u['password_hash'])) {
            usleep(300000);
            throw new HttpException(401, 'Wrong email or password');
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = (int) $u['id'];
        return $this->publicUser($u);
    }
    public function logout(): void {
        $_SESSION = [];
        session_destroy();
    }
    public function current(): ?array {
        if (empty($_SESSION['uid'])) {
            return null;
        }
        $u = $this->users->findById((int) $_SESSION['uid']);
        return $u
            ? [
                'id' => (int) $u['id'],
                'name' => $u['name'],
                'email' => $u['email'],
                'role' => $u['role'],
            ]
            : null;
    }
    private function publicUser(array $u): array {
        return [
            'id' => (int) $u['id'],
            'name' => $u['name'],
            'email' => $u['email'],
            'role' => $u['role'],
        ];
    }
    // US-01 AC2: every protected route calls this.
    public function checkRole(?array $user, string ...$roles): array {
        if (!$user) {
            throw new HttpException(401, 'Please log in');
        }
        if (!in_array($user['role'], $roles, true)) {
            throw new HttpException(403, 'Access denied');
        }
        return $user;
    }
}
