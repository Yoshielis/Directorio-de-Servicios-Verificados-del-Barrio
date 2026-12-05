<?php
$u = Auth::usuario();
?>
<header class="cabecera">
  <a class="marca" href="<?= u('index.php') ?>">ServiBarrio</a>
  <nav class="nav-publica">
    <a href="<?= u('app/solicitudes/bandeja_solicitudes.php') ?>">Solicitudes</a>
    <a href="<?= u('app/perfiles/mis-servicios.php') ?>">Mis servicios</a>
    <a href="<?= u('app/perfiles/perfil_publicar.php') ?>">Mi perfil</a>
    <a href="<?= u('app/perfiles/portafolio.php') ?>">Portafolio</a>
    <a href="<?= u('app/solicitudes/ascenso_solicitar.php') ?>">Ascenso</a>
    <a href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
    <a href="<?= u('app/auth/logout.php') ?>">Salir</a>
  </nav>
</header>
