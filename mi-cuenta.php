<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Validador.php';
require __DIR__ . '/src/Contacto.php';
Auth::exigirSesion();

$u = Auth::usuario();
$pdo = Database::get();
$mensajes = [];
$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'perfil') {
        $nombre = trim($_POST['nombre'] ?? '');
        $v = (new Validador())->requerido('nombre', $nombre)->minimo('nombre', $nombre, 3);
        if ($v->ok()) {
            $pdo->prepare('UPDATE usuarios SET nombre = ? WHERE id = ?')->execute([$nombre, $u['id']]);
            $_SESSION['usuario']['nombre'] = $nombre;
            Contacto::auditar((int) $u['id'], 'cambio_nombre', $nombre);
            $mensajes[] = 'Nombre actualizado.';
        } else {
            $errores += $v->errores();
        }
    }

    if ($accion === 'contacto') {
        $campo = $_POST['campo'] ?? '';
        $valor = trim($_POST['valor'] ?? '');
        if ($campo === 'email') {
            $v = (new Validador())->requerido('email', $valor)->email('email', $valor);
            if ($v->ok() && Contacto::emailEnUso($valor, (int) $u['id'])) {
                $errores['email'] = 'Ese correo ya está registrado.';
            }
        } elseif ($campo === 'telefono') {
            $v = (new Validador())->requerido('telefono', $valor);
        } else {
            $errores['campo'] = 'Campo no permitido.';
        }
        if (!$errores) {
            Contacto::solicitarCambio((int) $u['id'], $campo, $valor);
            $mensajes[] = 'Te enviamos un código para confirmar el cambio.';
        }
    }

    if ($accion === 'confirmar') {
        $r = Contacto::confirmar((int) $u['id'], trim($_POST['codigo'] ?? ''));
        if ($r === true) {
            $mensajes[] = 'Cambio confirmado.';
            $st = $pdo->prepare('SELECT nombre, email, rol FROM usuarios WHERE id = ?');
            $st->execute([$u['id']]);
            $f = $st->fetch();
            $_SESSION['usuario']['email'] = $f['email'];
            $_SESSION['usuario']['nombre'] = $f['nombre'];
        } else {
            $errores['codigo'] = $r;
        }
    }

    if ($accion === 'password') {
        $actual = $_POST['actual'] ?? '';
        $nueva  = $_POST['nueva'] ?? '';
        $nueva2 = $_POST['nueva2'] ?? '';
        if (!password_verify($actual, Auth::hashActual())) {
            $errores['actual'] = 'La contraseña actual no es correcta.';
        } elseif (strlen($nueva) < 8) {
            $errores['nueva'] = 'Mínimo 8 caracteres.';
        } elseif ($nueva !== $nueva2) {
            $errores['nueva2'] = 'No coinciden.';
        } else {
            $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($nueva, PASSWORD_DEFAULT), $u['id']]);
            Contacto::auditar((int) $u['id'], 'cambio_password');
            $mensajes[] = 'Contraseña actualizada.';
        }
    }
}

$st = $pdo->prepare('SELECT nombre, email, telefono, rol, creado_en FROM usuarios WHERE id = ?');
$st->execute([$u['id']]);
$perfil = $st->fetch();
$pendiente = Contacto::pendiente((int) $u['id']);

$st = $pdo->prepare(
    'SELECT accion, detalle, creado_en FROM auditoria_cuenta
      WHERE usuario_id = ? ORDER BY id DESC LIMIT 10'
);
$st->execute([$u['id']]);
$historial = $st->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi cuenta · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="cabecera">
  <a class="marca" href="index.php">ServiBarrio</a>
  <nav class="nav-publica"><a href="logout.php">Salir</a></nav>
</header>

<main class="cuenta">
  <h1>Mi cuenta</h1>

  <?php foreach ($mensajes as $m): ?><p class="exito"><?= htmlspecialchars($m) ?></p><?php endforeach; ?>
  <?php foreach ($errores as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

  <p><?= htmlspecialchars($perfil['nombre']) ?> · <?= htmlspecialchars($perfil['email']) ?>
     · <?= htmlspecialchars($perfil['telefono']) ?> · rol <?= htmlspecialchars($perfil['rol']) ?></p>

  <section>
    <h2>Datos básicos</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="perfil">
      <label>Nombre <input name="nombre" value="<?= htmlspecialchars($perfil['nombre']) ?>" required></label>
      <button class="btn">Guardar</button>
    </form>
  </section>

  <section>
    <h2>Correo y teléfono</h2>
    <?php if ($pendiente): ?>
      <p class="aviso">Cambio pendiente de <?= htmlspecialchars($pendiente['campo']) ?> a
        <strong><?= htmlspecialchars($pendiente['valor_nuevo']) ?></strong>. Vence en 15 minutos.</p>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
        <input type="hidden" name="accion" value="confirmar">
        <label>Código de 6 dígitos <input name="codigo" inputmode="numeric" maxlength="6" required></label>
        <button class="btn">Confirmar cambio</button>
      </form>
    <?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="contacto">
      <input type="hidden" name="campo" value="email">
      <label>Nuevo correo <input type="email" name="valor" required></label>
      <button class="btn">Cambiar correo</button>
    </form>

    <form method="post">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="contacto">
      <input type="hidden" name="campo" value="telefono">
      <label>Nuevo teléfono <input name="valor" required></label>
      <button class="btn">Cambiar teléfono</button>
    </form>
  </section>

  <section>
    <h2>Contraseña</h2>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <input type="hidden" name="accion" value="password">
      <label>Actual <input type="password" name="actual" required></label>
      <label>Nueva <input type="password" name="nueva" required></label>
      <label>Repetir nueva <input type="password" name="nueva2" required></label>
      <button class="btn">Cambiar contraseña</button>
    </form>
  </section>

  <section>
    <h2>Actividad reciente</h2>
    <ul class="historial">
      <?php foreach ($historial as $h): ?>
        <li><?= htmlspecialchars($h['creado_en']) ?> · <?= htmlspecialchars($h['accion']) ?>
            <?= $h['detalle'] ? '· ' . htmlspecialchars($h['detalle']) : '' ?></li>
      <?php endforeach; ?>
    </ul>
  </section>
</main>
</body>
</html>
