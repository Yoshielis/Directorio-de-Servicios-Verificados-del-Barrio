<?php require_once __DIR__ . '/../src/Auth.php'; ?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8">
<title>No encontrado · ServiBarrio</title>
<link rel="stylesheet" href="<?= htmlspecialchars(Auth::baseUrl(), ENT_QUOTES, 'UTF-8') ?>/css/style.css"></head>
<body><main>
  <h1>No encontramos esa página</h1>
  <p>El perfil no existe, fue retirado o su cuenta está inactiva.</p>
  <a class="btn" href="<?= htmlspecialchars(Auth::baseUrl(), ENT_QUOTES, 'UTF-8') ?>/index.php">Volver al inicio</a>
</main></body></html>
