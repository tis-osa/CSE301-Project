<?php
declare(strict_types=1);
// Data access for the users table (T1).
final class UserRepository {
    public function findByEmail(string $email): ?array {
        $s = Database::pdo()->prepare('SELECT * FROM users WHERE email = ?');
        $s->execute([$email]);
        return $s->fetch() ?: null;
    }
    public function findById(int $id): ?array {
        $s = Database::pdo()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }
}
