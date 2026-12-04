<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Contacto.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $aid = (int) ($_POST['id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $nota = trim($_POST['nota'] ?? '');

    $st = $pdo->prepare('SELECT * FROM ascensos WHERE id = ? AND estado = ?');
    $st->execute([$aid, 'pendiente']);
    $a = $st->fetch();

    if ($a && in_array($decision, ['aprobado','rechazado'], true)) {
        $pdo->beginTransaction();
        $pdo->prepare(
            'UPDATE ascensos SET estado = ?, revisado_por = ?, revisado_en = NOW(), nota_admin = ? WHERE id = ?'
        )->execute([$decision, $u['id'], $nota, $aid]);

        if ($decision === 'aprobado') {
            $pdo->prepare('UPDATE profesionales SET nivel = ?, nivel_actualizado_en = CURDATE() WHERE id = ?')
                ->execute([(int) $a['nivel_solicitado'], (int) $a['profesional_id']]);
        }
        $pdo->commit();
        Contacto::auditar((int) $u['id'], 'ascenso_' . $decision, 'ascenso ' . $aid);
        $aviso = 'Ascenso ' . $decision . '.';
    }
}

$st = $pdo->query(
    'SELECT a.*, u.nombre, p.nivel AS nivel_actual FROM ascensos a
       JOIN profesionales p ON p.id = a.profesional_id
       JOIN usuarios u      ON u.id = p.usuario_id
      WHERE a.estado = \'pendiente\' ORDER BY a.creado_en'
);
$pendientes = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ascensos · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Ascensos pendientes</h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>

  <?php if (!$pendientes): ?>
    <p class="vacio">No hay solicitudes de ascenso pendientes.</p>
  <?php else: ?>
    <ul class="lista-ascensos">
      <?php foreach ($pendientes as $a): ?>
        <li>
          <h2><?= htmlspecialchars($a['nombre']) ?></h2>
          <p>Nivel actual <?= (int) $a['nivel_actual'] ?> → solicita <?= (int) $a['nivel_solicitado'] ?></p>
          <p><?= nl2br(htmlspecialchars($a['justificacion'])) ?></p>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <label>Nota <input name="nota" maxlength="255"></label>
            <button class="btn" name="decision" value="aprobado">Aprobar</button>
            <button class="btn secundario" name="decision" value="rechazado">Rechazar</button>
          </form>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</main>
</body>
</html>
