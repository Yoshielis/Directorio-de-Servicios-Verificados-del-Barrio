<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/bootstrap.php';
Auth::iniciar();

$pdo = Database::get();
$id  = (int) ($_GET['id'] ?? 0);

$st = $pdo->prepare(
    'SELECT p.*, u.nombre, u.email, c.nombre AS categoria
       FROM profesionales p
       JOIN usuarios u   ON u.id = p.usuario_id
       JOIN categorias c ON c.id = p.categoria_id
      WHERE p.id = ? AND p.estado = \'publicado\' AND u.activo = 1 AND u.email_confirmado = 1
      LIMIT 1'
);
$st->execute([$id]);
$p = $st->fetch();

if (!$p) {
    http_response_code(404);
    $titulo = 'Perfil no encontrado';
    require __DIR__ . '/../../resources/partials/404.php';
    exit;
}

$stServ = $pdo->prepare(
    'SELECT id, titulo, descripcion, precio
       FROM servicios WHERE profesional_id = ? AND activo = 1 ORDER BY precio'
);
$stServ->execute([$id]);
$servicios = $stServ->fetchAll();

$stPort = $pdo->prepare(
    'SELECT titulo, descripcion, imagen, texto_alt
       FROM portafolio WHERE profesional_id = ? AND visible = 1
      ORDER BY creado_en DESC'
);
$stPort->execute([$id]);
$portafolio = $stPort->fetchAll();

$stRes = $pdo->prepare(
    'SELECT r.calificacion, r.comentario, r.creado_en, r.imagen, r.texto_alt, u.nombre AS autor
       FROM resenas r
       JOIN solicitudes s ON s.id = r.solicitud_id
       JOIN usuarios u ON u.id = s.usuario_id
      WHERE r.profesional_id = ? AND r.estado = \'publicada\'
      ORDER BY r.creado_en DESC'
);
$stRes->execute([$id]);
$resenas = $stRes->fetchAll();

$promedio = $resenas
    ? round(array_sum(array_column($resenas, 'calificacion')) / count($resenas), 1)
    : null;

$niveles = [0=>'Sin verificar',1=>'Principiante',2=>'Estudiante',3=>'Técnico verificado',4=>'Especialista'];
$nivel   = (int) $p['nivel'];
$u       = Auth::usuario();

?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($p['nombre']) ?> · ServiBarrio</title>
  <link rel="stylesheet" href="<?= u('resources/css/style.css') ?>">
</head>
<body>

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
  <p class="migas"><a href="<?= u('index.php') ?>">Inicio</a> › <?= e($p['categoria']) ?> › <?= e($p['nombre']) ?></p>

  <section class="hero">
    <span class="nivel nivel-<?= $nivel ?>"><?= e($niveles[$nivel] ?? 'Sin verificar') ?></span>
    <h1 style="margin-top:.6rem"><?= e($p['nombre']) ?></h1>
    <div class="meta" style="color:var(--gris);display:flex;flex-wrap:wrap;gap:.35rem .9rem;margin-bottom:1rem">
      <span><?= e($p['categoria']) ?></span>
      <span><?= e($p['zona']) ?></span>
      <span><?= (int) $p['anios_experiencia'] ?> años de experiencia</span>
      <span><?= $promedio ? e((string) $promedio) . ' ★ (' . count($resenas) . ')' : 'Sin reseñas' ?></span>
    </div>
    <p><?= nl2br(e($p['descripcion'])) ?></p>

    <?php if ($u && (int) $u['id'] === (int) $p['usuario_id']): ?>
      <a class="btn secundario" href="<?= u('app/perfiles/mis-servicios.php') ?>">Editar mi perfil</a>
    <?php elseif ($u && $u['rol'] === 'vecino'): ?>
      <a class="btn" href="<?= u('app/solicitudes/solicitud-crear.php') ?>?profesional=<?= $id ?>">Solicitar servicio</a>
    <?php else: ?>
      <a class="btn" href="<?= u('app/auth/login.php') ?>?volver=<?= urlencode(u('app/perfiles/perfil_publico.php') . '?id=' . $id) ?>">
        Inicia sesión para solicitar
      </a>
    <?php endif; ?>
  </section>

  <h2>Portafolio</h2>
  <?php if (!$portafolio): ?>
    <div class="vacio">Este profesional todavía no agregó trabajos al portafolio.</div>
  <?php else: ?>
    <ul class="lista-perfiles portafolio-grid">
      <?php foreach ($portafolio as $item): ?>
        <li class="tarjeta">
          <?php if (!empty($item['imagen'])): ?>
            <img src="<?= e(Imagen::url($item['imagen'])) ?>"
                 alt="<?= e($item['texto_alt'] ?? $item['titulo']) ?>" loading="lazy">
          <?php endif; ?>
          <h3><?= e($item['titulo']) ?></h3>
          <p class="resumen"><?= e($item['descripcion'] ?? '') ?></p>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <h2>Servicios</h2>
  <?php if (!$servicios): ?>
    <div class="vacio">Este profesional todavía no publicó servicios.</div>
  <?php else: ?>
    <ul class="lista-perfiles">
      <?php foreach ($servicios as $s): ?>
        <li class="tarjeta">
          <h3><?= e($s['titulo']) ?></h3>
          <p class="resumen"><?= e($s['descripcion']) ?></p>
          <div class="pie">
            <strong style="color:var(--verde-oscuro);font-size:1.05rem">
              $<?= number_format((float) $s['precio'], 2) ?>
            </strong>
            <?php if ($u && $u['rol'] === 'vecino'): ?>
              <a class="btn pequeno" href="<?= u('app/solicitudes/solicitud-crear.php') ?>?profesional=<?= $id ?>">Solicitar</a>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <h2 style="margin-top:2rem">Reseñas publicadas</h2>
  <?php if (!$resenas): ?>
    <div class="vacio">Todavía no tiene reseñas publicadas.</div>
  <?php else: ?>
    <ul class="lista-perfiles">
      <?php foreach ($resenas as $r): ?>
        <li class="tarjeta">
          <div class="pie" style="border-top:0;padding-top:0;margin-bottom:.5rem">
            <strong><?= e($r['autor']) ?></strong>
            <span><?= str_repeat('★', (int) $r['calificacion']) ?><?= str_repeat('☆', 5 - (int) $r['calificacion']) ?></span>
          </div>
          <p class="resumen"><?= nl2br(e($r['comentario'])) ?></p>
          <?php if (!empty($r['imagen'])): ?>
            <img src="<?= e(Imagen::url($r['imagen'])) ?>"
                 alt="<?= e($r['texto_alt'] ?? 'Imagen de la reseña') ?>" loading="lazy">
          <?php endif; ?>
          <div class="pie"><span><?= e(date('d/m/Y', strtotime($r['creado_en']))) ?></span></div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</main>

<footer>
  <!-- <a href="terminos.php">Términos</a> · <a href="privacidad.php">Privacidad</a> -->
  <p style="margin:.5rem 0 0">ServiBarrio · UTP Ingeniería Web</p>
</footer>

</body>
</html>
