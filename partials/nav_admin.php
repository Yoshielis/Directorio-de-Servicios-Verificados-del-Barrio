<?php
$u = Auth::usuario();
$base = Auth::baseUrl();
?>
<header class="cabecera">
  <a class="marca" href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/index.php">ServiBarrio · Admin</a>
  <nav class="nav-publica">
    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/usuarios.php">Usuarios</a>
    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/ascensos.php">Ascensos</a>
    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/reclamos.php">Reclamos</a>
    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/resenas.php">Reseñas</a>
    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/admin/categorias.php">Categorías</a>
    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/mi-cuenta.php">Mi cuenta</a>
    <a href="<?= htmlspecialchars($base, ENT_QUOTES, 'UTF-8') ?>/logout.php">Salir</a>
  </nav>
</header>
