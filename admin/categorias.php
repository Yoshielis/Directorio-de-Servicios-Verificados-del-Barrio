<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Validador.php';
Auth::exigirRol('admin');

$pdo = Database::get();
$errores = [];
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $v = (new Validador())->requerido('nombre', $nombre)->minimo('nombre', $nombre, 3)
            ->maximo('nombre', $nombre, 80);
        $errores += $v->errores();
        if (!$errores) {
            try {
                $pdo->prepare('INSERT INTO categorias (nombre) VALUES (?)')->execute([$nombre]);
                $aviso = 'Categoría creada.';
            } catch (PDOException $e) {
                $errores['nombre'] = 'Esa categoría ya existe.';
            }
        }
    }

    if ($accion === 'alternar') {
        $cid = (int) ($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE categorias SET activa = 1 - activa WHERE id = ?')->execute([$cid]);
        $aviso = 'Estado de la categoría actualizado.';
    }
}

$categorias = $pdo->query(
    'SELECT c.*, (SELECT COUNT(*) FROM profesionales p WHERE p.categoria_id = c.id) AS total
       FROM categorias c ORDER BY c.nombre'
)->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Categorías · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Categorías</h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>
  <?php foreach ($errores as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

  <table class="tabla">
    <thead><tr><th>Nombre</th><th>Profesionales</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($categorias as $c): ?>
      <tr>
        <td><?= htmlspecialchars($c['nombre']) ?></td>
        <td><?= (int) $c['total'] ?></td>
        <td><?= $c['activa'] ? 'Activa' : 'Inactiva' ?></td>
        <td>
          <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
            <button class="btn mini" name="accion" value="alternar">
              <?= $c['activa'] ? 'Desactivar' : 'Activar' ?>
            </button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <input type="hidden" name="accion" value="crear">
    <label>Nueva categoría <input name="nombre" required></label>
    <button class="btn">Crear</button>
  </form>
</main>
</body>
</html>
