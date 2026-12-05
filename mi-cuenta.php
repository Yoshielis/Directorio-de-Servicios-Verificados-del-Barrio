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
$codigoDemo = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'perfil') {
        $nombre = trim($_POST['nombre'] ?? '');
        $v = (new Validador())->requerido('nombre', $nombre)->minimo('nombre', $nombre, 3)
            ->maximo('nombre', $nombre, 120);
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
            $valor = strtolower($valor);
            $v = (new Validador())->requerido('email', $valor)
                ->emailPermitido('email', $valor)
                ->maximo('email', $valor, 150);
            $errores += $v->errores();
            if (!$errores && Contacto::emailEnUso($valor, (int) $u['id'])) {
                $errores['email'] = 'Ese correo ya está registrado.';
            }
        } elseif ($campo === 'telefono') {
            $v = (new Validador())->requerido('telefono', $valor)
                ->telefono('telefono', $valor)
                ->maximo('telefono', $valor, 25);
            $errores += $v->errores();
            if (!$errores) {
                $valor = Validador::normalizarTelefono($valor);
            }
        } else {
            $errores['campo'] = 'Campo no permitido.';
        }
        if (!$errores) {
            $codigoDemo = Contacto::solicitarCambio((int) $u['id'], $campo, $valor);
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
        } elseif (strlen($nueva) > 72) {
            $errores['nueva'] = 'La contraseña no puede superar 72 caracteres.';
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

  <section class="perfil-cabecera">
    <div class="avatar" aria-hidden="true">
      <?= htmlspecialchars(mb_strtoupper(mb_substr($perfil['nombre'], 0, 1))) ?>
    </div>
    <div class="perfil-datos">
      <h1><?= htmlspecialchars($perfil['nombre']) ?></h1>
      <p class="perfil-meta">
        <?= htmlspecialchars($perfil['email']) ?> ·
        <?= htmlspecialchars($perfil['telefono']) ?>
      </p>
      <span class="chip chip-<?= htmlspecialchars($perfil['rol']) ?>">
        <?= htmlspecialchars(ucfirst($perfil['rol'])) ?>
      </span>
      <span class="perfil-desde">
        Miembro desde <?= htmlspecialchars(date('d/m/Y', strtotime($perfil['creado_en']))) ?>
      </span>
    </div>
  </section>

  <?php if ($mensajes): ?>
    <div class="alertas">
      <?php foreach ($mensajes as $m): ?>
        <p class="exito"><?= htmlspecialchars($m) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($codigoDemo !== null): ?>
    <div class="alertas">
      <p class="aviso">
        Modo de prueba (no hay correo/SMS configurado): tu código es
        <strong><?= htmlspecialchars($codigoDemo) ?></strong>.
      </p>
    </div>
  <?php endif; ?>

  <?php if ($errores): ?>
    <div class="alertas">
      <?php foreach ($errores as $campo => $e): ?>
        <p class="error"><?= htmlspecialchars($e) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="cuenta-grid">

    <section class="tarjeta">
      <h2>Datos básicos</h2>
      <p class="tarjeta-nota">Es el nombre que ven los vecinos en tu perfil.</p>
      <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
        <input type="hidden" name="accion" value="perfil">
        <label>
          <span>Nombre completo</span>
          <input name="nombre" value="<?= htmlspecialchars($perfil['nombre']) ?>"
                 minlength="3" maxlength="120" required>
        </label>
        <button class="btn">Guardar cambios</button>
      </form>
    </section>

    <section class="tarjeta">
      <h2>Contraseña</h2>
      <p class="tarjeta-nota">Mínimo 8 caracteres. Se guarda cifrada.</p>
      <form method="post" class="formulario">
        <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
        <input type="hidden" name="accion" value="password">
        <label>
          <span>Contraseña actual</span>
          <input type="password" name="actual" maxlength="72" autocomplete="current-password" required>
        </label>
        <label>
          <span>Nueva contraseña</span>
          <input type="password" name="nueva" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <label>
          <span>Repetir nueva</span>
          <input type="password" name="nueva2" minlength="8" maxlength="72" autocomplete="new-password" required>
        </label>
        <button class="btn">Cambiar contraseña</button>
      </form>
    </section>

    <section class="tarjeta tarjeta-ancha">
      <h2>Correo y teléfono</h2>
      <p class="tarjeta-nota">
        Por seguridad, cada cambio se confirma con un código de 6 dígitos que vence en 15 minutos.
      </p>

      <?php if ($pendiente): ?>
        <div class="aviso-pendiente">
          <p>
            Cambio pendiente de <strong><?= htmlspecialchars($pendiente['campo']) ?></strong> a
            <strong><?= htmlspecialchars($pendiente['valor_nuevo']) ?></strong>.
          </p>
          <form method="post" class="formulario formulario-inline">
            <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
            <input type="hidden" name="accion" value="confirmar">
            <label>
              <span>Código recibido</span>
              <input name="codigo" inputmode="numeric" maxlength="6" placeholder="000000"
                     class="input-codigo" required>
            </label>
            <button class="btn">Confirmar cambio</button>
          </form>
        </div>
      <?php endif; ?>

      <div class="contacto-grid">
        <form method="post" class="formulario">
          <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
          <input type="hidden" name="accion" value="contacto">
          <input type="hidden" name="campo" value="email">
          <label>
            <span>Nuevo correo</span>
            <input type="email" name="valor" placeholder="tucorreo@gmail.com" maxlength="150" required>
            <small class="nota">Solo <?= htmlspecialchars(Validador::listaDominios()) ?>.</small>
          </label>
          <button class="btn secundario">Cambiar correo</button>
        </form>

        <form method="post" class="formulario">
          <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
          <input type="hidden" name="accion" value="contacto">
          <input type="hidden" name="campo" value="telefono">
          <label>
            <span>Nuevo teléfono</span>
            <input name="valor" type="tel" placeholder="6123-4567" maxlength="25" required>
          </label>
          <button class="btn secundario">Cambiar teléfono</button>
        </form>
      </div>
    </section>

    <section class="tarjeta tarjeta-ancha">
      <h2>Actividad reciente</h2>
      <?php if (!$historial): ?>
        <p class="vacio">Todavía no hay movimientos en tu cuenta.</p>
      <?php else: ?>
        <ul class="historial">
          <?php foreach ($historial as $h): ?>
            <li>
              <span class="historial-punto" aria-hidden="true"></span>
              <div>
                <strong><?= htmlspecialchars(str_replace('_', ' ', $h['accion'])) ?></strong>
                <?php if ($h['detalle']): ?>
                  <span class="historial-detalle"><?= htmlspecialchars($h['detalle']) ?></span>
                <?php endif; ?>
                <time><?= htmlspecialchars(date('d/m/Y · H:i', strtotime($h['creado_en']))) ?></time>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

  </div>
</main>
</body>
</html>
