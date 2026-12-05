<?php
declare(strict_types=1);
require __DIR__ . '/src/Database.php';
require __DIR__ . '/src/Auth.php';
require __DIR__ . '/src/Adjunto.php';

Auth::exigirSesion();
$u = Auth::usuario();
$pdo = Database::get();
$id = (int) ($_GET['id'] ?? 0);

$st = $pdo->prepare(
    'SELECT x.*, a.profesional_id, p.usuario_id
       FROM ascensos_archivos x
       JOIN ascensos a     ON a.id = x.ascenso_id
       JOIN profesionales p ON p.id = a.profesional_id
      WHERE x.id = ?'
);
$st->execute([$id]);
$doc = $st->fetch();

$esAdmin = $u['rol'] === 'admin';
$esDueno = $doc && (int) $doc['usuario_id'] === (int) $u['id'];
if (!$doc || (!$esAdmin && !$esDueno)) {
    http_response_code(404);
    require __DIR__ . '/partials/404.php';
    exit;
}

$ruta = realpath(__DIR__ . '/' . $doc['ruta']);
$base = realpath(__DIR__ . '/uploads');
if ($ruta === false || $base === false || !str_starts_with($ruta, $base . DIRECTORY_SEPARATOR) || !is_file($ruta)) {
    http_response_code(404);
    require __DIR__ . '/partials/404.php';
    exit;
}

$permitidos = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
$mime = in_array($doc['mime'], $permitidos, true) ? $doc['mime'] : 'application/octet-stream';
$nombre = preg_replace('/[^A-Za-z0-9._() \-]/u', '_', $doc['nombre_original']) ?: 'archivo';

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($ruta));
header('Content-Disposition: inline; filename="' . $nombre . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($ruta);
