<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::iniciar();

$error = '';
$volver = $_GET['volver'] ?? $_POST['volver'] ?? u('index.php');
$volver = str_replace(["\r", "\n", "\0"], '', (string) $volver);
if ($volver === ''
    || str_starts_with($volver, '//')
    || str_starts_with($volver, '\\')
    || preg_match('#^[a-z][a-z0-9+.-]*:#i', $volver)) {
    $volver = u('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $st = Database::get()->prepare('SELECT * FROM usuarios WHERE email = ? AND activo = 1');
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u || !password_verify($pass, $u['password_hash'])) {
        $error = 'Correo o contraseña incorrectos.';
    } elseif (!$u['email_confirmado']) {
        $error = 'Debes confirmar tu correo antes de entrar.';
    } else {
        session_regenerate_id(true);
        $_SESSION['usuario'] = [
            'id' => (int) $u['id'], 'nombre' => $u['nombre'],
            'email' => $u['email'], 'rol' => $u['rol'],
        ];
        Contacto::auditar((int) $u['id'], 'inicio_sesion');
        header('Location: ' . ($volver !== '' ? $volver : u('index.php')));
        exit;
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body class="auth">
<main class="caja-auth">
  <h1>Iniciar sesión</h1>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <input type="hidden" name="volver" value="<?= htmlspecialchars($volver) ?>">
    <label>Correo <input type="email" name="email" required></label>
    <label>Contraseña <input type="password" name="password" required></label>
    <button class="btn">Entrar</button>
  </form>
  <p>¿No tienes cuenta? <a href="<?= u('app/auth/registro.php') ?>">Regístrate</a></p>
  <p class="demo">Cuentas demo: vecina@demo.pa · tecnico@demo.pa · admin@demo.pa (Demo1234)</p>
</main>
</body>
</html>
