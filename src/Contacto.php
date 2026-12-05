<?php
declare(strict_types=1);

final class Contacto
{
    /** Devuelve el código generado para poder mostrarlo en entornos sin correo/SMS. */
    public static function solicitarCambio(int $uid, string $campo, string $valor): string
    {
        $pdo = Database::get();
        $codigo = (string) random_int(100000, 999999);
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE cambios_contacto SET usado = 1 WHERE usuario_id = ? AND campo = ? AND usado = 0')
                ->execute([$uid, $campo]);

            $pdo->prepare(
                'INSERT INTO cambios_contacto (usuario_id, campo, valor_nuevo, codigo_hash, expira_en)
                 VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))'
            )->execute([$uid, $campo, $valor, hash('sha256', $codigo)]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        // No se registra el código temporal ni datos sensibles en logs.
        self::auditar($uid, 'solicitud_cambio_' . $campo, null);

        return $codigo;
    }

    public static function confirmar(int $uid, string $codigo): true|string
    {
        $pdo = Database::get();
        $st = $pdo->prepare(
            'SELECT id, campo, valor_nuevo, codigo_hash FROM cambios_contacto
              WHERE usuario_id = ? AND usado = 0 AND expira_en > NOW()
              ORDER BY id DESC LIMIT 1'
        );
        $st->execute([$uid]);
        $c = $st->fetch();
        if (!$c) return 'No hay un cambio pendiente o el código venció.';
        if (!hash_equals((string) $c['codigo_hash'], hash('sha256', $codigo))) return 'El código no es correcto.';

        $columna = $c['campo'] === 'email' ? 'email' : 'telefono';

        // El correo pudo ser tomado por otra cuenta después de pedir el cambio.
        if ($columna === 'email' && self::emailEnUso((string) $c['valor_nuevo'], $uid)) {
            $pdo->prepare('UPDATE cambios_contacto SET usado = 1 WHERE id = ?')->execute([$c['id']]);
            return 'Ese correo ya está en uso por otra cuenta. Inicia un cambio con otro correo.';
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE usuarios SET {$columna} = ? WHERE id = ?")->execute([$c['valor_nuevo'], $uid]);
            if ($columna === 'email') {
                $pdo->prepare('UPDATE usuarios SET email_confirmado = 1 WHERE id = ?')->execute([$uid]);
            }
            $pdo->prepare('UPDATE cambios_contacto SET usado = 1 WHERE id = ?')->execute([$c['id']]);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return 'Ese correo ya está en uso por otra cuenta. Inicia un cambio con otro correo.';
            }
            throw $e;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        self::auditar($uid, 'confirmacion_cambio_' . $columna);
        return true;
    }

    public static function pendiente(int $uid): ?array
    {
        $st = Database::get()->prepare(
            'SELECT campo, valor_nuevo FROM cambios_contacto
              WHERE usuario_id = ? AND usado = 0 AND expira_en > NOW()
              ORDER BY id DESC LIMIT 1'
        );
        $st->execute([$uid]);
        return $st->fetch() ?: null;
    }

    public static function emailEnUso(string $email, int $exceptoUid): bool
    {
        $st = Database::get()->prepare('SELECT id FROM usuarios WHERE LOWER(email) = LOWER(?) AND id <> ?');
        $st->execute([$email, $exceptoUid]);
        return (bool) $st->fetch();
    }

    public static function auditar(int $uid, string $accion, ?string $detalle = null): void
    {
        Database::get()->prepare(
            'INSERT INTO auditoria_cuenta (usuario_id, accion, detalle, ip) VALUES (?, ?, ?, ?)'
        )->execute([$uid, $accion, $detalle, $_SERVER['REMOTE_ADDR'] ?? null]);
    }
}
