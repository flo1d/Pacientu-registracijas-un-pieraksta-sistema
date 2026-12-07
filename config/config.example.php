<?php
// Kopējiet šo datni kā config.php un norādiet savus datu bāzes parametrus.
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'prs',
        'user'    => 'root',
        'pass'    => '',          // XAMPP noklusējums – tukša parole
        'charset' => 'utf8mb4',
    ],
    'timezone' => 'Europe/Riga',
];
