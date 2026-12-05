<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Pago.php';
require __DIR__ . '/src/Imagen.php';
Auth::exigirSesion();

$u = Auth::usuario();
$pdo = Database::get();
$id = (int) ($_GET['id'] ?? 0);

$st = $pdo->prepare(
    'SELECT s.*, p.usuario_id AS prof_uid, p.id AS prof_id, u.nombre AS profesional,
            v.nombre AS vecino, o.id AS orden_id, o.referencia, o.estado AS estado_pago,
            o.monto, o.comision, o.liberado_en
       FROM solicitudes s
       JOIN profesionales p ON p.id = s.profesional_id
       JOIN usuarios u      ON u.id = p.usuario_id
       JOIN usuarios v      ON v.id = s.usuario_id
       LEFT JOIN ordenes_pago o ON o.solicitud_id = s.id
      WHERE s.id = ?'
);
$st->execute([$id]);
$s = $st->fetch();
if (!$s) { http_response_code(404); require __DIR__ . '/partials/404.php'; exit; }

$esVecino = (int) $s['usuario_id'] === (int) $u['id'];
$esProf   = (int) $s['prof_uid'] === (int) $u['id'];
$esAdmin  = $u['rol'] === 'admin';
if (!$esVecino && !$esProf && !$esAdmin) { http_response_code(403); require __DIR__ . '/partials/403.php'; exit; }

$aviso = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'pagar' && $esVecino && !$s['orden_id'] && $s['monto_acordado'] !== null) {
        $o = Pago::crearOrden($id, (float) $s['monto_acordado'], $s['metodo_pago']);
        header('Location: pago_iniciar.php?orden=' . urlencode($o['referencia']));
        exit;
    }

    if ($accion === 'liberar' && $esVecino && $s['orden_id'] && $s['estado_pago'] === 'retenido') {
        $sc = $pdo->prepare(
            'SELECT COUNT(*) FROM reclamos WHERE orden_id = ? AND estado IN ("abierto","en_revision")'
        );
        $sc->execute([(int) $s['orden_id']]);
        if ((int) $sc->fetchColumn() > 0) {
            $error = 'Tienes un reclamo abierto: el pago no se puede liberar hasta que un administrador lo resuelva.';
        } else {
            Pago::liberar((int) $s['orden_id'], (int) $u['id']);
            $aviso = 'Pago liberado. La solicitud quedó completada.';
        }
    }

    if ($accion === 'cancelar' && $esVecino
        && in_array($s['estado'], ['pendiente','aceptada'], true)
        && $s['estado_pago'] !== 'retenido') {
        $pdo->prepare('UPDATE solicitudes SET estado = "cancelada" WHERE id = ?')->execute([$id]);
        $aviso = 'Solicitud cancelada.';
    }

    if ($accion === 'aceptar' && $esProf && $s['estado'] === 'pendiente') {
        $monto = trim($_POST['monto'] ?? '');
        if ($monto === '' || !is_numeric($monto) || (float) $monto <= 0) {
            $error = 'Indica el monto acordado con el vecino antes de aceptar.';
        } elseif ((float) $monto > 99999999.99) {
            $error = 'El monto acordado es demasiado alto.';
        } else {
            $pdo->prepare('UPDATE solicitudes SET estado = "aceptada", monto_acordado = ? WHERE id = ?')
                ->execute([round((float) $monto, 2), $id]);
            $aviso = 'Solicitud aceptada. El vecino ya puede pagar.';
        }
    }

    if ($accion === 'rechazar' && $esProf && $s['estado'] === 'pendiente') {
        $pdo->prepare('UPDATE solicitudes SET estado = "rechazada" WHERE id = ?')->execute([$id]);
        $aviso = 'Solicitud rechazada.';
    }

    if ($accion === 'resena' && $esVecino && $s['estado'] === 'completada') {
        $cal = (int) ($_POST['calificacion'] ?? 0);
        $com = trim($_POST['comentario'] ?? '');
        if ($cal < 1 || $cal > 5) {
            $error = 'Elige entre 1 y 5 estrellas.';
        } else {
            $imagenUrl = trim($_POST['imagen_url'] ?? '');
            $imagen = Imagen::normalizar($imagenUrl);
            $textoAlt = trim($_POST['texto_alt'] ?? '');
            if (mb_strlen($textoAlt) > 160) {
                $error = 'El texto alternativo debe tener como máximo 160 caracteres.';
            }
            try {
                if (isset($_FILES['imagen'])) {
                    $subida = Imagen::guardar($_FILES['imagen'], 'resenas');
                    if ($subida !== null) {
                        $imagen = $subida;
                    }
                }
            } catch (RuntimeException $e) {
                $error = $e->getMessage();
            }
            if ($imagenUrl !== '' && $imagen === null && $error === '') {
                $error = 'URL de imagen no válida.';
            }

            if ($error === '') {
                $pdo->prepare(
                    'INSERT INTO resenas (solicitud_id, profesional_id, calificacion, comentario, imagen, texto_alt)
                     VALUES (?, ?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE calificacion = VALUES(calificacion), comentario = VALUES(comentario),
                         imagen = VALUES(imagen), texto_alt = VALUES(texto_alt), estado = "pendiente"'
                )->execute([$id, $s['prof_id'], $cal, $com, $imagen, $textoAlt === '' ? null : $textoAlt]);
                $aviso = 'Reseña enviada. Se publica tras la revisión del administrador.';
            }
        }
    }

    $st->execute([$id]);
    $s = $st->fetch();
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Solicitud #<?= $id ?> · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php
if ($esProf)      require __DIR__ . '/partials/nav_profesional.php';
elseif ($esAdmin) require __DIR__ . '/partials/nav_admin.php';
else              require __DIR__ . '/partials/nav_vecino.php';
?>
<main class="panel">
  <h1>Solicitud #<?= $id ?></h1>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>
  <?php if ($error): ?><p class="error"><?= htmlspecialchars($error) ?></p><?php endif; ?>

  <dl class="detalle">
    <dt>Vecino</dt><dd><?= htmlspecialchars($s['vecino']) ?></dd>
    <dt>Profesional</dt><dd><?= htmlspecialchars($s['profesional']) ?></dd>
    <dt>Descripción</dt><dd><?= nl2br(htmlspecialchars($s['descripcion'])) ?></dd>
    <dt>Estado</dt><dd><span class="estado estado-<?= $s['estado'] ?>"><?= $s['estado'] ?></span></dd>
    <dt>Método de pago</dt><dd><?= htmlspecialchars($s['metodo_pago']) ?></dd>
    <dt>Monto acordado</dt><dd><?= $s['monto_acordado'] !== null ? '$' . number_format((float) $s['monto_acordado'], 2) : 'Por definir' ?></dd>
    <?php if ($s['referencia']): ?>
      <dt>Orden</dt><dd><?= htmlspecialchars($s['referencia']) ?> · <?= htmlspecialchars($s['estado_pago']) ?></dd>
      <dt>Comisión</dt><dd>$<?= number_format((float) $s['comision'], 2) ?></dd>
    <?php endif; ?>
  </dl>

  <form method="post" class="acciones">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">

    <?php if ($esVecino && !$s['orden_id'] && $s['monto_acordado'] !== null && !in_array($s['estado'], ['cancelada','completada'], true)): ?>
      <button class="btn" name="accion" value="pagar">Pagar $<?= number_format((float) $s['monto_acordado'], 2) ?></button>
    <?php endif; ?>

    <?php if ($esVecino && $s['estado_pago'] === 'retenido'): ?>
      <button class="btn" name="accion" value="liberar">Confirmar trabajo hecho y liberar pago</button>
    <?php endif; ?>

    <?php if ($esVecino && in_array($s['estado'], ['pendiente','aceptada'], true)): ?>
      <button class="btn secundario" name="accion" value="cancelar">Cancelar solicitud</button>
    <?php endif; ?>

    <?php if ($esProf && $s['estado'] === 'pendiente'): ?>
      <label>Monto acordado (USD)
        <input name="monto" inputmode="decimal" placeholder="0.00">
      </label>
      <button class="btn" name="accion" value="aceptar">Aceptar</button>
      <button class="btn secundario" name="accion" value="rechazar">Rechazar</button>
    <?php endif; ?>
  </form>

  <?php if ($esVecino && $s['estado'] === 'completada'): ?>
    <section class="resena-form">
      <h2>Calificar el servicio</h2>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
        <input type="hidden" name="accion" value="resena">
        <label>Calificación
          <select name="calificacion" required>
            <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> ★</option><?php endfor; ?>
          </select>
        </label>
        <label>Comentario <textarea name="comentario" rows="3"></textarea></label>
        <label>Imagen de la reseña (opcional)
          <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp,image/gif">
        </label>
        <label>O URL https de imagen
          <input type="url" name="imagen_url">
        </label>
        <label>Texto alternativo
          <input name="texto_alt" maxlength="160">
        </label>
        <button class="btn">Enviar reseña</button>
      </form>
    </section>
  <?php endif; ?>

  <?php if ($s['estado_pago'] === 'retenido' && $esVecino): ?>
    <p class="nota">El dinero queda retenido por ServiBarrio hasta que confirmes que el trabajo está hecho.
      Si algo sale mal, abre un <a href="reclamo_abrir.php?solicitud=<?= $id ?>">reclamo</a>.</p>
  <?php endif; ?>
</main>
</body>
</html>
