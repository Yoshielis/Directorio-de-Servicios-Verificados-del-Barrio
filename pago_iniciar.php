<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Pago.php';
Auth::exigirRol('vecino');

$u = Auth::usuario();
$pdo = Database::get();
$ref = trim($_GET['orden'] ?? '');

$st = $pdo->prepare(
    'SELECT o.*, s.usuario_id FROM ordenes_pago o
       JOIN solicitudes s ON s.id = o.solicitud_id
      WHERE o.referencia = ?'
);
$st->execute([$ref]);
$o = $st->fetch();
if (!$o || (int) $o['usuario_id'] !== (int) $u['id']) {
    http_response_code(404); require __DIR__ . '/partials/404.php'; exit;
}
if ($o['estado'] !== 'pendiente') {
    header('Location: solicitud_detalle.php?id=' . (int) $o['solicitud_id']);
    exit;
}

$destino = Pago::iniciarCobro((int) $o['id']);
header('Location: ' . $destino);
exit;
