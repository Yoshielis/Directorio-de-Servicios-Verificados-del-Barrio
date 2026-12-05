<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Pago.php';
Auth::exigirRol('vecino');

$u = Auth::usuario();
$pdo = Database::get();
$ordenId = (int) ($_GET['orden'] ?? 0);

$st = $pdo->prepare(
    'SELECT o.id, o.solicitud_id, o.estado, s.usuario_id FROM ordenes_pago o
       JOIN solicitudes s ON s.id = o.solicitud_id
      WHERE o.id = ?'
);
$st->execute([$ordenId]);
$o = $st->fetch();
if (!$o || (int) $o['usuario_id'] !== (int) $u['id']) {
    http_response_code(404); require __DIR__ . '/partials/404.php'; exit;
}

$sc = $pdo->prepare(
    'SELECT COUNT(*) FROM reclamos WHERE orden_id = ? AND estado IN ("abierto","en_revision")'
);
$sc->execute([$ordenId]);
$reclamosAbiertos = (int) $sc->fetchColumn();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    if ($reclamosAbiertos > 0) {
        $error = 'Tienes un reclamo abierto: el pago no se puede liberar hasta que un administrador lo resuelva.';
    } else {
        Pago::liberar($ordenId, (int) $u['id']);
        header('Location: solicitud_detalle.php?id=' . (int) $o['solicitud_id'] . '&liberado=1');
        exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Liberar pago · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth">
<main class="caja-auth">
  <h1>Confirmar liberación del pago</h1>
  <p>Al liberar el pago confirmas que el trabajo se realizó correctamente. Esta acción no se puede deshacer.</p>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <?php if ($reclamosAbiertos > 0): ?>
    <p class="aviso">Hay un reclamo abierto sobre esta orden.</p>
  <?php elseif ($o['estado'] !== 'retenido'): ?>
    <p class="aviso">Este pago ya no está retenido.</p>
  <?php else: ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <button class="btn">Sí, liberar el pago</button>
  </form>
  <?php endif; ?>
  <a class="btn secundario" href="solicitud_detalle.php?id=<?= (int) $o['solicitud_id'] ?>">Volver</a>
</main>
</body>
</html>
