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
  <title>Política de privacidad · ServiBarrio</title>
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
  <h1>Política de privacidad</h1>

  <h2>Qué datos tratamos</h2>
  <ul>
    <li>Datos de cuenta: nombre, correo, teléfono y contraseña cifrada.</li>
    <li>Datos de perfil profesional: categoría, zona, descripción y experiencia.</li>
    <li>Solicitudes, reseñas e imágenes que decidas publicar.</li>
    <li>Registros técnicos de acceso necesarios para la seguridad del sitio.</li>
  </ul>

  <h2>Para qué los usamos</h2>
  <p>
    Para permitir el registro y el inicio de sesión, mostrar perfiles y permitir
    el contacto entre vecinos y profesionales, moderar reseñas y atender
    reclamos. No vendemos tus datos a terceros.
  </p>

  <h2>Qué no mostramos públicamente</h2>
  <p>
    No publicamos números de cédula ni direcciones exactas. El correo de una
    cuenta no se muestra en el directorio público.
  </p>

  <h2>Tus derechos</h2>
  <p>
    Puedes solicitar acceso, rectificación o supresión de tus datos escribiendo
    al contacto de la plataforma o desde <a href="mi-cuenta.php">Mi cuenta</a>,
    donde también puedes cambiar tu correo y tu teléfono con confirmación por
    código.
  </p>

  <h2>Conservación</h2>
  <p>
    Conservamos los datos mientras la cuenta esté activa y los registros que la
    ley exija. Los expedientes de verificación se eliminan tras 24 meses de
    inactividad.
  </p>

  <p><a class="btn secundario" href="index.php">Volver al inicio</a></p>
</main>
</body>
</html>
