<?php
declare(strict_types=1);

final class Auth
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'httponly' => true,
                'samesite' => 'Lax',
                'secure'   => isset($_SERVER['HTTPS']),
            ]);
            session_start();
        }
    }

    public static function usuario(): ?array
    {
        self::iniciar();
        return $_SESSION['usuario'] ?? null;
    }

    public static function exigirSesion(): void
    {
        if (!self::usuario()) {
            header('Location: login.php?volver=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
    }

    public static function exigirRol(string ...$roles): void
    {
        self::exigirSesion();
        if (!in_array(self::usuario()['rol'], $roles, true)) {
            http_response_code(403);
            require __DIR__ . '/../403.php';
            exit;
        }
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
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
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
