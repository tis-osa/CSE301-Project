<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Osamah: the router finds the route and checks the role before any handler runs (US-01 AC2)
final class RouterTest extends TestCase {
    private static function router(?array $user = null): Router {
        $router = new Router(new AuthService(), $user);
        $router->add('GET', '/events/preview', [], fn() => 'preview');
        $router->add('GET', '/events/{id}', ['student'], fn(array $params) => $params);
        return $router;
    }

    public function testUnknownPathGets404(): void {
        $router = self::router();
        $this->assertSame(404, statusOf(fn() => $router->dispatch('GET', '/nothing-here')));
    }

    public function testWrongMethodGets405(): void {
        $router = self::router();
        $this->assertSame(405, statusOf(fn() => $router->dispatch('DELETE', '/events/preview')));
    }

    public function testPathPartsArePassedToTheHandler(): void {
        $router = self::router(['id' => 1, 'role' => 'student']);
        $this->assertSame(['id' => '7'], $router->dispatch('GET', '/events/7'));
    }

    public function testPublicRouteWorksWithoutLogin(): void {
        $this->assertSame('preview', self::router()->dispatch('GET', '/events/preview'));
    }

    public function testProtectedRouteStopsVisitorsBeforeTheHandler(): void {
        $ran = false;
        $router = new Router(new AuthService(), null);
        $router->add('GET', '/my-calendar', ['student'], function () use (&$ran) {
            $ran = true;
            return [];
        });
        $this->assertSame(401, statusOf(fn() => $router->dispatch('GET', '/my-calendar')));
        $this->assertFalse($ran, 'the handler ran for a visitor');
    }

    
    public static function badRequests(): array {
        return [
            'unknown path' => ['GET', '/nothing-here', 'Not found'],
            'wrong method' => ['DELETE', '/events/preview', 'Method not allowed'],
            'visitor on a student route' => ['GET', '/events/7', 'Please log in'],
        ];
    }

    #[DataProvider('badRequests')]
    public function testBadRequestIsRefusedWithAClearMessage(
        string $method,
        string $path,
        string $message,
    ): void {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage($message);
        self::router()->dispatch($method, $path);
    }
}