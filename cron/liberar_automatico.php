<?php
// Ejecutar una vez al día por CLI: php cron/liberar_automatico.php
declare(strict_types=1);

// Este script libera pagos: no debe poder ejecutarse desde el navegador.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo se ejecuta por línea de comandos.');
}

require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Pago.php';

$pdo = Database::get();
$vencidas = $pdo->query(
    'SELECT o.id FROM ordenes_pago o
      WHERE o.estado = "retenido"
        AND o.retenido_en <= DATE_SUB(NOW(), INTERVAL 7 DAY)
        AND NOT EXISTS (SELECT 1 FROM reclamos r
                         WHERE r.orden_id = o.id
                           AND r.estado IN ("abierto","en_revision"))'
)->fetchAll();

foreach ($vencidas as $o) {
    Pago::liberar((int) $o['id'], 0); // 0 = liberación automática
    echo "Liberada orden {$o['id']}\n";
}
