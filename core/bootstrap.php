<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/Validador.php';
require_once __DIR__ . '/src/Imagen.php';
require_once __DIR__ . '/src/Pago.php';
require_once __DIR__ . '/src/Contacto.php';

Auth::iniciar();
date_default_timezone_set('America/Panama');

/** Escapa texto para HTML. */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** URL absoluta a un archivo de la app, sin depender del directorio actual. */
function u(string $path = ''): string
{
    $base = Auth::baseUrl();
    $path = ltrim($path, '/');
    if ($path === '') {
        return $base === '' ? '/' : $base . '/';
    }
    return $base . '/' . $path;
}
