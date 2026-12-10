<?php
/**
 * T1 Acceptance tests: US-01 login and role-based access
 */
$base = rtrim($argv[1] ?? 'http://127.0.0.1:8099', '/');
$pass = 0;
$fail = 0;
$jars = [];

function call(
    string $who,
    string $method,
    string $path,
    ?array $body = null,
    array $headers = [],
): array {
    global $base, $jars;
    $jar = $jars[$who] ??= tempnam(sys_get_temp_dir(), 'cc');
    $ch = curl_init("$base/api$path");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HTTPHEADER => $headers ?: [
            'Content-Type: application/json',
            'X-Requested-With: jeffquant',
        ],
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

function login(string $who, string $email): array {
    return call($who, 'POST', '/login', ['email' => $email, 'password' => 'Password123!']);
}

echo "US-01 AC1: valid login shows the view for the user's role\n";
foreach (['student', 'organizer', 'admin'] as $role) {
    [$code, $user] = login($role, "$role@jeffquant.test");
    check("$role logs in (200, role = $role)", $code === 200 && ($user['role'] ?? '') === $role);
    [$code, $me] = call($role, 'GET', '/me');
    check("$role session remembered by /me", ($me['user']['role'] ?? '') === $role);
    [$code, $home] = call($role, 'GET', "/$role/home");
    check("$role opens own start page", $code === 200 && $home['role'] === $role);
    check("$role response has no password hash", !isset($user['password_hash']));
}

echo "US-01 AC2: a user cannot open another role's pages\n";
$denied = [
    ['student', 'organizer'],
    ['student', 'admin'],
    ['organizer', 'admin'],
    ['admin', 'student'],
];
foreach ($denied as [$who, $page]) {
    [$code] = call($who, 'GET', "/$page/home");
    check("$who -> /$page/home is denied (403)", $code === 403);
}

echo "US-01 AC3: wrong credentials show an error and stay logged out\n";
[$code, $r] = call('x', 'POST', '/login', [
    'email' => 'student@jeffquant.test',
    'password' => 'wrong',
]);
check('wrong password -> 401 with a message', $code === 401 && !empty($r['error']));
[$code, $r2] = call('x', 'POST', '/login', ['email' => 'nobody@jeffquant.test', 'password' => 'x']);
check('unknown email gives the same message', $code === 401 && $r2['error'] === $r['error']);
[$code, $me] = call('x', 'GET', '/me');
check('still logged out after failed login', $me['user'] === null);
[$code] = call('x', 'GET', '/student/home');
check('protected page when logged out -> 401', $code === 401);

echo "Security\n";
[$code] = call('y', 'POST', '/login', ['email' => "' OR 1=1 --", 'password' => "' OR 1=1 --"]);
check('SQL injection attempt -> 401', $code === 401);
[$code] = call(
    'z',
    'POST',
    '/login',
    ['email' => 'student@jeffquant.test', 'password' => 'Password123!'],
    ['Content-Type: application/json'],
);
check('request without the CSRF header -> 403', $code === 403);
call('student', 'POST', '/logout');
[$code] = call('student', 'GET', '/student/home');
check('after logout the start page is closed (401)', $code === 401);
[$code] = call('student', 'GET', '/no-such-route');
check('unknown route -> 404', $code === 404);

echo "\nResult: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
