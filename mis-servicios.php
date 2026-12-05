<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Validador.php';
Auth::exigirRol('profesional');

$u = Auth::usuario();
$pdo = Database::get();
$st = $pdo->prepare('SELECT id FROM profesionales WHERE usuario_id = ?');
$st->execute([$u['id']]);
$profId = (int) $st->fetchColumn();
if (!$profId) { header('Location: perfil_publicar.php'); exit; }

$errores = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $titulo = trim($_POST['titulo'] ?? '');
        $desc   = trim($_POST['descripcion'] ?? '');
        $precio = $_POST['precio'] ?? '';
        $v = (new Validador())->requerido('titulo', $titulo)->minimo('titulo', $titulo, 5)
            ->maximo('titulo', $titulo, 120);
        if (!is_numeric($precio) || (float) $precio < 0 || (float) $precio > 99999999.99) {
            $errores['precio'] = 'Precio inválido.';
        }
        $errores += $v->errores();
        if (!$errores) {
            $pdo->prepare('INSERT INTO servicios (profesional_id, titulo, descripcion, precio) VALUES (?,?,?,?)')
                ->execute([$profId, $titulo, $desc, (float) $precio]);
        }
    }

    if ($accion === 'desactivar') {
        $sid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE servicios SET activo = 0 WHERE id = ? AND profesional_id = ?')
            ->execute([$sid, $profId]);
    }

    if ($accion === 'reactivar') {
        $sid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE servicios SET activo = 1 WHERE id = ? AND profesional_id = ?')
            ->execute([$sid, $profId]);
    }
}

$st = $pdo->prepare('SELECT * FROM servicios WHERE profesional_id = ? ORDER BY activo DESC, id DESC');
$st->execute([$profId]);
$servicios = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mis servicios · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/nav_profesional.php'; ?>
<main class="panel">
  <h1>Mis servicios</h1>
  <?php foreach ($errores as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

  <table class="tabla">
    <thead><tr><th>Título</th><th>Precio</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($servicios as $s): ?>
      <tr>
        <td><?= htmlspecialchars($s['titulo']) ?></td>
        <td>$<?= number_format((float) $s['precio'], 2) ?></td>
        <td><?= $s['activo'] ? 'Activo' : 'Desactivado' ?></td>
        <td>
          <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
            <button class="btn mini" name="accion" value="<?= $s['activo'] ? 'desactivar' : 'reactivar' ?>">
              <?= $s['activo'] ? 'Desactivar' : 'Reactivar' ?>
            </button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <section>
    <h2>Agregar servicio</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="crear">
      <label>Título <input name="titulo" required></label>
      <label>Descripción <textarea name="descripcion" rows="3"></textarea></label>
      <label>Precio (USD) <input name="precio" inputmode="decimal" value="0.00" required></label>
      <button class="btn">Agregar</button>
    </form>
  </section>
</main>
</body>
</html>
