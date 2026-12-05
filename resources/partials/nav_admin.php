<?php
$u = Auth::usuario();
?>
<header class="cabecera">
  <a class="marca" href="<?= u('index.php') ?>">ServiBarrio · Admin</a>
  <nav class="nav-publica">
    <a href="<?= u('app/admin/usuarios.php') ?>">Usuarios</a>
    <a href="<?= u('app/admin/ascensos.php') ?>">Ascensos</a>
    <a href="<?= u('app/admin/reclamos.php') ?>">Reclamos</a>
    <a href="<?= u('app/admin/categorias.php') ?>">Categorías</a>
    <a href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
    <a href="<?= u('app/auth/logout.php') ?>">Salir</a>
  </nav>
</header>
