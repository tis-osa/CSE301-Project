<?php
// Local demo server without XAMPP:  php -S 127.0.0.1:8000 -t deploy router.php   (serves ./deploy)
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (str_starts_with($path, '/api/')) {
    require __DIR__ . '/deploy/api/index.php';
    return true;
}
$file = __DIR__ . '/deploy' . $path;
if ($path !== '/' && is_file($file)) {
    return false;
}
readfile(__DIR__ . '/deploy/index.html');
