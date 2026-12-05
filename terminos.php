<?php
declare(strict_types=1);
require __DIR__ . '/src/Auth.php';
Auth::iniciar();
$u = Auth::usuario();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Términos de uso · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
  <a class="marca" href="index.php">ServiBarrio</a>
  <nav>
    <?php if ($u): ?>
      <a href="mi-cuenta.php">Mi cuenta</a>
      <a href="logout.php">Salir</a>
    <?php else: ?>
      <a href="login.php">Iniciar sesión</a>
      <a class="btn pequeno" href="registro.php">Crear cuenta</a>
    <?php endif; ?>
  </nav>
</header>

<main class="panel">
  <h1>Términos de uso</h1>

  <h2>Qué es ServiBarrio</h2>
  <p>
    ServiBarrio es un directorio que pone en contacto a vecinos con personas que
    ofrecen servicios del barrio. No somos empleador ni contratista: las partes
    acuerdan entre sí el alcance, el precio y la forma de pago del trabajo.
  </p>

  <h2>Niveles de verificación</h2>
  <p>
    Cada perfil muestra un nivel de verificación (sin verificar, principiante,
    estudiante, técnico verificado o especialista). Ese nivel es informativo:
    ServiBarrio comprueba identidad y documentos, no la calidad del trabajo.
    Ningún perfil puede presentarse como "certificado" o "garantizado" sin
    respaldo.
  </p>

  <h2>Cuentas y requisitos</h2>
  <ul>
    <li>Debes ser mayor de edad para ofrecer servicios en la plataforma.</li>
    <li>Los datos de registro deben ser reales y estar actualizados.</li>
    <li>Una cuenta por persona; no se permite suplantar a otra persona.</li>
  </ul>

  <h2>Reseñas y reclamos</h2>
  <p>
    Las reseñas se publican solo cuando existe una solicitud cerrada entre las
    partes y pasan por revisión. Cualquier problema con un trabajo puede
    reportarse mediante un reclamo, que un administrador revisará antes de
    liberar el pago.
  </p>

  <h2>Uso aceptable</h2>
  <p>
    No se permite publicar contenido falso, ofensivo o ilegal, subir documentos
    de otra persona ni intentar eludir las medidas de seguridad del sitio.
  </p>

  <p><a class="btn secundario" href="index.php">Volver al inicio</a></p>
</main>
</body>
</html>
