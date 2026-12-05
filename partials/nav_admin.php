<?php
$u = Auth::usuario();
?>
<header class="cabecera">
  <a class="marca" href="<?= u('index.php') ?>">ServiBarrio · Admin</a>
  <nav class="nav-publica">
    <a href="<?= u('admin/usuarios.php') ?>">Usuarios</a>
    <a href="<?= u('admin/ascensos.php') ?>">Ascensos</a>
    <a href="<?= u('admin/reclamos.php') ?>">Reclamos</a>
    <a href="<?= u('admin/categorias.php') ?>">Categorías</a>
    <a href="<?= u('perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
    <a href="<?= u('auth/logout.php') ?>">Salir</a>
  </nav>
</header>
