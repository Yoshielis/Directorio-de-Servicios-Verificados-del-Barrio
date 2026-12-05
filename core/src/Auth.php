<?php
declare(strict_types=1);

final class Auth
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => self::esHttps(),
            ]);
            session_start();
        }
    }

    public static function usuario(): ?array
    {
        self::iniciar();
        return $_SESSION['usuario'] ?? null;
    }

    /** Carpeta base de la app, sin barra final. Funciona en raíz y subcarpeta. */
    public static function baseUrl(): string
    {
        // Raíz del proyecto = dos niveles sobre core/src, independiente del entry point.
        $root = str_replace('\\', '/', dirname(__DIR__, 2));
        $docRoot = str_replace('\\', '/', rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/'));
        if ($docRoot !== '') {
            if ($root === $docRoot) {
                return '';
            }
            if (str_starts_with($root, $docRoot . '/')) {
                return substr($root, strlen($docRoot));
            }
        }
        // Respaldo: recorta la ruta interna conocida del script actual.
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        foreach (['/core/api/index.php', '/index.php'] as $sufijo) {
            if (str_ends_with($script, $sufijo)) {
                return substr($script, 0, -strlen($sufijo));
            }
        }
        $pos = strpos($script, '/app/');
        return $pos === false ? '' : substr($script, 0, $pos);
    }

    public static function exigirSesion(): void
    {
        if (!self::usuario()) {
            $volver = $_SERVER['REQUEST_URI'] ?? self::baseUrl() . '/index.php';
            header('Location: ' . self::baseUrl() . '/app/auth/login.php?volver=' . urlencode($volver));
            exit;
        }
    }

    public static function exigirRol(string ...$roles): void
    {
        self::exigirSesion();
        if (!in_array(self::usuario()['rol'], $roles, true)) {
            http_response_code(403);
            require __DIR__ . '/../../resources/partials/403.php';
            exit;
        }
    }

    private static function esHttps(): bool
    {
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? 'off'));
        return $https !== '' && $https !== 'off' && $https !== '0'
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    public static function csrf(): string
    {
        self::iniciar();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function validarCsrf(?string $token): void
    {
        self::iniciar();
        if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
            http_response_code(419);
            exit('Sesión expirada. Recargue la página.');
        }
    }

    public static function hashActual(): string
    {
        $st = Database::get()->prepare('SELECT password_hash FROM usuarios WHERE id = ?');
        $st->execute([self::usuario()['id']]);
        return (string) $st->fetchColumn();
    }

    public static function usuarioApi(): ?array
    {
        $h = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? $_SERVER['Authorization']
            ?? '';
        if (!preg_match('/^Bearer\s+([a-f0-9]{48})$/i', $h, $m)) return null;

        $pdo = Database::get();
        $st = $pdo->prepare(
            'SELECT u.id, u.nombre, u.email, u.rol
            FROM api_tokens t JOIN usuarios u ON u.id = t.usuario_id
            WHERE t.token_hash = ? AND t.expira_en > NOW() AND u.activo = 1'
        );
        $st->execute([hash('sha256', $m[1])]);
        $u = $st->fetch();
        return $u ?: null;
    }

}
