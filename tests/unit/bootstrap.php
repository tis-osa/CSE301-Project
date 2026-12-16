<?php
declare(strict_types=1);

// Unit tests load the app's classes without config.php, so they need no .env and no database
require __DIR__ . '/../../vendor/autoload.php';
require __DIR__ . '/../../api/src/autoload.php';
date_default_timezone_set('Asia/Baghdad'); // the same time zone as config.php

// Calls a private method, so a test can check a small helper without making it public
function callPrivate(object $target, string $method, mixed ...$args): mixed {
    return (new ReflectionMethod($target, $method))->invoke($target, ...$args);
}

// The HTTP status a call fails with (401, 422...), or null if it does not fail
function statusOf(callable $call): ?int {
    try {
        $call();
    } catch (HttpException $e) {
        return $e->status;
    }
    return null;
}
