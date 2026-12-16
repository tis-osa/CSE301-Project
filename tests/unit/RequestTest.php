<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// Example unit test (#22): Request::path() turns the address into the path the router matches
final class RequestTest extends TestCase {
    public function testPathDropsTheApiPrefixAndQuery(): void {
        $_SERVER['REQUEST_URI'] = '/api/events/7?from=2026-12-20';
        $this->assertSame('/events/7', Request::path());
    }

    public function testPathDropsATrailingSlash(): void {
        $_SERVER['REQUEST_URI'] = '/api/my-events/';
        $this->assertSame('/my-events', Request::path());
    }
}
