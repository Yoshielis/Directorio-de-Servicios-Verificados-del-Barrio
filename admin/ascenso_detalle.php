<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Validador.php';
require __DIR__ . '/../src/Adjunto.php';
require __DIR__ . '/../src/Imagen.php';
require __DIR__ . '/../src/Contacto.php';
Auth::exigirRol('admin');

$u = Auth::usuario();
$pdo = Database::get();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$errores = [];

$st = $pdo->prepare(
    'SELECT a.*, p.id AS profesional_id, p.nivel AS nivel_actual, p.zona, p.descripcion,
            p.anios_experiencia, p.estado AS estado_perfil, p.creado_en AS perfil_creado,
            u.nombre, u.email, u.telefono, u.creado_en AS usuario_creado,
            c.nombre AS categoria
       FROM ascensos a
       JOIN profesionales p ON p.id = a.profesional_id
       JOIN usuarios u      ON u.id = p.usuario_id
       LEFT JOIN categorias c ON c.id = p.categoria_id
      WHERE a.id = ?'
);
$st->execute([$id]);
$a = $st->fetch();

if (!$a) {
    http_response_code(404);
    require __DIR__ . '/../partials/404.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $decision = $_POST['decision'] ?? '';
    $nota = trim($_POST['nota'] ?? '');

    if ($a['estado'] !== 'pendiente') {
        $errores['general'] = 'Esta solicitud ya fue revisada.';
    } elseif (!in_array($decision, ['aprobado', 'rechazado'], true)) {
        $errores['general'] = 'Decisión no válida.';
    } elseif (mb_strlen($nota) > 255) {
        $errores['nota'] = 'El motivo debe tener como máximo 255 caracteres.';
    } elseif ($decision === 'rechazado' && mb_strlen($nota) < 10) {
        $errores['nota'] = 'Explica el motivo del rechazo (al menos 10 caracteres).';
    } elseif ($decision === 'aprobado' && (int) $a['nivel_solicitado'] <= (int) $a['nivel_actual']) {
        $errores['general'] = 'El técnico ya tiene ese nivel o uno superior. Rechaza la solicitud indicando el motivo.';
    }

    if (!$errores) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                'UPDATE ascensos SET estado = ?, revisado_por = ?, revisado_en = NOW(), nota_admin = ? WHERE id = ?'
            )->execute([$decision, $u['id'], $nota !== '' ? $nota : null, $id]);

            if ($decision === 'aprobado') {
                $pdo->prepare('UPDATE profesionales SET nivel = ?, nivel_actualizado_en = CURDATE() WHERE id = ?')
                    ->execute([(int) $a['nivel_solicitado'], (int) $a['profesional_id']]);
            }
            Contacto::auditar((int) $u['id'], 'ascenso_' . $decision, 'ascenso ' . $id);
            $pdo->commit();

            header('Location: ascensos.php?aviso=' . urlencode('Ascenso ' . $decision . ' correctamente.'));
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores['general'] = 'No se pudo guardar la decisión. Intenta de nuevo.';
        }
    }
}

$st = $pdo->prepare('SELECT * FROM ascensos_archivos WHERE ascenso_id = ? ORDER BY id');
$st->execute([$id]);
$docs = $st->fetchAll();

$st = $pdo->prepare(
    'SELECT titulo, descripcion, imagen, texto_alt FROM portafolio
      WHERE profesional_id = ? AND visible = 1 ORDER BY creado_en DESC LIMIT 6'
);
$st->execute([(int) $a['profesional_id']]);
$portafolio = $st->fetchAll();

$niveles = [0=>'Sin verificar',1=>'Principiante',2=>'Estudiante',3=>'Técnico verificado',4=>'Especialista'];

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Detalle de ascenso · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <p><a class="volver" href="ascensos.php">← Volver a ascensos</a></p>
  <h1>Solicitud de ascenso de <?= e($a['nombre']) ?></h1>
  <p>
    Estado actual:
    <span class="estado estado-<?= e($a['estado']) ?>"><?= e(ucfirst($a['estado'])) ?></span>
  </p>

  <?php if ($errores): ?>
    <?php foreach ($errores as $campo => $err): if ($campo === 'nota') continue; ?>
      <p class="error"><?= e($err) ?></p>
    <?php endforeach; ?>
  <?php endif; ?>

  <div class="detalle-grid">
    <section class="tarjeta">
      <h2>Datos del técnico</h2>
      <dl class="ficha">
        <dt>Nombre</dt><dd><?= e($a['nombre']) ?></dd>
        <dt>Correo</dt><dd><?= e($a['email']) ?></dd>
        <dt>Teléfono</dt><dd><?= e($a['telefono'] ?? '—') ?></dd>
        <dt>Categoría</dt><dd><?= e($a['categoria'] ?? 'Sin categoría') ?></dd>
        <dt>Zona</dt><dd><?= e($a['zona']) ?></dd>
        <dt>Experiencia</dt><dd><?= (int) $a['anios_experiencia'] ?> año(s)</dd>
        <dt>Nivel actual</dt>
        <dd><?= (int) $a['nivel_actual'] ?> · <?= e($niveles[(int) $a['nivel_actual']] ?? '—') ?></dd>
        <dt>Nivel solicitado</dt>
        <dd><strong><?= (int) $a['nivel_solicitado'] ?> · <?= e($niveles[(int) $a['nivel_solicitado']] ?? '—') ?></strong></dd>
        <dt>Perfil</dt>
        <dd><?= e(ucfirst((string) $a['estado_perfil'])) ?></dd>
        <dt>Solicitud enviada</dt>
        <dd><?= e(date('d/m/Y H:i', strtotime($a['creado_en']))) ?></dd>
      </dl>
      <p>
        <?php if ($a['estado_perfil'] === 'publicado'): ?>
          <a class="btn secundario" href="../perfil_publico.php?id=<?= (int) $a['profesional_id'] ?>" target="_blank" rel="noopener">
            Ver perfil público
          </a>
        <?php else: ?>
          <span class="tenue">El perfil aún no está publicado, por eso no tiene vista pública.</span>
        <?php endif; ?>
      </p>
      <p class="nota">Descripción del perfil: <?= e($a['descripcion'] ?: '—') ?></p>
    </section>

    <section class="tarjeta">
      <h2>Justificación enviada</h2>
      <p class="justificacion"><?= nl2br(e($a['justificacion'])) ?></p>
    </section>
  </div>

  <section class="tarjeta">
    <h2>Documentos adjuntos (<?= count($docs) ?>)</h2>
    <?php if (!$docs): ?>
      <p class="vacio">El técnico no adjuntó documentos.</p>
    <?php else: ?>
      <ul class="lista-archivos">
        <?php foreach ($docs as $d): ?>
          <li>
            <a href="../descargar_ascenso.php?id=<?= (int) $d['id'] ?>" target="_blank" rel="noopener">
              <?= e($d['nombre_original']) ?>
            </a>
            <span class="tenue">(<?= e(Adjunto::formatearTamano((int) $d['tamano'])) ?>)</span>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="tarjeta">
    <h2>Portafolio actual</h2>
    <?php if (!$portafolio): ?>
      <p class="vacio">El portafolio está vacío.</p>
    <?php else: ?>
      <ul class="portafolio-grid lista-perfiles">
        <?php foreach ($portafolio as $item): ?>
          <li class="tarjeta">
            <?php if (!empty($item['imagen'])): ?>
              <?php $src = preg_match('#^https?://#i', (string) $item['imagen'])
                  ? (string) $item['imagen']
                  : '../' . ltrim((string) $item['imagen'], '/'); ?>
              <img src="<?= e($src) ?>" alt="<?= e($item['texto_alt'] ?: $item['titulo']) ?>" loading="lazy">
            <?php endif; ?>
            <h3><?= e($item['titulo']) ?></h3>
            <p class="resumen"><?= e($item['descripcion'] ?? '') ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <?php if ($a['estado'] === 'pendiente'): ?>
    <section class="tarjeta">
      <h2>Decisión</h2>
      <p class="nota">El motivo que escribas se le mostrará al técnico en su historial de ascensos.</p>
      <form method="post" class="formulario" id="form-decision">
        <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
        <label>Motivo / observaciones (obligatorio al rechazar)
          <textarea name="nota" rows="4" maxlength="255" placeholder="Ej.: faltan documentos que acrediten la experiencia."></textarea>
        </label>
        <?php if (isset($errores['nota'])): ?><p class="error"><?= e($errores['nota']) ?></p><?php endif; ?>
        <div class="acciones">
          <button class="btn" name="decision" value="aprobado">Aceptar ascenso</button>
          <button class="btn peligro" name="decision" value="rechazado"
                  onclick="return confirm('¿Rechazar esta solicitud? El técnico verá el motivo.');">
            Rechazar ascenso
          </button>
        </div>
      </form>
    </section>
  <?php else: ?>
    <section class="tarjeta">
      <h2>Respuesta registrada</h2>
      <p>
        <?= e(ucfirst($a['estado'])) ?> el
        <?= $a['revisado_en'] ? e(date('d/m/Y H:i', strtotime($a['revisado_en']))) : '—' ?>.
      </p>
      <p>Motivo: <?= e($a['nota_admin'] ?? 'Sin motivo registrado.') ?></p>
    </section>
  <?php endif; ?>
</main>
</body>
</html>
