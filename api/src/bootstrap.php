<?php
declare(strict_types=1);
$config = require __DIR__ . '/../config.php';
date_default_timezone_set($config['timezone']);
require __DIR__ . '/autoload.php';
Database::init($config);
Mailer::init($config);
