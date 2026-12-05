<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Validador.php';
Auth::exigirRol('vecino');

$u   = Auth::usuario();
$pdo = Database::get();
$errores = [];

$pid = (int) ($_GET['profesional'] ?? $_POST['profesional_id'] ?? 0);

$st = $pdo->prepare(
    'SELECT p.id, p.descripcion, p.zona, p.nivel, p.estado,
            COALESCE((SELECT MIN(s.precio) FROM servicios s
                       WHERE s.profesional_id = p.id AND s.activo = 1), 0.00) AS precio_base,
            u.nombre, c.nombre AS categoria
       FROM profesionales p
       JOIN usuarios u   ON u.id = p.usuario_id
       JOIN categorias c ON c.id = p.categoria_id
      WHERE p.id = ? AND p.estado = "publicado" AND p.acepta_solicitudes = 1'
);
$st->execute([$pid]);
$prof = $st->fetch();

if (!$prof) {
    http_response_code(404);
    require __DIR__ . '/partials/404.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::validarCsrf($_POST['csrf'] ?? null);

    $descripcion = trim($_POST['descripcion'] ?? '');
    $direccion   = trim($_POST['direccion'] ?? '');
    $fecha       = trim($_POST['fecha'] ?? '');
    $metodo      = $_POST['metodo'] ?? 'efectivo';

    $v = (new Validador())
        ->requerido('descripcion', $descripcion)
        ->minimo('descripcion', $descripcion, 20)
        ->maximo('descripcion', $descripcion, 1500)
        ->requerido('direccion', $direccion)
        ->minimo('direccion', $direccion, 8)
        ->maximo('direccion', $direccion, 200)
        ->fecha('fecha', $fecha, date('Y-m-d'), date('Y-m-d', strtotime('+1 year')));

    if (!in_array($metodo, ['efectivo', 'tarjeta', 'yappy'], true)) {
        $v->agregar('metodo', 'Método de pago no válido.');
    }

    $errores = $v->errores();

    if (!$errores) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare(
                'INSERT INTO solicitudes (usuario_id, profesional_id, descripcion, direccion, fecha_servicio, metodo_pago, estado)
                 VALUES (?,?,?,?,?,?,"pendiente")'
            )->execute([$u['id'], $pid, $descripcion, $direccion, $fecha, $metodo]);

            $sid = (int) $pdo->lastInsertId();
            $pdo->commit();

            header('Location: solicitud_detalle.php?id=' . $sid . '&creada=1');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errores['general'] = 'No se pudo registrar la solicitud. Intenta de nuevo.';
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Solicitar servicio · ServiBarrio</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require __DIR__ . '/partials/nav_vecino.php'; ?>
<main class="panel">
  <h1>Solicitar servicio</h1>

  <section class="tarjeta">
    <h2><?= htmlspecialchars($prof['nombre']) ?>
      <span class="nivel nivel-<?= (int) $prof['nivel'] ?>">Nivel <?= (int) $prof['nivel'] ?></span>
    </h2>
    <p><?= htmlspecialchars($prof['categoria']) ?> · <?= htmlspecialchars($prof['zona']) ?></p>
    <p><?= nl2br(htmlspecialchars($prof['descripcion'])) ?></p>
    <p class="precio">Desde $<?= number_format((float) $prof['precio_base'], 2) ?></p>
  </section>

  <?php if (isset($errores['general'])): ?>
    <p class="error"><?= htmlspecialchars($errores['general']) ?></p>
  <?php endif; ?>

  <form method="post" novalidate>
    <input type="hidden" name="csrf" value="<?= Auth::csrf() ?>">
    <input type="hidden" name="profesional_id" value="<?= $pid ?>">

    <label>Describe el trabajo
      <textarea name="descripcion" rows="5" minlength="20" maxlength="1500" required><?= htmlspecialchars($_POST['descripcion'] ?? '') ?></textarea>
    </label>
    <?php if (isset($errores['descripcion'])): ?>
      <p class="error"><?= htmlspecialchars($errores['descripcion']) ?></p>
    <?php endif; ?>

    <label>Dirección donde se hará el trabajo
      <input name="direccion" maxlength="200" required value="<?= htmlspecialchars($_POST['direccion'] ?? '') ?>">
    </label>
    <?php if (isset($errores['direccion'])): ?>
      <p class="error"><?= htmlspecialchars($errores['direccion']) ?></p>
    <?php endif; ?>

    <label>Fecha del servicio
      <input type="date" name="fecha" required
             min="<?= date('Y-m-d') ?>"
             max="<?= date('Y-m-d', strtotime('+1 year')) ?>"
             value="<?= htmlspecialchars($_POST['fecha'] ?? date('Y-m-d')) ?>">
    </label>
    <?php if (isset($errores['fecha'])): ?>
      <p class="error"><?= htmlspecialchars($errores['fecha']) ?></p>
    <?php endif; ?>

    <label>Método de pago
      <select name="metodo">
        <option value="efectivo">Efectivo (sin comisión)</option>
        <option value="tarjeta">Tarjeta (5 % de comisión)</option>
        <option value="yappy">Yappy (5 % de comisión)</option>
      </select>
    </label>

    <button class="btn">Enviar solicitud</button>
    <a class="btn secundario" href="index.php">Cancelar</a>
  </form>
</main>
</body>
</html>