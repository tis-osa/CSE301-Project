<?php
declare(strict_types=1);

//Settings come from api/.env (never committed) or from real environment variables.
function loadEnvFile(string $path): array {
    $values = [];
    if (!is_file($path)) {
        return $values;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $values[trim($key)] = trim($value, " \t\"'");
    }
    return $values;
}

$env = loadEnvFile(__DIR__ . '/.env');
$read = fn(string $key, string $default) => getenv($key) !== false
    ? getenv($key)
    : $env[$key] ?? $default;

return [
    'db_host' => $read('DB_HOST', '127.0.0.1'),
    'db_name' => $read('DB_NAME', 'jeffquant'),
    'db_user' => $read('DB_USER', 'root'),
    'db_pass' => $read('DB_PASS', ''),
    'timezone' => $read('APP_TIMEZONE', 'Asia/Baghdad'),
    'cookie_secure' => $read('COOKIE_SECURE', 'false') === 'true',
    'site_url' => $read('SITE_URL', 'http://localhost:5173'),
    'mail_from' => $read('MAIL_FROM', ''), // T6: empty = no emails, in-app notifications only
];
