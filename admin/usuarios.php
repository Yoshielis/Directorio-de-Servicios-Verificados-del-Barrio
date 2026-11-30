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
    $uid = (int) ($_POST['id'] ?? 0);
    $accion = $_POST['accion'] ?? '';
    if ($uid && $uid !== (int) $u['id']) {
        if ($accion === 'desactivar') {
            $pdo->prepare('UPDATE usuarios SET activo = 0 WHERE id = ?')->execute([$uid]);
            Contacto::auditar($uid, 'desactivado_por_admin', 'admin ' . $u['id']);
            $aviso = 'Usuario desactivado.';
        } elseif ($accion === 'reactivar') {
            $pdo->prepare('UPDATE usuarios SET activo = 1 WHERE id = ?')->execute([$uid]);
            Contacto::auditar($uid, 'reactivado_por_admin', 'admin ' . $u['id']);
            $aviso = 'Usuario reactivado.';
        }
    } else {
        $aviso = 'No puedes desactivar tu propia cuenta.';
    }
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT id, nombre, email, telefono, rol, email_confirmado, activo, creado_en FROM usuarios';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE nombre LIKE ? OR email LIKE ?';
    $params = ["%$q%", "%$q%"];
}
$sql .= ' ORDER BY id DESC LIMIT 200';
$st = $pdo->prepare($sql);
$st->execute($params);
$usuarios = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Usuarios · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Usuarios</h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>

  <form method="get" class="buscador">
    <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Nombre o correo">
    <button class="btn">Buscar</button>
  </form>

  <table class="tabla">
    <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Confirmado</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($usuarios as $x): ?>
      <tr>
        <td><?= htmlspecialchars($x['nombre']) ?></td>
        <td><?= htmlspecialchars($x['email']) ?></td>
        <td><?= htmlspecialchars($x['rol']) ?></td>
        <td><?= $x['email_confirmado'] ? 'Sí' : 'No' ?></td>
        <td><?= $x['activo'] ? 'Activo' : 'Inactivo' ?></td>
        <td>
          <form method="post" class="inline">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
            <button class="btn mini" name="accion" value="<?= $x['activo'] ? 'desactivar' : 'reactivar' ?>">
              <?= $x['activo'] ? 'Desactivar' : 'Reactivar' ?>
            </button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</main>
</body>
</html>
