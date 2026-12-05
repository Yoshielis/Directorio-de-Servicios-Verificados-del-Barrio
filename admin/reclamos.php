<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Pago.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$aviso = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $rid = (int) ($_POST['id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $resolucion = trim($_POST['resolucion'] ?? '');

    $st = $pdo->prepare(
        'SELECT * FROM reclamos
          WHERE id = ? AND estado IN ("abierto","en_revision")'
    );
    $st->execute([$rid]);
    $r = $st->fetch();

    if (!$r) {
        $error = 'El reclamo no existe o ya fue cerrado.';
    } elseif ($resolucion === '') {
        $error = 'Escribe la resolución antes de guardar.';
    } else {
        try {
            // Pago::reembolsar() y Pago::liberar() abren su propia transacción;
            // MySQL no admite transacciones anidadas.
            if ($decision === 'reembolsar') {
                if (!Pago::reembolsar((int) $r['orden_id'], 'Reclamo #' . $rid . ': ' . $resolucion)) {
                    throw new RuntimeException('El pago ya no se encuentra en un estado reembolsable.');
                }
                $pdo->prepare('UPDATE reclamos SET estado = "resuelto", resolucion = ? WHERE id = ?')
                    ->execute([$resolucion, $rid]);
            } elseif ($decision === 'liberar') {
                if (!Pago::liberar((int) $r['orden_id'], (int) $u['id'])) {
                    throw new RuntimeException('El pago no está retenido o ya fue liberado.');
                }
                $pdo->prepare('UPDATE reclamos SET estado = "rechazado", resolucion = ? WHERE id = ?')
                    ->execute([$resolucion, $rid]);
            } else {
                $pdo->prepare('UPDATE reclamos SET estado = "en_revision", resolucion = ? WHERE id = ?')
                    ->execute([$resolucion, $rid]);
            }

            $aviso = 'Reclamo actualizado.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Reclamo #' . $rid . ': ' . $e->getMessage());
            $error = 'No se pudo procesar el reclamo. Intenta de nuevo.';
        }
    }
}

$st = $pdo->query(
    'SELECT r.*, u.nombre, o.referencia, o.monto, o.estado AS estado_pago
       FROM reclamos r
       JOIN usuarios u          ON u.id = r.usuario_id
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
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

  <?php if (!$reclamos): ?>
    <p class="vacio">No hay reclamos pendientes.</p>
  <?php else: ?>
    <?php foreach ($reclamos as $r): ?>
      <article class="reclamo">
        <h2>Reclamo #<?= (int) $r['id'] ?> · <?= htmlspecialchars((string) $r['nombre'], ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Orden <?= htmlspecialchars((string) ($r['referencia'] ?? 'sin orden'), ENT_QUOTES, 'UTF-8') ?> ·
           $<?= number_format((float) ($r['monto'] ?? 0), 2) ?> ·
           pago <?= htmlspecialchars((string) ($r['estado_pago'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></p>
        <p><?= nl2br(htmlspecialchars((string) $r['motivo'], ENT_QUOTES, 'UTF-8')) ?></p>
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
