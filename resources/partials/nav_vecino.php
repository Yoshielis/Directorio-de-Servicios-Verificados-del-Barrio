<?php
$u = Auth::usuario();
?>
<header class="cabecera">
  <a class="marca" href="<?= u('index.php') ?>">ServiBarrio</a>
  <nav class="nav-publica">
    <a href="<?= u('index.php') ?>">Buscar</a>
    <a href="<?= u('app/solicitudes/mis-solicitudes.php') ?>">Mis solicitudes</a>
    <a href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
    <a href="<?= u('app/auth/logout.php') ?>">Salir</a>
  </nav>
</header>
