<?php
declare(strict_types=1);
$config = require __DIR__ . '/../config.php';
date_default_timezone_set($config['timezone']);
spl_autoload_register(function (string $class): void {
    foreach (['', 'Service/', 'Repository/', 'Controller/'] as $dir) {
        $file = __DIR__ . '/' . $dir . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});
Database::init($config);
Mailer::init($config);
