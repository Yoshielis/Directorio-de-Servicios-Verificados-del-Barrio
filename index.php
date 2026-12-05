<?php
declare(strict_types=1);
require_once __DIR__ . '/core/bootstrap.php';
Auth::iniciar();

$pdo = Database::get();

$q     = trim((string) ($_GET['q'] ?? ''));
$cat   = (int) ($_GET['categoria'] ?? 0);
$nivel = (string) ($_GET['nivel_min'] ?? '');

$sql = 'SELECT p.id, u.nombre, c.nombre AS categoria, p.zona, p.descripcion,
               p.nivel, p.anios_experiencia,
               ROUND(AVG(r.calificacion),1) AS calificacion, COUNT(r.id) AS resenas
          FROM profesionales p
          JOIN usuarios u     ON u.id = p.usuario_id
          JOIN categorias c   ON c.id = p.categoria_id
          LEFT JOIN resenas r ON r.profesional_id = p.id AND r.estado = \'publicada\'
         WHERE p.estado = \'publicado\' AND u.activo = 1 AND u.email_confirmado = 1';
$params = [];

if ($q !== '') {
    $sql .= ' AND (u.nombre LIKE ? OR p.descripcion LIKE ? OR p.zona LIKE ?)';
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($cat > 0) {
    $sql .= ' AND p.categoria_id = ?';
    $params[] = $cat;
}
if ($nivel !== '' && ctype_digit($nivel)) {
    $sql .= ' AND p.nivel >= ?';
    $params[] = (int) $nivel;
}
$sql .= ' GROUP BY p.id, u.nombre, c.nombre, p.zona, p.descripcion, p.nivel, p.anios_experiencia
          ORDER BY p.nivel DESC, calificacion DESC, u.nombre';

$st = $pdo->prepare($sql);
$st->execute($params);
$perfiles = $st->fetchAll();

$portafolios = [];
if ($perfiles) {
    $ids = array_column($perfiles, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $stP = $pdo->prepare(
        "SELECT profesional_id, titulo, imagen, texto_alt
           FROM portafolio
          WHERE visible = 1 AND profesional_id IN ($in)
          ORDER BY creado_en DESC"
    );
    $stP->execute($ids);
    foreach ($stP->fetchAll() as $fila) {
        $portafolios[(int) $fila['profesional_id']][] = $fila;
    }
}

$categorias = $pdo->query(
    'SELECT id, nombre FROM categorias WHERE activa = 1 ORDER BY nombre'
)->fetchAll();

$niveles = [
    0 => 'Sin verificar',
    1 => 'Principiante',
    2 => 'Estudiante',
    3 => 'Técnico verificado',
    4 => 'Especialista',
];

$u = Auth::usuario();

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ServiBarrio · Servicios de confianza en tu comunidad</title>
  <meta name="description" content="Directorio de servicios de barrio en Panamá. Encuentra electricistas, plomeros, clases y más, con niveles de verificación claros.">
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body class="home">

<header>
  <a class="marca" href="<?= u('index.php') ?>">ServiBarrio</a>
  <nav>
    <?php if ($u): ?>
      <?php if ($u['rol'] === 'vecino'): ?>
        <a href="<?= u('app/solicitudes/mis-solicitudes.php') ?>">Mis solicitudes</a>
      <?php elseif ($u['rol'] === 'profesional'): ?>
        <a href="<?= u('app/solicitudes/bandeja_solicitudes.php') ?>">Mis solicitudes</a>
      <?php else: ?>
        <a href="<?= u('app/admin/index.php') ?>">Panel</a>
      <?php endif; ?>
      <a href="<?= u('app/perfiles/mi-cuenta.php') ?>">Mi cuenta</a>
      <a href="<?= u('app/auth/logout.php') ?>">Salir</a>
    <?php else: ?>
      <a href="<?= u('app/auth/login.php') ?>">Iniciar sesión</a>
      <a class="btn pequeno" href="<?= u('app/auth/registro.php') ?>">Crear cuenta</a>
    <?php endif; ?>
  </nav>
</header>

<main>
  <section class="hero">
    <h1>Encuentra a alguien de confianza en tu barrio</h1>
    <p>Electricistas, plomeros, clases y más. Cada perfil muestra qué tanto hemos comprobado.</p>
  </section>

  <form class="busqueda" method="get" action="<?= u('index.php') ?>" role="search">
    <div>
      <label for="q">¿Qué necesitas?</label>
      <input type="search" id="q" name="q" value="<?= e($q) ?>"
             placeholder="Ej. tomacorrientes">
    </div>
    <div>
      <label for="categoria">Categoría</label>
      <select id="categoria" name="categoria">
        <option value="0">Todas las categorías</option>
        <?php foreach ($categorias as $c): ?>
          <option value="<?= (int) $c['id'] ?>"
            <?= $cat === (int) $c['id'] ? 'selected' : '' ?>>
            <?= e($c['nombre']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="nivel_min">Nivel</label>
      <select id="nivel_min" name="nivel_min">
        <option value="">Cualquier nivel</option>
        <option value="2" <?= $nivel === '2' ? 'selected' : '' ?>>Estudiante o más</option>
        <option value="3" <?= $nivel === '3' ? 'selected' : '' ?>>Verificados</option>
      </select>
    </div>
    <button class="btn" type="submit">Buscar</button>
  </form>

  <section class="resultados">
    <p class="meta" style="color:var(--gris);font-size:.9rem;margin-bottom:.75rem">
      <?= count($perfiles) ?> <?= count($perfiles) === 1 ? 'profesional encontrado' : 'profesionales encontrados' ?>
    </p>

    <?php if (!$perfiles): ?>
      <div class="vacio">
        <p><strong>No encontramos perfiles con esos filtros.</strong></p>
        <p>Prueba con otra palabra, cambia la categoría o baja el nivel mínimo.</p>
        <a class="btn secundario" href="<?= u('index.php') ?>">Ver todos</a>
      </div>
    <?php else: ?>
      <ul class="lista-perfiles">
        <?php foreach ($perfiles as $p): ?>
          <?php
            $id     = (int) $p['id'];
            $nivelP = (int) $p['nivel'];
            $url    = u('app/perfiles/perfil_publico.php') . '?id=' . $id;
            $tieneResenas = (int) $p['resenas'] > 0;
          ?>
          <li class="tarjeta">
            <span class="nivel nivel-<?= $nivelP ?>">
              <?= e($niveles[$nivelP] ?? 'Sin verificar') ?>
            </span>

            <h3><a href="<?= e($url) ?>"><?= e($p['nombre']) ?></a></h3>

            <div class="meta">
              <span><?= e($p['categoria']) ?></span>
              <span><?= e($p['zona']) ?></span>
            </div>

            <p class="resumen"><?= e(mb_strimwidth((string) $p['descripcion'], 0, 140, '…')) ?></p>

            <?php $fotos = array_slice($portafolios[$id] ?? [], 0, 3); ?>
            <?php if ($fotos): ?>
              <div class="portafolio">
                <?php foreach ($fotos as $f): ?>
                  <figure>
                    <img src="<?= e(Imagen::url($f['imagen'])) ?>" alt="<?= e($f['texto_alt']) ?>" loading="lazy">
                    <figcaption><?= e($f['titulo']) ?></figcaption>
                  </figure>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <div class="pie">
              <span>
                <?php if ($tieneResenas): ?>
                  <span class="estrellas" aria-hidden="true"><?= str_repeat('★', (int) round((float) $p['calificacion'])) ?></span>
                  <span class="oculto">Calificación <?= e((string) $p['calificacion']) ?> de 5.</span>
                  <?= e((string) $p['calificacion']) ?> · <?= (int) $p['resenas'] ?>
                  <?= (int) $p['resenas'] === 1 ? 'reseña' : 'reseñas' ?>
                <?php else: ?>
                  Sin reseñas
                <?php endif; ?>
                · <?= (int) $p['anios_experiencia'] ?> años
              </span>
              <a href="<?= e($url) ?>">Ver perfil</a>
            </div>
          </li>

        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</main>

<footer>
  <!-- <a href="terminos.php">Términos</a> · <a href="privacidad.php">Privacidad</a> -->
  <p style="margin:.5rem 0 0">ServiBarrio · UTP Ingeniería Web</p>
</footer>

</body>
</html>
