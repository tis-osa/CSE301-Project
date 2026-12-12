<?php
declare(strict_types=1);

/**
 * One-time setup:  php database/install.php
 * Creates the database and tables, one demo account per role (T1) and demo venues and events (T2)
 * Demo password for every account: Password123!  (change or delete before going public)
 */
$cfg = require __DIR__ . '/../api/config.php';
$pdo = new PDO("mysql:host={$cfg['db_host']};charset=utf8mb4", $cfg['db_user'], $cfg['db_pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$charset = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['db_name']}` $charset");
$pdo->exec("USE `{$cfg['db_name']}`");
$statements = array_filter(
    array_map('trim', explode(';', file_get_contents(__DIR__ . '/schema.sql'))),
);
foreach ($statements as $sql) {
    $pdo->exec($sql);
}
if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
    $hash = password_hash('Password123!', PASSWORD_DEFAULT);
    $insert = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)',
    );
    $demoUsers = [
        ['Ibrahim the Student', 'student@jeffquant.test', 'student'],
        ['Alan the Organizer', 'organizer@jeffquant.test', 'organizer'],
        ['Admin Office', 'admin@jeffquant.test', 'admin'],
    ];
    foreach ($demoUsers as [$name, $email, $role]) {
        $insert->execute([$name, $email, $hash, $role]);
    }
}
if ((int) $pdo->query('SELECT COUNT(*) FROM venues')->fetchColumn() === 0) {
    $seed = array_filter(
        array_map('trim', explode(';', file_get_contents(__DIR__ . '/seed_events.sql'))),
    );
    foreach ($seed as $sql) {
        $pdo->exec($sql);
    }
}
echo "JeffQuant database ready.\n";
