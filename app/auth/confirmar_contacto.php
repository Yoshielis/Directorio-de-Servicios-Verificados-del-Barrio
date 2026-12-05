<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';

Auth::exigirSesion();
$u = Auth::usuario();

$pend = Contacto::pendiente((int) $u['id']);
$error = '';
$listo = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $codigo = trim($_POST['codigo'] ?? '');

    if (!preg_match('/^\d{6}$/', $codigo)) {
        $error = 'Escribe el código de 6 dígitos.';
    } else {
        $res = Contacto::confirmar((int) $u['id'], $codigo);
        if ($res === true) {
            $listo = true;
        } else {
            $error = $res;
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Confirmar cambio · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body class="auth">
<main class="caja-auth">
  <h1>Confirmar cambio de contacto</h1>

  <?php if ($listo): ?>
    <p class="exito">Listo, tu dato quedó actualizado.</p>
    <a class="btn" href="<?= u('app/perfiles/mi-cuenta.php') ?>">Ir a Mi cuenta</a>

  <?php elseif (!$pend): ?>
    <p class="error">No tienes ningún cambio pendiente o el código venció.</p>
    <a class="btn secundario" href="<?= u('app/perfiles/mi-cuenta.php') ?>">Volver</a>

  <?php else: ?>
    <p>Enviamos un código a <strong><?= htmlspecialchars($pend['valor_nuevo']) ?></strong>
       para cambiar tu <?= htmlspecialchars($pend['campo']) ?>. Vence en 15 minutos.</p>

    <?php if ($error): ?>
      <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" novalidate>
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
      <label>Código de 6 dígitos
        <input name="codigo" inputmode="numeric" maxlength="6" pattern="\d{6}" required autofocus>
      </label>
      <button class="btn">Confirmar</button>
      <a class="btn secundario" href="<?= u('app/perfiles/mi-cuenta.php') ?>">Cancelar</a>
    </form>
  <?php endif; ?>
</main>
</body>
</html>
