<?php

declare(strict_types=1);

if (PHP_VERSION_ID < 80600) {
    http_response_code(500);
    echo sprintf(
        'Generador de Enlaces PHP requiere PHP 8.6 o superior (actual: %s).',
        PHP_VERSION
    );
    exit(1);
}

$composerAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
} else {
    spl_autoload_register(static function (string $class): void {
        $prefix = 'App\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }

        $relative = substr($class, strlen($prefix));
        $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}
