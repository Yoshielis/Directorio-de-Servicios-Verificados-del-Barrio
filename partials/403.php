<?php require_once __DIR__ . '/../src/Auth.php'; ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8">
<title>Sin permisos · ServiBarrio</title>
<link rel="stylesheet" href="<?= htmlspecialchars(Auth::baseUrl(), ENT_QUOTES, 'UTF-8') ?>/css/style.css"></head>
<body><main>
  <h1>No tienes permisos para ver esta página</h1>
  <p>Si crees que deberías tener acceso, contacta a un administrador.</p>
  <a class="btn" href="<?= htmlspecialchars(Auth::baseUrl(), ENT_QUOTES, 'UTF-8') ?>/index.php">Volver al inicio</a>
</main></body></html>
