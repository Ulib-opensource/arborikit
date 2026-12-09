<?php

declare(strict_types=1);

/*
 * Autoloader minimal pour les tests, sans Composer.
 *
 * Le paquet est consommé via `vendor/autoload.php` en usage normal ; la suite
 * de tests doit pouvoir tourner avec un simple `php tests/test_arborikit.php`,
 * exactement comme les suites C et C++ se compilent sans framework.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'Arborikit\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});
