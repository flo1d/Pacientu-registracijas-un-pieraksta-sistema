<?php
// Vienkāršs autoloader: PRS\Service\BookingService -> src/Service/BookingService.php
spl_autoload_register(function (string $class): void {
    if (strpos($class, 'PRS\\') !== 0) {
        return;
    }
    $path = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($path)) {
        require $path;
    }
});
