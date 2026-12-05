<?php
declare(strict_types=1);

final class Pago
{
    public static function crearOrden(int $solicitudId, float $monto, string $metodo): array
    {
        $pdo = Database::get();
        $comision = $metodo === 'efectivo' ? 0.00 : round($monto * 0.05, 2);
        $ref = strtoupper(bin2hex(random_bytes(6)));

        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO ordenes_pago (solicitud_id, referencia, monto, comision, metodo, estado)
                 VALUES (?, ?, ?, ?, ?, "pendiente")'
            )->execute([$solicitudId, $ref, $monto, $comision, $metodo]);

            $id = (int) $pdo->lastInsertId();
            self::movimiento($id, 'cargo', $monto, 'Orden creada');
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return ['id' => $id, 'referencia' => $ref, 'monto' => $monto,
                'comision' => $comision, 'metodo' => $metodo];
    }

    public static function iniciarCobro(int $ordenId): string
    {
        $pdo = Database::get();
        $st = $pdo->prepare('SELECT * FROM ordenes_pago WHERE id = ?');
        $st->execute([$ordenId]);
        $o = $st->fetch();
        if (!$o) throw new RuntimeException('Orden inexistente.');
        if ($o['metodo'] === 'efectivo') {
            // Sin pasarela: el efectivo se acuerda directamente y queda
            // retenido hasta que el vecino confirme el trabajo realizado.
            $pdo->beginTransaction();
            try {
                $upd = $pdo->prepare(
                    'UPDATE ordenes_pago SET estado = "retenido", retenido_en = NOW()
                      WHERE id = ? AND estado = "pendiente"'
                );
                $upd->execute([$ordenId]);
                if ($upd->rowCount() > 0) {
                    self::movimiento($ordenId, 'retencion', (float) $o['monto'], 'Pago en efectivo acordado');
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            return 'solicitud_detalle.php?id=' . (int) $o['solicitud_id'] . '&pago=efectivo';
        }

        $pdo->prepare('UPDATE ordenes_pago SET pasarela = ?, pasarela_id = ? WHERE id = ?')
            ->execute(['sandbox', 'sbx_' . $o['referencia'], $ordenId]);

        return 'pago_simulado.php?orden=' . urlencode($o['referencia']);
    }

    public static function liberar(int $ordenId, int $quienLibera): bool
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM ordenes_pago WHERE id = ? FOR UPDATE');
            $st->execute([$ordenId]);
            $o = $st->fetch();
            if (!$o || $o['estado'] !== 'retenido') { $pdo->rollBack(); return false; }

            $pdo->prepare('UPDATE ordenes_pago SET estado = "liberado", liberado_en = NOW() WHERE id = ?')
                ->execute([$ordenId]);
            self::movimiento($ordenId, 'liberacion', (float) $o['monto'], 'Confirmado por usuario ' . $quienLibera);
            if ((float) $o['comision'] > 0) {
                self::movimiento($ordenId, 'comision', (float) $o['comision'], 'Comisión de plataforma');
            }
            $pdo->prepare('UPDATE solicitudes SET estado = "completada" WHERE id = ?')
                ->execute([$o['solicitud_id']]);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function reembolsar(int $ordenId, string $motivo): bool
    {
        $pdo = Database::get();
        $pdo->beginTransaction();
        try {
            $st = $pdo->prepare('SELECT * FROM ordenes_pago WHERE id = ? FOR UPDATE');
            $st->execute([$ordenId]);
            $o = $st->fetch();
            if (!$o || !in_array($o['estado'], ['retenido', 'liberado'], true)) { $pdo->rollBack(); return false; }

            $pdo->prepare('UPDATE ordenes_pago SET estado = "reembolsado" WHERE id = ?')->execute([$ordenId]);
            self::movimiento($ordenId, 'reembolso', (float) $o['monto'], $motivo);
            $pdo->prepare('UPDATE solicitudes SET estado = "cancelada" WHERE id = ?')
                ->execute([$o['solicitud_id']]);
            $pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function movimiento(int $ordenId, string $tipo, float $monto, string $nota): void
    {
        Database::get()->prepare(
            'INSERT INTO movimientos_pago (orden_id, tipo, monto, nota) VALUES (?, ?, ?, ?)'
        )->execute([$ordenId, $tipo, $monto, $nota]);
    }
}
