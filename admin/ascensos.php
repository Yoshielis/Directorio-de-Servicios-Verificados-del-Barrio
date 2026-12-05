<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
Auth::exigirRol('admin');

$pdo = Database::get();
$aviso = $_GET['aviso'] ?? '';

$st = $pdo->query(
    'SELECT a.id, a.nivel_solicitado, a.creado_en,
            p.id AS profesional_id, p.nivel AS nivel_actual, p.zona,
            u.nombre, c.nombre AS categoria,
            (SELECT COUNT(*) FROM ascensos_archivos x WHERE x.ascenso_id = a.id) AS archivos
       FROM ascensos a
       JOIN profesionales p ON p.id = a.profesional_id
       JOIN usuarios u      ON u.id = p.usuario_id
       LEFT JOIN categorias c ON c.id = p.categoria_id
      WHERE a.estado = "pendiente"
      ORDER BY a.creado_en ASC'
);
$pendientes = $st->fetchAll();

$st = $pdo->query(
    'SELECT a.*, u.nombre FROM ascensos a
       JOIN profesionales p ON p.id = a.profesional_id
       JOIN usuarios u      ON u.id = p.usuario_id
      WHERE a.estado <> "pendiente"
      ORDER BY a.revisado_en DESC, a.id DESC LIMIT 15'
);
$revisados = $st->fetchAll();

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
  <title>Ascensos · ServiBarrio</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<?php require __DIR__ . '/../partials/nav_admin.php'; ?>
<main class="panel">
  <h1>Ascensos pendientes</h1>

  <?php if ($aviso !== ''): ?><p class="exito"><?= e($aviso) ?></p><?php endif; ?>

  <?php if (!$pendientes): ?>
    <p class="vacio">No hay solicitudes de ascenso pendientes.</p>
  <?php else: ?>
    <div class="tabla-scroll">
      <table class="tabla">
        <thead>
          <tr>
            <th>Técnico</th>
            <th>Categoría / Zona</th>
            <th>Nivel</th>
            <th>Adjuntos</th>
            <th>Fecha</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($pendientes as $a): ?>
          <tr>
            <td><strong><?= e($a['nombre']) ?></strong></td>
            <td><?= e($a['categoria'] ?? 'Sin categoría') ?> · <?= e($a['zona']) ?></td>
            <td>
              <?= (int) $a['nivel_actual'] ?> (<?= e($niveles[(int) $a['nivel_actual']] ?? '—') ?>)
              <span class="flecha">→</span>
              <strong><?= (int) $a['nivel_solicitado'] ?> (<?= e($niveles[(int) $a['nivel_solicitado']] ?? '—') ?>)</strong>
            </td>
            <td><?= (int) $a['archivos'] > 0 ? (int) $a['archivos'] . ' archivo(s)' : '—' ?></td>
            <td><?= e(date('d/m/Y', strtotime($a['creado_en']))) ?></td>
            <td><a class="btn" href="ascenso_detalle.php?id=<?= (int) $a['id'] ?>">Ver detalles</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <h2>Revisados recientemente</h2>
  <?php if (!$revisados): ?>
    <p class="vacio">Aún no se ha revisado ningún ascenso.</p>
  <?php else: ?>
    <div class="tabla-scroll">
      <table class="tabla">
        <thead><tr><th>Técnico</th><th>Nivel</th><th>Decisión</th><th>Motivo</th><th>Fecha</th></tr></thead>
        <tbody>
        <?php foreach ($revisados as $r): ?>
          <tr>
            <td><?= e($r['nombre']) ?></td>
            <td><?= (int) $r['nivel_solicitado'] ?></td>
            <td><span class="estado estado-<?= e($r['estado']) ?>"><?= e(ucfirst($r['estado'])) ?></span></td>
            <td><?= e($r['nota_admin'] ?? '—') ?></td>
            <td><?= $r['revisado_en'] ? e(date('d/m/Y', strtotime($r['revisado_en']))) : '—' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</main>
</body>
</html>
