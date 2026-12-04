<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Validador.php';
Auth::exigirRol('profesional');

$u = Auth::usuario();
$pdo = Database::get();
$st = $pdo->prepare('SELECT * FROM profesionales WHERE usuario_id = ?');
$st->execute([$u['id']]);
$prof = $st->fetch();
if (!$prof) { header('Location: perfil_publicar.php'); exit; }

$errores = [];
$aviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);
    $nivel = (int) ($_POST['nivel_solicitado'] ?? 0);
    $just  = trim($_POST['justificacion'] ?? '');

    if ($nivel <= (int) $prof['nivel'] || $nivel > 4) $errores['nivel_solicitado'] = 'Elige un nivel mayor al actual.';
    $v = (new Validador())->requerido('justificacion', $just)->minimo('justificacion', $just, 40);
    $errores += $v->errores();

    if (!$errores) {
        $st = $pdo->prepare('SELECT id FROM ascensos WHERE profesional_id = ? AND estado = ?');
        $st->execute([$prof['id'], 'pendiente']);
        if ($st->fetch()) {
            $errores['general'] = 'Ya tienes una solicitud de ascenso pendiente.';
        } else {
            $pdo->prepare('INSERT INTO ascensos (profesional_id, nivel_solicitado, justificacion) VALUES (?,?,?)')
                ->execute([$prof['id'], $nivel, $just]);
            $aviso = 'Solicitud enviada. Un administrador la revisará.';
        }
    }
}

$st = $pdo->prepare('SELECT * FROM ascensos WHERE profesional_id = ? ORDER BY id DESC');
$st->execute([$prof['id']]);
$historial = $st->fetchAll();
$niveles = [1=>'Principiante',2=>'Estudiante',3=>'Técnico verificado',4=>'Especialista'];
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
  <p>Nivel actual: <strong><?= (int) $prof['nivel'] ?> · <?= $niveles[(int) $prof['nivel']] ?? 'Sin verificar' ?></strong></p>
  <?php if ($aviso): ?><p class="exito"><?= htmlspecialchars($aviso) ?></p><?php endif; ?>
  <?php foreach ($errores as $e): ?><p class="error"><?= htmlspecialchars($e) ?></p><?php endforeach; ?>

  <form method="post">
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <label>Nivel solicitado
      <select name="nivel_solicitado">
        <?php foreach ($niveles as $n => $lbl): if ($n <= (int) $prof['nivel']) continue; ?>
          <option value="<?= $n ?>"><?= $n ?> · <?= $lbl ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Justificación (experiencia, documentos, referencias)
      <textarea name="justificacion" rows="6" required></textarea>
    </label>
    <button class="btn">Enviar solicitud</button>
  </form>

  <h2>Historial</h2>
  <table class="tabla">
    <thead><tr><th>Nivel</th><th>Estado</th><th>Nota</th><th>Fecha</th></tr></thead>
    <tbody>
    <?php foreach ($historial as $h): ?>
      <tr>
        <td><?= (int) $h['nivel_solicitado'] ?></td>
        <td><?= htmlspecialchars($h['estado']) ?></td>
        <td><?= htmlspecialchars((string) $h['nota_admin']) ?></td>
        <td><?= htmlspecialchars($h['creado_en']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</main>
</body>
</html>
