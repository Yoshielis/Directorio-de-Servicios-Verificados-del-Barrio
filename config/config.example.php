<?php
declare(strict_types=1);

return [
    'db' => [
        'host' => getenv('SERVIBARRIO_DB_HOST') ?: '127.0.0.1',
        'name' => getenv('SERVIBARRIO_DB_NAME') ?: 'servibarrio',
        'user' => getenv('SERVIBARRIO_DB_USER') ?: 'root',
        'pass' => getenv('SERVIBARRIO_DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        // URL base sin barra final. Ajústala si la app está en una subcarpeta.
        'url' => getenv('SERVIBARRIO_APP_URL') ?: 'http://localhost/Directorio-de-Servicios-Verificados-del-Barrio',
        'nombre' => 'ServiBarrio',
        'comision' => 0.05,
        // Debe ser false en producción. No mostrar errores PHP a usuarios finales.
        'debug' => false,
        'zona_horaria' => 'America/Panama',
    ],
    'mail' => [
        // Código preparado para una integración futura; no contiene secretos reales.
        'host' => getenv('SERVIBARRIO_MAIL_HOST') ?: 'smtp.example.com',
        'port' => (int) (getenv('SERVIBARRIO_MAIL_PORT') ?: 587),
        'user' => getenv('SERVIBARRIO_MAIL_USER') ?: 'no-reply@example.com',
        'pass' => getenv('SERVIBARRIO_MAIL_PASS') ?: 'CAMBIAR',
    ],
];
