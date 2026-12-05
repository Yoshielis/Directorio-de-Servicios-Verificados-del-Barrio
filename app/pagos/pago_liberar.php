<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::exigirRol('vecino');

$u = Auth::usuario();
$pdo = Database::get();
$ordenId = (int) ($_GET['orden'] ?? 0);

$st = $pdo->prepare(
    'SELECT o.id, o.solicitud_id, s.usuario_id FROM ordenes_pago o
       JOIN solicitudes s ON s.id = o.solicitud_id
      WHERE o.id = ?'
);
$st->execute([$ordenId]);
$o = $st->fetch();
if (!$o || (int) $o['usuario_id'] !== (int) $u['id']) {
    http_response_code(404); require __DIR__ . '/../../resources/partials/404.php'; exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    Pago::liberar($ordenId, (int) $u['id']);
    header('Location: ' . u('app/solicitudes/solicitud_detalle.php') . '?id=' . (int) $o['solicitud_id'] . '&liberado=1');
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Liberar pago · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body class="auth">
<main class="caja-auth">
  <h1>Confirmar liberación del pago</h1>
  <p>Al liberar el pago confirmas que el trabajo se realizó correctamente. Esta acción no se puede deshacer.</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <button class="btn">Sí, liberar el pago</button>
    <a class="btn secundario" href="<?= u('app/solicitudes/solicitud_detalle.php') ?>?id=<?= (int) $o['solicitud_id'] ?>">Volver</a>
  </form>
</main>
</body>
</html>
