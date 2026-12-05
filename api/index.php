<?php
declare(strict_types=1);
require __DIR__ . '/../src/Database.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/Validador.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function responder(int $codigo, array $cuerpo): never
{
    http_response_code($codigo);
    echo json_encode($cuerpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function entrada(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) return [];
    $d = json_decode($raw, true);
    if (!is_array($d)) responder(400, ['error' => 'JSON inválido.']);
    return $d;
}

$metodo  = $_SERVER['REQUEST_METHOD'];
$ruta    = trim($_SERVER['PATH_INFO'] ?? '', '/');
$partes  = $ruta === '' ? [] : explode('/', $ruta);
if (($partes[0] ?? '') === 'v1') {
    array_shift($partes); // Soporta /api/v1/... además de /api/index.php/v1/...
}
$recurso = $partes[0] ?? '';
$id      = isset($partes[1]) && ctype_digit($partes[1]) ? (int) $partes[1] : null;
$pdo     = Database::get();
$auth    = Auth::usuarioApi();

try {
    switch ($recurso) {

        case 'auth':
            if ($metodo !== 'POST') responder(405, ['error' => 'Método no permitido.']);
            $d = entrada();
            $email = is_string($d['email'] ?? null) ? $d['email'] : '';
            $password = is_string($d['password'] ?? null) ? $d['password'] : '';
            $st = $pdo->prepare('SELECT id, password_hash, activo, email_confirmado FROM usuarios WHERE email = ?');
            $st->execute([$email]);
            $u = $st->fetch();
            if (!$u || !password_verify($password, $u['password_hash'])) {
                responder(401, ['error' => 'Credenciales inválidas.']);
            }
            if (!$u['activo'] || !$u['email_confirmado']) {
                responder(403, ['error' => 'Cuenta inactiva o sin confirmar.']);
            }
            $token = bin2hex(random_bytes(24));
            $pdo->prepare(
                'INSERT INTO api_tokens (usuario_id, token_hash, expira_en)
                 VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 12 HOUR))'
            )->execute([$u['id'], hash('sha256', $token)]);
            responder(201, ['token' => $token, 'expira_en_horas' => 12]);

        case 'profesionales':
            if ($metodo === 'GET' && $id === null) {
                $q = trim($_GET['q'] ?? '');
                $categoria = (int) ($_GET['categoria'] ?? 0);
                $sql = 'SELECT p.id, u.nombre, c.nombre AS categoria, p.nivel, p.zona, COALESCE((SELECT MIN(s.precio) FROM servicios s WHERE s.profesional_id = p.id AND s.activo = 1), 0.00) AS tarifa_desde
                          FROM profesionales p
                          JOIN usuarios u   ON u.id = p.usuario_id
                          JOIN categorias c ON c.id = p.categoria_id
                         WHERE p.estado = "publicado" AND u.activo = 1 AND u.email_confirmado = 1';
                $params = [];
                if ($q !== '') {
                    $sql .= ' AND (u.nombre LIKE ? OR c.nombre LIKE ? OR p.zona LIKE ?)';
                    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
                }
                if ($categoria > 0) {
                    $sql .= ' AND p.categoria_id = ?';
                    $params[] = $categoria;
                }
                $sql .= ' ORDER BY p.nivel DESC, p.id DESC LIMIT 100';
                $st = $pdo->prepare($sql);
                $st->execute($params);
                responder(200, ['data' => $st->fetchAll()]);
            }

            if ($metodo === 'GET' && $id !== null) {
                $st = $pdo->prepare(
                    'SELECT p.id, u.nombre, c.nombre AS categoria, p.nivel, p.zona, p.descripcion,
                            COALESCE((SELECT MIN(s.precio) FROM servicios s WHERE s.profesional_id = p.id AND s.activo = 1), 0.00) AS tarifa_desde, p.estado
                       FROM profesionales p
                       JOIN usuarios u   ON u.id = p.usuario_id
                       JOIN categorias c ON c.id = p.categoria_id
                      WHERE p.id = ? AND p.estado = "publicado"
                        AND u.activo = 1 AND u.email_confirmado = 1'
                );
                $st->execute([$id]);
                $p = $st->fetch();
                if (!$p) responder(404, ['error' => 'Profesional no encontrado.']);
                $sv = $pdo->prepare('SELECT id, titulo, precio, activo FROM servicios WHERE profesional_id = ? AND activo = 1');
                $sv->execute([$id]);
                $p['servicios'] = $sv->fetchAll();
                responder(200, ['data' => $p]);
            }
            responder(405, ['error' => 'Método no permitido.']);

        case 'solicitudes':
            if (!$auth) responder(401, ['error' => 'Token requerido.']);

            if ($metodo === 'GET' && $id === null) {
                $sql = 'SELECT s.id, s.estado, s.descripcion, s.creado_en, p.id AS profesional_id
                          FROM solicitudes s
                          JOIN profesionales p ON p.id = s.profesional_id';
                $params = [];
                if ($auth['rol'] === 'vecino') {
                    $sql .= ' WHERE s.usuario_id = ?';
                    $params[] = $auth['id'];
                } elseif ($auth['rol'] === 'profesional') {
                    $sql .= ' WHERE p.usuario_id = ?';
                    $params[] = $auth['id'];
                }
                $sql .= ' ORDER BY s.creado_en DESC LIMIT 100';
                $st = $pdo->prepare($sql);
                $st->execute($params);
                responder(200, ['data' => $st->fetchAll()]);
            }

            if ($metodo === 'GET' && $id !== null) {
                $st = $pdo->prepare(
                    'SELECT s.*, p.usuario_id AS prof_usuario FROM solicitudes s
                       JOIN profesionales p ON p.id = s.profesional_id WHERE s.id = ?'
                );
                $st->execute([$id]);
                $s = $st->fetch();
                if (!$s) responder(404, ['error' => 'Solicitud no encontrada.']);
                $propio = (int) $s['usuario_id'] === (int) $auth['id']
                       || (int) $s['prof_usuario'] === (int) $auth['id'];
                if (!$propio && $auth['rol'] !== 'admin') responder(403, ['error' => 'Sin permisos.']);
                unset($s['prof_usuario']);
                responder(200, ['data' => $s]);
            }

            if ($metodo === 'POST') {
                if ($auth['rol'] !== 'vecino') responder(403, ['error' => 'Solo un vecino puede crear solicitudes.']);
                $d = entrada();
                $pid = filter_var($d['profesional_id'] ?? null, FILTER_VALIDATE_INT);
                $descripcion = is_string($d['descripcion'] ?? null) ? trim($d['descripcion']) : '';
                $v = (new Validador())
                    ->requerido('profesional_id', $pid ? (string) $pid : '')
                    ->requerido('descripcion', $descripcion)
                    ->minimo('descripcion', $descripcion, 20);
                if ($v->errores()) responder(422, ['errores' => $v->errores()]);

                $st = $pdo->prepare(
                    'SELECT id FROM profesionales WHERE id = ? AND estado = "publicado" AND acepta_solicitudes = 1'
                );
                $st->execute([$pid]);
                if (!$st->fetch()) responder(422, ['errores' => ['profesional_id' => 'Profesional no disponible.']]);

                $pdo->prepare(
                    'INSERT INTO solicitudes (usuario_id, profesional_id, descripcion, estado)
                     VALUES (?, ?, ?, "pendiente")'
                )->execute([$auth['id'], $pid, $descripcion]);

                responder(201, ['data' => ['id' => (int) $pdo->lastInsertId(), 'estado' => 'pendiente']]);
            }

            if ($metodo === 'PATCH' && $id !== null) {
                $d = entrada();
                $estado = $d['estado'] ?? '';
                $validos = ['aceptada','rechazada','completada','cancelada'];
                if (!in_array($estado, $validos, true)) {
                    responder(422, ['errores' => ['estado' => 'Estado no válido.']]);
                }
                $st = $pdo->prepare(
                    'SELECT s.usuario_id, p.usuario_id AS prof_usuario FROM solicitudes s
                       JOIN profesionales p ON p.id = s.profesional_id WHERE s.id = ?'
                );
                $st->execute([$id]);
                $s = $st->fetch();
                if (!$s) responder(404, ['error' => 'Solicitud no encontrada.']);

                $esVecino = (int) $s['usuario_id'] === (int) $auth['id'];
                $esProf   = (int) $s['prof_usuario'] === (int) $auth['id'];
                $permitido = ($esProf && in_array($estado, ['aceptada','rechazada','completada'], true))
                          || ($esVecino && $estado === 'cancelada')
                          || $auth['rol'] === 'admin';
                if (!$permitido) responder(403, ['error' => 'Sin permisos para ese cambio.']);

                // No cancelar una solicitud con dinero retenido: dejaría el pago atrapado.
                if ($estado === 'cancelada') {
                    $so = $pdo->prepare('SELECT id FROM ordenes_pago WHERE solicitud_id = ? AND estado = "retenido"');
                    $so->execute([$id]);
                    if ($so->fetch()) {
                        responder(409, ['error' => 'La solicitud tiene un pago retenido. Abre un reclamo o libera el pago.']);
                    }
                }

                $pdo->prepare('UPDATE solicitudes SET estado = ? WHERE id = ?')->execute([$estado, $id]);
                responder(200, ['data' => ['id' => $id, 'estado' => $estado]]);
            }

            if ($metodo === 'DELETE' && $id !== null) {
                $st = $pdo->prepare('SELECT usuario_id FROM solicitudes WHERE id = ?');
                $st->execute([$id]);
                $s = $st->fetch();
                if (!$s) responder(404, ['error' => 'Solicitud no encontrada.']);
                if ((int) $s['usuario_id'] !== (int) $auth['id'] && $auth['rol'] !== 'admin') {
                    responder(403, ['error' => 'Sin permisos.']);
                }
                $so = $pdo->prepare('SELECT id FROM ordenes_pago WHERE solicitud_id = ? AND estado = "retenido"');
                $so->execute([$id]);
                if ($so->fetch()) {
                    responder(409, ['error' => 'La solicitud tiene un pago retenido. Abre un reclamo o libera el pago.']);
                }
                // Desactivación lógica: se conserva el historial
                $pdo->prepare('UPDATE solicitudes SET estado = "cancelada" WHERE id = ?')->execute([$id]);
                responder(200, ['data' => ['id' => $id, 'estado' => 'cancelada']]);
            }
            responder(405, ['error' => 'Método no permitido.']);

        default:
            responder(404, ['error' => 'Recurso no encontrado.']);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    responder(500, ['error' => 'Error interno del servidor.']);
}
