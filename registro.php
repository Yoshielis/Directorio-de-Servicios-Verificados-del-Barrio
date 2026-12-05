<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Validador.php';
Auth::iniciar();

$errores = [];
$datos = ['nombre'=>'','email'=>'','telefono'=>'','rol'=>'vecino'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $datos = [
        'nombre'   => trim($_POST['nombre'] ?? ''),
        'email'    => strtolower(trim($_POST['email'] ?? '')),
        'telefono' => trim($_POST['telefono'] ?? ''),
        'rol'      => $_POST['rol'] ?? 'vecino',
    ];
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    $mayor = isset($_POST['mayor_de_edad']);
    $terminos = isset($_POST['terminos']);

    $v = (new Validador())
        ->requerido('nombre', $datos['nombre'])->minimo('nombre', $datos['nombre'], 3)
        ->maximo('nombre', $datos['nombre'], 120)
        ->requerido('email', $datos['email'])
        ->emailPermitido('email', $datos['email'])
        ->maximo('email', $datos['email'], 150)
        ->requerido('telefono', $datos['telefono'])
        ->telefono('telefono', $datos['telefono'])
        ->maximo('telefono', $datos['telefono'], 25)
        ->enLista('rol', $datos['rol'], ['vecino','profesional']);

    if (strlen($pass) < 8) $errores['password'] = 'Mínimo 8 caracteres.';
    if (strlen($pass) > 72) $errores['password'] = 'La contraseña no puede superar 72 caracteres.';
    if ($pass !== $pass2)  $errores['password2'] = 'Las contraseñas no coinciden.';
    if (!$mayor)    $errores['mayor_de_edad'] = 'Debes confirmar que eres mayor de edad.';
    if (!$terminos) $errores['terminos'] = 'Debes aceptar los términos.';

    $errores += $v->errores();

    if (!$errores) {
        $datos['telefono'] = Validador::normalizarTelefono($datos['telefono']);
        $pdo = Database::get();
        $st = $pdo->prepare('SELECT id FROM usuarios WHERE LOWER(email) = ?');
        $st->execute([$datos['email']]);
        if ($st->fetch()) {
            $errores['email'] = 'Ese correo ya está registrado.';
        } else {
            $token = bin2hex(random_bytes(32));
            try {
                $pdo->prepare(
                    'INSERT INTO usuarios (nombre,email,telefono,password_hash,rol,email_confirmado,
                                           token_confirmacion,acepta_terminos_en,mayor_de_edad)
                     VALUES (?,?,?,?,?,0,?,NOW(),1)'
                )->execute([
                    $datos['nombre'], $datos['email'], $datos['telefono'],
                    password_hash($pass, PASSWORD_DEFAULT), $datos['rol'], $token,
                ]);
            } catch (PDOException $e) {
                $errores['email'] = ((int) ($e->errorInfo[1] ?? 0) === 1062)
                    ? 'Ese correo ya está registrado.'
                    : 'No se pudo crear la cuenta. Intenta de nuevo.';
            }
            $uid = isset($errores['email']) ? 0 : (int) $pdo->lastInsertId();

            if ($uid > 0 && $datos['rol'] === 'profesional') {
                // Usar una categoría existente evita romper la clave foránea
                // si la categoría 1 fue eliminada o desactivada.
                $catId = (int) $pdo->query(
                    'SELECT id FROM categorias ORDER BY activa DESC, id LIMIT 1'
                )->fetchColumn();
                $pdo->prepare(
                    'INSERT INTO profesionales (usuario_id, categoria_id, zona, descripcion, anios_experiencia, nivel, estado)
                     VALUES (?, ?, "Por definir", "Perfil en construcción.", 0, 0, "retirado")'
                )->execute([$uid, $catId]);
            }
            if ($uid > 0) {
                header('Location: confirmar.php?pendiente=1&token=' . urlencode($token));
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Crear cuenta · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth">
<main class="caja-auth">
  <h1>Crear cuenta</h1>
  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">

    <label>Nombre completo
      <input name="nombre" value="<?= htmlspecialchars($datos['nombre']) ?>" required>
      <?php if (isset($errores['nombre'])): ?><em class="error"><?= $errores['nombre'] ?></em><?php endif; ?>
    </label>

    <label>Correo electrónico
      <input type="email" name="email" value="<?= htmlspecialchars($datos['email']) ?>"
             maxlength="150" autocomplete="email" required>
      <small class="nota">Aceptamos <?= htmlspecialchars(Validador::listaDominios()) ?>.</small>
      <?php if (isset($errores['email'])): ?><em class="error"><?= $errores['email'] ?></em><?php endif; ?>
    </label>

    <label>Teléfono
      <input name="telefono" type="tel" value="<?= htmlspecialchars($datos['telefono']) ?>"
             maxlength="25" placeholder="6123-4567" required>
      <?php if (isset($errores['telefono'])): ?><em class="error"><?= $errores['telefono'] ?></em><?php endif; ?>
    </label>

    <fieldset>
      <legend>Quiero registrarme como</legend>
      <label><input type="radio" name="rol" value="vecino" <?= $datos['rol']==='vecino'?'checked':'' ?>> Vecino</label>
      <label><input type="radio" name="rol" value="profesional" <?= $datos['rol']==='profesional'?'checked':'' ?>> Profesional</label>
    </fieldset>

    <label>Contraseña
      <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
      <?php if (isset($errores['password'])): ?><em class="error"><?= $errores['password'] ?></em><?php endif; ?>
    </label>

    <label>Repetir contraseña
      <input type="password" name="password2" minlength="8" maxlength="72" autocomplete="new-password" required>
      <?php if (isset($errores['password2'])): ?><em class="error"><?= $errores['password2'] ?></em><?php endif; ?>
    </label>

    <label class="check">
      <input type="checkbox" name="mayor_de_edad" <?= isset($_POST['mayor_de_edad'])?'checked':'' ?>>
      Confirmo que soy mayor de edad
      <?php if (isset($errores['mayor_de_edad'])): ?><em class="error"><?= $errores['mayor_de_edad'] ?></em><?php endif; ?>
    </label>

    <label class="check">
      <input type="checkbox" name="terminos" <?= isset($_POST['terminos'])?'checked':'' ?>>
      Acepto los <a href="terminos.php" target="_blank">términos</a> y la <a href="privacidad.php" target="_blank">política de privacidad</a>
      <?php if (isset($errores['terminos'])): ?><em class="error"><?= $errores['terminos'] ?></em><?php endif; ?>
    </label>

    <button class="btn">Crear cuenta</button>
  </form>
  <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
</main>
</body>
</html>
