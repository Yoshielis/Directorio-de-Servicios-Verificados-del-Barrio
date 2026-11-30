<?php
declare(strict_types=1);

return [
    'db' => [
        'host'    => '127.0.0.1',
        'name'    => 'servibarrio',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'url'      => 'http://localhost/servibarrio',
        'nombre'   => 'ServiBarrio',
        'comision' => 0.05,
        'debug'    => true,
        'zona_horaria' => 'America/Panama',
    ],
    'mail' => [
        'host' => 'smtp.example.com',
        'port' => 587,
        'user' => 'no-reply@example.com',
        'pass' => 'CAMBIAR',
    ],
];