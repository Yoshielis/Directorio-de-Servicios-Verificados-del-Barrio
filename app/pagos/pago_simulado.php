<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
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
    http_response_code(404); require __DIR__ . '/../../resources/partials/404.php'; exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $resultado = $_POST['resultado'] ?? 'aprobado';

    if ($resultado === 'aprobado' && $o['estado'] === 'pendiente') {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE ordenes_pago SET estado = ?, retenido_en = NOW() WHERE id = ?')
                ->execute(['retenido', $o['id']]);
            $pdo->prepare('INSERT INTO movimientos_pago (orden_id, tipo, monto, nota) VALUES (?, ?, ?, ?)')
                ->execute([$o['id'], 'retencion', $o['monto'], 'Simulación de pasarela aprobada']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        header('Location: ' . u('app/solicitudes/solicitud_detalle.php') . '?id=' . (int) $o['solicitud_id'] . '&pago=ok');
    } else {
        $pdo->prepare('UPDATE ordenes_pago SET estado = ? WHERE id = ?')->execute(['cancelado', $o['id']]);
        header('Location: ' . u('app/solicitudes/solicitud_detalle.php') . '?id=' . (int) $o['solicitud_id'] . '&pago=fallido');
    }
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pago · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body class="auth">
<main class="caja-auth">
  <h1>Pago en modo prueba</h1>
  <p>Orden <strong><?= htmlspecialchars($o['referencia']) ?></strong></p>
  <p>Monto: <strong>$<?= number_format((float) $o['monto'], 2) ?></strong> ·
     Comisión: $<?= number_format((float) $o['comision'], 2) ?></p>
  <p class="nota">Esta pantalla simula la pasarela. No se cobra dinero real.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <button class="btn" name="resultado" value="aprobado">Simular pago aprobado</button>
    <button class="btn secundario" name="resultado" value="rechazado">Simular pago rechazado</button>
  </form>
</main>
</body>
</html>
