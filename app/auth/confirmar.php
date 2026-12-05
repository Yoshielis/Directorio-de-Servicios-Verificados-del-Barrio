<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::iniciar();

$mensaje = '';
$ok = false;

if (!empty($_GET['token'])) {
    $pdo = Database::get();
    $st = $pdo->prepare('SELECT id FROM usuarios WHERE token_confirmacion = ? AND email_confirmado = 0');
    $st->execute([(string) $_GET['token']]);
    $uid = $st->fetchColumn();
    if ($uid) {
        $pdo->prepare('UPDATE usuarios SET email_confirmado = 1, token_confirmacion = NULL WHERE id = ?')
            ->execute([$uid]);
        $ok = true;
        $mensaje = 'Correo confirmado. Ya puedes iniciar sesión.';
    } else {
        $mensaje = 'El enlace no es válido o ya fue usado.';
    }
} elseif (isset($_GET['pendiente'])) {
    $mensaje = 'Cuenta creada. Revisa tu correo para confirmar la dirección antes de iniciar sesión.';
} else {
    $mensaje = 'Falta el token de confirmación.';
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Confirmación · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body class="auth">
<main class="caja-auth">
  <h1><?= $ok ? 'Listo' : 'Confirmación de correo' ?></h1>
  <p class="<?= $ok ? 'exito' : 'aviso' ?>"><?= htmlspecialchars($mensaje) ?></p>
  <a class="btn" href="<?= u('app/auth/login.php') ?>">Ir a iniciar sesión</a>
</main>
</body>
</html>
