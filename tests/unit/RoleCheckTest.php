<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// Alan (#30): US-01 AC2, only the right roles get through AuthService::checkRole()
final class RoleCheckTest extends TestCase {
    private AuthService $auth;

    protected function setUp(): void {
        $this->auth = new AuthService();
    }

    private static function user(string $role): array {
        return [
            'id' => 1,
            'name' => "Test $role",
            'email' => "$role@jeffquant.test",
            'role' => $role,
        ];
    }

    public function testNoUserGets401(): void {
        $this->assertSame(401, statusOf(fn() => $this->auth->checkRole(null, 'admin')));
    }

    public function testWrongRoleGets403(): void {
        $student = self::user('student');
        $this->assertSame(403, statusOf(fn() => $this->auth->checkRole($student, 'admin')));
    }

    public function testRightRoleReturnsTheUser(): void {
        $admin = self::user('admin');
        $this->assertSame($admin, $this->auth->checkRole($admin, 'admin'));
    }

    public function testEveryListedRolePasses(): void {
        foreach (['organizer', 'admin'] as $role) {
            $user = self::user($role);
            $this->assertSame($user, $this->auth->checkRole($user, 'organizer', 'admin'));
        }
        $student = self::user('student');
        $this->assertSame(
            403,
            statusOf(fn() => $this->auth->checkRole($student, 'organizer', 'admin')),
        );
    }

    public function testHttpExceptionKeepsStatusMessageAndExtra(): void {
        $e = new HttpException(422, 'Please fill in: Title', ['missing' => ['title']]);
        $this->assertSame(422, $e->status);
        $this->assertSame('Please fill in: Title', $e->getMessage());
        $this->assertSame(['missing' => ['title']], $e->extra);
    }
}
