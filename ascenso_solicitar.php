<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Validador.php';
require __DIR__ . '/src/Adjunto.php';
Auth::exigirRol('profesional');

$u = Auth::usuario();
$pdo = Database::get();
$st = $pdo->prepare('SELECT * FROM profesionales WHERE usuario_id = ?');
$st->execute([$u['id']]);
$prof = $st->fetch();
if (!$prof) { header('Location: perfil_publicar.php'); exit; }

$errores = [];
$aviso = '';
$niveles = [1=>'Principiante',2=>'Estudiante',3=>'Técnico verificado',4=>'Especialista'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Si el envío supera post_max_size, PHP descarta $_POST y el CSRF parecería
    // "sesión expirada". Mostramos el motivo real.
    $largo = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($largo > 1048576 && !$_POST) {
        $errores['archivos'] = 'El envío es demasiado grande para el servidor. Sube menos archivos o más pequeños (máximo ' . Adjunto::limiteTexto() . ' por archivo).';
    } else {
        Auth::validarCsrf($_POST['csrf'] ?? null);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($errores['archivos'])) {
    $nivel = (int) ($_POST['nivel_solicitado'] ?? 0);
    $just  = trim($_POST['justificacion'] ?? '');

    if ($nivel <= (int) $prof['nivel'] || $nivel > 4) {
        $errores['nivel_solicitado'] = 'Elige un nivel mayor al actual.';
    }
    $v = (new Validador())
        ->requerido('justificacion', $just)
        ->minimo('justificacion', $just, 40)
        ->maximo('justificacion', $just, 2000);
    $errores += $v->errores();

    if (!$errores) {
        $st = $pdo->prepare('SELECT id FROM ascensos WHERE profesional_id = ? AND estado = "pendiente"');
        $st->execute([$prof['id']]);
        if ($st->fetch()) {
            $errores['general'] = 'Ya tienes una solicitud de ascenso pendiente. Espera la respuesta del administrador.';
        } else {
            $guardados = [];
            try {
                $guardados = Adjunto::guardarVarios('archivos', 'ascensos');
            } catch (RuntimeException $e) {
                $errores['archivos'] = $e->getMessage();
            }

            if (!$errores) {
                try {
                    $pdo->beginTransaction();
                    $pdo->prepare('INSERT INTO ascensos (profesional_id, nivel_solicitado, justificacion) VALUES (?,?,?)')
                        ->execute([$prof['id'], $nivel, $just]);
                    $aid = (int) $pdo->lastInsertId();

                    $ins = $pdo->prepare(
                        'INSERT INTO ascensos_archivos (ascenso_id, nombre_original, ruta, mime, tamano)
                         VALUES (?,?,?,?,?)'
                    );
                    foreach ($guardados as $g) {
                        $ins->execute([$aid, $g['nombre'], $g['ruta'], $g['mime'], $g['tamano']]);
                    }
                    $pdo->commit();
                    $aviso = 'Solicitud enviada' . ($guardados ? ' con ' . count($guardados) . ' archivo(s)' : '')
                        . '. Un administrador la revisará.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    foreach ($guardados as $g) {
                        @unlink(__DIR__ . '/' . $g['ruta']);
                    }
                    $errores['general'] = 'No se pudo registrar la solicitud. Intenta de nuevo.';
                }
            }
        }
    }
}

$st = $pdo->prepare(
    'SELECT a.*, (SELECT COUNT(*) FROM ascensos_archivos x WHERE x.ascenso_id = a.id) AS archivos
       FROM ascensos a WHERE a.profesional_id = ? ORDER BY a.id DESC'
);
$st->execute([$prof['id']]);
$historial = $st->fetchAll();

$st = $pdo->prepare('SELECT id FROM ascensos WHERE profesional_id = ? AND estado = "pendiente"');
$st->execute([$prof['id']]);
$pendiente = (bool) $st->fetch();

$misArchivos = [];
if ($historial) {
    $ids = array_map(static fn(array $h): int => (int) $h['id'], $historial);
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT * FROM ascensos_archivos WHERE ascenso_id IN ($marcas) ORDER BY id");
    $st->execute($ids);
    foreach ($st->fetchAll() as $a) {
        $misArchivos[(int) $a['ascenso_id']][] = $a;
    }
}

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
  <title>Solicitar ascenso · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/nav_profesional.php'; ?>
<main class="panel">
  <h1>Solicitar ascenso de nivel</h1>
  <p>Nivel actual: <strong><?= (int) $prof['nivel'] ?> · <?= e($niveles[(int) $prof['nivel']] ?? 'Sin verificar') ?></strong></p>

  <?php if ($aviso): ?><p class="exito"><?= e($aviso) ?></p><?php endif; ?>
  <?php foreach ($errores as $err): ?><p class="error"><?= e($err) ?></p><?php endforeach; ?>

  <?php if ((int) $prof['nivel'] >= 4): ?>
    <p class="aviso">Ya tienes el nivel máximo (Especialista); no hay niveles superiores a los que aspirar.</p>
  <?php elseif ($pendiente): ?>
    <p class="aviso">Ya tienes una solicitud de ascenso pendiente. Te avisaremos cuando el administrador la revise.</p>
  <?php else: ?>
  <section class="tarjeta">
    <form method="post" enctype="multipart/form-data" class="formulario">
      <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">

      <label>Nivel solicitado
        <select name="nivel_solicitado">
          <?php foreach ($niveles as $n => $lbl): if ($n <= (int) $prof['nivel']) continue; ?>
            <option value="<?= $n ?>" <?= (int) ($_POST['nivel_solicitado'] ?? 0) === $n ? 'selected' : '' ?>>
              <?= $n ?> · <?= e($lbl) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Justificación (experiencia, documentos, referencias)
        <textarea name="justificacion" rows="6" maxlength="2000" required><?= e($_POST['justificacion'] ?? '') ?></textarea>
      </label>

      <label>Documentos o fotos de respaldo (opcional)
        <input type="file" name="archivos[]" multiple
               accept="application/pdf,image/jpeg,image/png,image/webp">
      </label>
      <p class="nota">
        Hasta <?= Adjunto::MAX_ARCHIVOS ?> archivos, <?= e(Adjunto::tiposTexto()) ?>,
        máximo <?= e(Adjunto::limiteTexto()) ?> por archivo (límite del servidor).
      </p>
      <button class="btn">Enviar solicitud</button>
    </form>
  </section>
  <?php endif; ?>

  <h2>Historial</h2>
  <?php if (!$historial): ?>
    <p class="vacio">Todavía no has solicitado un ascenso.</p>
  <?php else: ?>
    <div class="tabla-scroll">
      <table class="tabla">
        <thead>
          <tr><th>Nivel</th><th>Estado</th><th>Respuesta del administrador</th><th>Adjuntos</th><th>Fecha</th></tr>
        </thead>
        <tbody>
        <?php foreach ($historial as $h): ?>
          <tr>
            <td><?= (int) $h['nivel_solicitado'] ?> · <?= e($niveles[(int) $h['nivel_solicitado']] ?? '') ?></td>
            <td><span class="estado estado-<?= e($h['estado']) ?>"><?= e(ucfirst($h['estado'])) ?></span></td>
            <td>
              <?php if ($h['estado'] === 'rechazado'): ?>
                <strong class="texto-rechazo">Motivo:</strong>
                <?= e($h['nota_admin'] !== null && $h['nota_admin'] !== '' ? $h['nota_admin'] : 'Sin motivo registrado.') ?>
              <?php elseif ($h['estado'] === 'aprobado'): ?>
                <?= e($h['nota_admin'] !== null && $h['nota_admin'] !== '' ? $h['nota_admin'] : 'Aprobado.') ?>
              <?php else: ?>
                <span class="estado estado-pendiente">En revisión</span>
              <?php endif; ?>
            </td>
            <td>
              <?php $docs = $misArchivos[(int) $h['id']] ?? []; ?>
              <?php if (!$docs): ?>
                —
              <?php else: ?>
                <ul class="lista-archivos">
                  <?php foreach ($docs as $d): ?>
                    <li><a href="descargar_ascenso.php?id=<?= (int) $d['id'] ?>"><?= e($d['nombre_original']) ?></a>
                      <span class="tenue">(<?= e(Adjunto::formatearTamano((int) $d['tamano'])) ?>)</span></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </td>
            <td><?= e(date('d/m/Y', strtotime($h['creado_en']))) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>
</body>
</html>
