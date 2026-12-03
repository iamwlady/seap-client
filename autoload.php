<?php
// Use without Composer: require 'seap-client/autoload.php';
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'Lvw\\Seap\\')) {
        $f = __DIR__ . '/src/' . substr($class, strlen('Lvw\\Seap\\')) . '.php';
        if (is_file($f)) require $f;
    }
});
