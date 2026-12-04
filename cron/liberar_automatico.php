<?php
//ejecutar una vez al día
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Pago.php';

$pdo = Database::get();
$vencidas = $pdo->query(
    'SELECT id FROM ordenes_pago
      WHERE estado = \'retenido\'
        AND retenido_en <= DATE_SUB(NOW(), INTERVAL 7 DAY)'
)->fetchAll();

foreach ($vencidas as $o) {
    Pago::liberar((int) $o['id'], 0); // 0 = liberación automática
    echo "Liberada orden {$o['id']}\n";
}
