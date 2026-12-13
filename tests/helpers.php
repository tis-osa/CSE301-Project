<?php
/**
 * Shared helpers for the integration tests (T2 onwards). Each test talks to the running API
 * over HTTP, like the browser does. Run against the TEST database only, see the README.
 */
$config = require __DIR__ . '/../api/config.php';
date_default_timezone_set($config['timezone']); // same clock as the API, for reminder times (T6)
$base = rtrim($argv[1] ?? 'http://127.0.0.1:8099', '/');
$pass = 0;
$fail = 0;
$jars = [];

// One HTTP call as user $who (each $who keeps its own session cookie)
function call(string $who, string $method, string $path, ?array $body = null): array {
    global $base, $jars;
    $jar = $jars[$who] ??= tempnam(sys_get_temp_dir(), 'jq');
    $ch = curl_init("$base/api$path");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Requested-With: jeffquant'],
        CURLOPT_POSTFIELDS => $body !== null ? json_encode($body) : null,
    ]);
    $response = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, json_decode((string) $response, true)];
}

function check(string $name, bool $condition): void {
    global $pass, $fail;
    $condition ? $pass++ : $fail++;
    echo ($condition ? '  PASS  ' : '  FAIL  ') . $name . "\n";
}

function login(string $who, string $email): int {
    return call($who, 'POST', '/login', ['email' => $email, 'password' => 'Password123!'])[0];
}

// A date $offset days from today, e.g. day(3)
function day(int $offset): string {
    return date('Y-m-d', strtotime(sprintf('%+d days', $offset)));
}

// Direct connection to the test database, using the same settings as the API
function db(): PDO {
    global $config;
    static $pdo = null;
    if ($pdo === null) {
        $cfg = $config;
        // the tests add and delete rows, so never let them touch the real database
        if (!str_ends_with($cfg['db_name'], '_test')) {
            fwrite(STDERR, "Stopped: set DB_NAME=jeffquant_test in this terminal first.\n");
            exit(1);
        }
        $pdo = new PDO(
            "mysql:host={$cfg['db_host']};dbname={$cfg['db_name']};charset=utf8mb4",
            $cfg['db_user'],
            $cfg['db_pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
        );
    }
    return $pdo;
}

// Prints the totals and sets the exit code (1 if anything failed)
function finish(): never {
    global $pass, $fail;
    echo "\nResult: $pass passed, $fail failed\n";
    exit($fail ? 1 : 0);
}
