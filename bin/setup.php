<?php
// Izveido datu bāzi, tabulas un testa datus: php bin/setup.php
// Pirms palaišanas pārbaudiet config/config.php (DB lietotājs un parole).
require __DIR__ . '/../src/autoload.php';

$config = require __DIR__ . '/../config/config.php';
date_default_timezone_set($config['timezone']);
$c = $config['db'];

$pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=%s', $c['host'], $c['port'], $c['charset']), $c['user'], $c['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$pdo->exec("SET time_zone = '" . date('P') . "'");
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$c['name']}`");

foreach (['01_schema.sql', '02_seed.sql'] as $file) {
    $sql = file_get_contents(__DIR__ . '/../sql/' . $file);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);                 // noņem komentārus
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        $pdo->exec($stmt);
    }
    echo "Izpildīts: sql/$file\n";
}
@file_put_contents(__DIR__ . '/../logs/pazinojumi.log', '');
echo "Gatavs. Palaidiet prototipu ar start.bat (Windows) vai start.sh.\n";
