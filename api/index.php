<?php

declare(strict_types=1);

$routeCache = __DIR__.'/../bootstrap/cache/routes-v7.php';
if (is_file($routeCache)) {
    putenv('APP_ROUTES_CACHE='.$routeCache);
    $_ENV['APP_ROUTES_CACHE'] = $routeCache;
    $_SERVER['APP_ROUTES_CACHE'] = $routeCache;
}

foreach ([
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
] as $directory) {
    if (! is_dir($directory)) {
        mkdir($directory, 0755, true);
    }
}

require __DIR__.'/../public/index.php';
