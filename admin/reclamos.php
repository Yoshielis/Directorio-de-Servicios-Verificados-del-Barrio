<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Pago.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $rid = (int) ($_POST['id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $resolucion = trim($_POST['resolucion'] ?? '');

    $st = $pdo->prepare('SELECT * FROM reclamos WHERE id = ? AND estado IN ("abierto","en_revision")');
    $st->execute([$rid]);
    $r = $st->fetch();

    if ($r && $resolucion !== '') {
        $pdo->beginTransaction();
        if ($decision === 'reembolsar') {
            Pago::reembolsar((int) $r['orden_id'], 'Reclamo #' . $rid . ': ' . $resolucion);
            $pdo->prepare('UPDATE reclamos SET estado = "resuelto", resolucion = ? WHERE id = ?')
                ->execute([$resolucion, $rid]);
        } elseif ($decision === 'liberar') {
            Pago::liberar((int) $r['orden_id'], (int) $u['id']);
            $pdo->prepare('UPDATE reclamos SET estado = "rechazado", resolucion = ? WHERE id = ?')
                ->execute([$resolucion, $rid]);
        } else {
            $pdo->prepare('UPDATE reclamos SET estado = "en_revision", resolucion = ? WHERE id = ?')
                ->execute([$resolucion, $rid]);
        }
        $pdo->commit();
        $aviso = 'Reclamo actualizado.';
    }
}

$st = $pdo->query(
    'SELECT r.*, u.nombre, o.referencia, o.monto, o.estado AS estado_pago
       FROM reclamos r
       JOIN usuarios u     ON u.id = r.usuario_id
       LEFT JOIN ordenes_pago o ON o.id = r.orden_id
      WHERE r.estado IN ("abierto","en_revision")
      ORDER BY r.creado_en'
);
$reclamos = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reclamos · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Reclamos abiertos</h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>

  <?php if (!$reclamos): ?>
    <p class="vacio">No hay reclamos pendientes.</p>
  <?php else: ?>
    <?php foreach ($reclamos as $r): ?>
      <article class="reclamo">
        <h2>Reclamo #<?= (int) $r['id'] ?> · <?= htmlspecialchars($r['nombre']) ?></h2>
        <p>Orden <?= htmlspecialchars((string) $r['referencia']) ?> ·
           $<?= number_format((float) $r['monto'], 2) ?> · pago <?= htmlspecialchars((string) $r['estado_pago']) ?></p>
        <p><?= nl2br(htmlspecialchars($r['motivo'])) ?></p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <label>Resolución <textarea name="resolucion" rows="3" required></textarea></label>
          <button class="btn" name="decision" value="reembolsar">Reembolsar al vecino</button>
          <button class="btn" name="decision" value="liberar">Liberar pago al profesional</button>
          <button class="btn secundario" name="decision" value="revision">Marcar en revisión</button>
        </form>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</main>
</body>
</html>
