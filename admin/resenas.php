<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Contacto.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$aviso = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $rid = (int) ($_POST['id'] ?? 0);
    $estado = $_POST['estado'] ?? '';

    if (!in_array($estado, ['publicada', 'oculta'], true)) {
        $error = 'Acción no válida.';
    } else {
        $st = $pdo->prepare('SELECT id FROM resenas WHERE id = ?');
        $st->execute([$rid]);
        if (!$st->fetch()) {
            $error = 'La reseña no existe.';
        } else {
            $pdo->prepare('UPDATE resenas SET estado = ? WHERE id = ?')->execute([$estado, $rid]);
            Contacto::auditar((int) $u['id'], 'resena_' . $estado, 'resena ' . $rid);
            $aviso = $estado === 'publicada' ? 'Reseña publicada.' : 'Reseña ocultada.';
        }
    }
}

$st = $pdo->query(
    'SELECT r.id, r.calificacion, r.comentario, r.estado, r.imagen, r.creado_en,
            v.nombre AS autor, pu.nombre AS profesional, s.id AS solicitud_id
       FROM resenas r
       JOIN solicitudes s   ON s.id = r.solicitud_id
       JOIN usuarios v      ON v.id = s.usuario_id
       JOIN profesionales p ON p.id = r.profesional_id
       JOIN usuarios pu     ON pu.id = p.usuario_id
      ORDER BY (r.estado = "pendiente") DESC, r.creado_en DESC
      LIMIT 100'
);
$resenas = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reseñas · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Reseñas</h1>
  <p class="nota">Las reseñas nuevas quedan pendientes hasta que las publiques.</p>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

  <?php if (!$resenas): ?>
    <p class="vacio">Todavía no hay reseñas.</p>
  <?php else: ?>
    <table class="tabla">
      <thead>
        <tr>
          <th>Autor</th><th>Profesional</th><th>Calificación</th>
          <th>Comentario</th><th>Estado</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($resenas as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['autor']) ?></td>
          <td><?= htmlspecialchars($r['profesional']) ?></td>
          <td><?= str_repeat('★', (int) $r['calificacion']) ?></td>
          <td><?= htmlspecialchars(mb_strimwidth((string) $r['comentario'], 0, 70, '…')) ?></td>
          <td><span class="estado estado-<?= htmlspecialchars($r['estado']) ?>"><?= htmlspecialchars($r['estado']) ?></span></td>
          <td>
            <form method="post" class="inline">
              <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
              <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
              <?php if ($r['estado'] === 'publicada'): ?>
                <button class="btn mini" name="estado" value="oculta">Ocultar</button>
              <?php else: ?>
                <button class="btn mini" name="estado" value="publicada">Publicar</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</main>
</body>
</html>
