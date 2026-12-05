<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
Auth::exigirRol('vecino');

$u = Auth::usuario();
$pdo = Database::get();

$st = $pdo->prepare(
    'SELECT s.*, u.nombre AS profesional, o.referencia, o.estado AS estado_pago
       FROM solicitudes s
       JOIN profesionales p ON p.id = s.profesional_id
       JOIN usuarios u      ON u.id = p.usuario_id
       LEFT JOIN ordenes_pago o
              ON o.id = (SELECT MAX(o2.id) FROM ordenes_pago o2 WHERE o2.solicitud_id = s.id)
      WHERE s.usuario_id = ?
      ORDER BY s.creado_en DESC'
);
$st->execute([$u['id']]);
$solicitudes = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mis solicitudes · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/nav_vecino.php'; ?>
<main class="panel">
  <h1>Mis solicitudes</h1>
  <?php if (!$solicitudes): ?>
    <p class="vacio">Aún no has hecho solicitudes. <a href="index.php">Busca un profesional</a>.</p>
  <?php else: ?>
    <table class="tabla">
      <thead><tr><th>Profesional</th><th>Descripción</th><th>Estado</th><th>Pago</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($solicitudes as $s): ?>
        <tr>
          <td><?= htmlspecialchars($s['profesional']) ?></td>
          <td><?= htmlspecialchars(mb_strimwidth($s['descripcion'], 0, 60, '…')) ?></td>
          <td><span class="estado estado-<?= $s['estado'] ?>"><?= $s['estado'] ?></span></td>
          <td><?= $s['estado_pago'] ? htmlspecialchars($s['estado_pago']) : '—' ?></td>
          <td><a href="solicitud_detalle.php?id=<?= (int) $s['id'] ?>">Ver</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>
</body>
</html>
