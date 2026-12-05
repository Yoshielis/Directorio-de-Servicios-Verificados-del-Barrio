<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
Auth::exigirRol('admin');

$pdo = Database::get();
$stats = [
    'usuarios'      => (int) $pdo->query('SELECT COUNT(*) FROM usuarios WHERE activo = 1')->fetchColumn(),
    'profesionales' => (int) $pdo->query('SELECT COUNT(*) FROM profesionales WHERE estado = "publicado"')->fetchColumn(),
    'solicitudes'   => (int) $pdo->query('SELECT COUNT(*) FROM solicitudes')->fetchColumn(),
    'retenido'      => (float) $pdo->query('SELECT COALESCE(SUM(monto),0) FROM ordenes_pago WHERE estado = "retenido"')->fetchColumn(),
    'ascensos'      => (int) $pdo->query('SELECT COUNT(*) FROM ascensos WHERE estado = "pendiente"')->fetchColumn(),
    'reclamos'      => (int) $pdo->query('SELECT COUNT(*) FROM reclamos WHERE estado = "abierto"')->fetchColumn(),
    'resenas'       => (int) $pdo->query('SELECT COUNT(*) FROM resenas WHERE estado = "pendiente"')->fetchColumn(),
];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Panel administrativo</h1>
  <ul class="metricas">
    <li><strong><?= $stats['usuarios'] ?></strong> usuarios activos</li>
    <li><strong><?= $stats['profesionales'] ?></strong> perfiles publicados</li>
    <li><strong><?= $stats['solicitudes'] ?></strong> solicitudes</li>
    <li><strong>$<?= number_format($stats['retenido'], 2) ?></strong> retenido en pagos</li>
    <li><strong><?= $stats['ascensos'] ?></strong> ascensos pendientes</li>
    <li><strong><?= $stats['reclamos'] ?></strong> reclamos abiertos</li>
    <li><strong><?= $stats['resenas'] ?></strong> reseñas por moderar</li>
  </ul>
</main>
</body>
</html>
