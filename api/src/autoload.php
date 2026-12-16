<?php
declare(strict_types=1);

// Loads a class by its name from api/src or its Service, Repository and Controller folders.
// Used by the app (bootstrap.php) and by the unit tests, which run without config.php
spl_autoload_register(function (string $class): void {
    foreach (['', 'Service/', 'Repository/', 'Controller/'] as $dir) {
        $file = __DIR__ . '/' . $dir . $class . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});
