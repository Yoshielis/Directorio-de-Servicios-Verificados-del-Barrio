<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Validador.php';
Auth::exigirSesion();

$u = Auth::usuario();
$pdo = Database::get();
$sid = (int) ($_GET['solicitud'] ?? $_POST['solicitud'] ?? 0);

$st = $pdo->prepare(
    'SELECT s.id, s.usuario_id, o.id AS orden_id FROM solicitudes s
       LEFT JOIN ordenes_pago o ON o.solicitud_id = s.id
      WHERE s.id = ?'
);
$st->execute([$sid]);
$s = $st->fetch();
if (!$s || ((int) $s['usuario_id'] !== (int) $u['id'] && $u['rol'] !== 'admin')) {
    http_response_code(403); require __DIR__ . '/partials/403.php'; exit;
}

$errores = [];
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $motivo = trim($_POST['motivo'] ?? '');
    $v = (new Validador())->requerido('motivo', $motivo)->minimo('motivo', $motivo, 30);
    $errores += $v->errores();

    if (!$errores) {
        $pdo->prepare('INSERT INTO reclamos (orden_id, usuario_id, motivo) VALUES (?,?,?)')
            ->execute([(int) $s['orden_id'], $u['id'], $motivo]);
        $aviso = 'Reclamo registrado. Un administrador lo revisará antes de liberar el pago.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Abrir reclamo · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<main class="panel">
  <h1>Abrir reclamo · Solicitud #<?= $sid ?></h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>
  <?php foreach ($errores as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <input type="hidden" name="solicitud" value="<?= $sid ?>">
    <label>Explica qué ocurrió
      <textarea name="motivo" rows="6" required></textarea>
    </label>
    <button class="btn">Enviar reclamo</button>
  </form>
</main>
</body>
</html>
