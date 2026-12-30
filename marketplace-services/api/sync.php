<?php
/**
 * API de sincronización para la app Android.
 * Ubicación: marketplace/api/sync.php
 *
 * Un solo endpoint (POST + JSON) con dos operaciones:
 *
 *   op = "login"  -> { tipo, correo, password_hash }
 *                    devuelve un token y los datos del usuario.
 *
 *   op = "sync"   -> { token, acciones: [ {uid, accion, datos}, ... ] }
 *                    1) aplica en orden las acciones que la app hizo (sin conexión o no),
 *                       con las MISMAS reglas que la web (includes/pedidos.php, ratings.php);
 *                    2) devuelve una "foto" actual de todo lo que el usuario necesita ver:
 *                       perfil, pedidos, historial, calificaciones, notificaciones y ranking.
 *
 * El MySQL del XAMPP es siempre la base verdadera; la app solo guarda una copia en SQLite.
 * Cada acción lleva un "uid" único: si la app reintenta, el servidor no la repite.
 *
 * Las tablas auxiliares (api_tokens, api_acciones) se crean solas la primera vez.
 */

ob_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/ratings.php';
ini_set('display_errors', '0');

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido']);
}
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    responder(400, ['ok' => false, 'error' => 'JSON inválido']);
}

// ---------------------------------------------------------------------
// Tablas auxiliares
// ---------------------------------------------------------------------
$conexion->exec("
    CREATE TABLE IF NOT EXISTS api_tokens (
        token CHAR(64) PRIMARY KEY,
        tipo ENUM('cliente','tecnico') NOT NULL,
        id_usuario INT NOT NULL,
        creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
$conexion->exec("
    CREATE TABLE IF NOT EXISTS api_acciones (
        uid VARCHAR(64) PRIMARY KEY,
        resultado VARCHAR(255) DEFAULT NULL,
        creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");
asegurarEstadoCancelado($conexion);

const ESPECIALIDADES_PEDIDO = ['Electricista', 'Gasista', 'Plomero', 'Pintor', 'Cerrajero', 'Otro'];
const HORAS_PEDIDO = [
    '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '12:30',
    '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30', '18:00', '18:30',
];

// ---------------------------------------------------------------------
// Perfil del usuario
// ---------------------------------------------------------------------
function cargarUsuario(PDO $c, string $tipo, int $id): ?array
{
    if ($tipo === 'tecnico') {
        $st = $c->prepare('SELECT * FROM solicitud WHERE id_solicitud = :id');
        $st->execute([':id' => $id]);
        $u = $st->fetch(PDO::FETCH_ASSOC);
        if (!$u) {
            return null;
        }
        return [
            'tipo' => 'tecnico', 'id' => (int) $u['id_solicitud'],
            'nombre' => $u['nombre'], 'apellido' => $u['apellido'], 'dni' => (string) $u['DNI'],
            'correo' => $u['correo'], 'telefono' => '', 'direccion' => '',
            'especialidades' => $u['especialidades'] ?? '', 'zonas' => $u['zonas_trabajo'] ?? '',
            'sobre_mi' => $u['sobre_mi'] ?? '',
            'rating_promedio' => $u['rating_promedio'] !== null ? (float) $u['rating_promedio'] : null,
            'rating_cantidad' => (int) $u['rating_cantidad'],
        ];
    }
    $st = $c->prepare('SELECT * FROM clientes WHERE id_cliente = :id');
    $st->execute([':id' => $id]);
    $u = $st->fetch(PDO::FETCH_ASSOC);
    if (!$u) {
        return null;
    }
    return [
        'tipo' => 'cliente', 'id' => (int) $u['id_cliente'],
        'nombre' => $u['nombre'], 'apellido' => $u['apellido'], 'dni' => (string) $u['DNI'],
        'correo' => $u['correo'], 'telefono' => $u['telefono'] ?? '', 'direccion' => $u['direccion'] ?? '',
        'especialidades' => '', 'zonas' => '',
        'sobre_mi' => $u['sobre_mi'] ?? '',
        'rating_promedio' => $u['rating_promedio'] !== null ? (float) $u['rating_promedio'] : null,
        'rating_cantidad' => (int) $u['rating_cantidad'],
    ];
}

// ---------------------------------------------------------------------
// LOGIN
// ---------------------------------------------------------------------
if (($in['op'] ?? '') === 'login') {
    $tipo   = ($in['tipo'] ?? 'cliente') === 'tecnico' ? 'tecnico' : 'cliente';
    $correo = filter_var(strtolower(trim($in['correo'] ?? '')), FILTER_SANITIZE_EMAIL);
    $hash   = strtolower(trim($in['password_hash'] ?? ''));
    if ($correo === '' || $hash === '') {
        responder(422, ['ok' => false, 'error' => 'Por favor ingrese todos los datos.']);
    }
    try {
        if ($tipo === 'tecnico') {
            $st = $conexion->prepare('SELECT id_solicitud AS id FROM solicitud WHERE correo = :c AND `contraseña` = :p LIMIT 1');
        } else {
            $st = $conexion->prepare('SELECT id_cliente AS id FROM clientes WHERE correo = :c AND `contraseña` = :p LIMIT 1');
        }
        $st->execute([':c' => $correo, ':p' => $hash]);
        $fila = $st->fetch(PDO::FETCH_ASSOC);
        if (!$fila) {
            responder(401, ['ok' => false, 'error' => 'Correo o contraseña incorrectos.']);
        }
        $token = bin2hex(random_bytes(32));
        $conexion->prepare('INSERT INTO api_tokens (token, tipo, id_usuario) VALUES (:t, :tipo, :id)')
                 ->execute([':t' => $token, ':tipo' => $tipo, ':id' => (int) $fila['id']]);
        responder(200, ['ok' => true, 'token' => $token, 'usuario' => cargarUsuario($conexion, $tipo, (int) $fila['id'])]);
    } catch (Throwable $e) {
        responder(500, ['ok' => false, 'error' => 'Error al validar los datos.']);
    }
}

// ---------------------------------------------------------------------
// SYNC: validar token
// ---------------------------------------------------------------------
if (($in['op'] ?? '') !== 'sync') {
    responder(400, ['ok' => false, 'error' => 'Operación desconocida']);
}
$st = $conexion->prepare('SELECT tipo, id_usuario FROM api_tokens WHERE token = :t');
$st->execute([':t' => (string) ($in['token'] ?? '')]);
$sesion = $st->fetch(PDO::FETCH_ASSOC);
if (!$sesion) {
    responder(401, ['ok' => false, 'error' => 'Sesión vencida, volvé a ingresar.']);
}
$TIPO = $sesion['tipo'];
$ID   = (int) $sesion['id_usuario'];

// ---------------------------------------------------------------------
// ACCIONES (mismas reglas que la web)
// ---------------------------------------------------------------------
class ErrorNegocio extends Exception {}

function nombreCliente(PDO $c, int $id): string
{
    $st = $c->prepare('SELECT CONCAT(nombre, " ", apellido) FROM clientes WHERE id_cliente = :id');
    $st->execute([':id' => $id]);
    return (string) $st->fetchColumn();
}

function bloquearPedido(PDO $c, int $idPedido): array
{
    $st = $c->prepare('SELECT * FROM pedidos WHERE id_pedido = :id FOR UPDATE');
    $st->execute([':id' => $idPedido]);
    $p = $st->fetch(PDO::FETCH_ASSOC);
    if (!$p) {
        throw new ErrorNegocio('Ese pedido ya no existe.');
    }
    return $p;
}

function ejecutarAccion(PDO $c, string $TIPO, int $ID, string $accion, array $d): void
{
    $idPedido = (int) ($d['id_pedido'] ?? 0);

    switch ($accion) {

        // ---------------- CLIENTE ----------------
        case 'crear_pedido':
            if ($TIPO !== 'cliente') throw new ErrorNegocio('Solo un cliente puede pedir un servicio.');
            $esp    = trim($d['especialidad'] ?? '');
            $titulo = trim($d['titulo'] ?? '');
            $prob   = trim($d['problema'] ?? '');
            $fecha  = trim($d['fecha_visita'] ?? '');
            $hora   = trim($d['hora_visita'] ?? '');
            $dir    = trim($d['direccion_visita'] ?? '');
            if (!in_array($esp, ESPECIALIDADES_PEDIDO, true)) throw new ErrorNegocio('Especialidad inválida.');
            if ($titulo === '' || mb_strlen($titulo) > 150)   throw new ErrorNegocio('El título es obligatorio (máx. 150 caracteres).');
            if ($prob === '')                                 throw new ErrorNegocio('Contanos el problema.');
            $f = DateTime::createFromFormat('Y-m-d', $fecha);
            if (!$f || $f->format('Y-m-d') !== $fecha || $fecha < date('Y-m-d') || $fecha > date('Y-m-d', strtotime('+1 year'))) {
                throw new ErrorNegocio('Elegí un día válido (desde hoy hasta dentro de un año).');
            }
            if (!in_array($hora, HORAS_PEDIDO, true))         throw new ErrorNegocio('Elegí un horario válido.');
            if ($dir === '')                                  throw new ErrorNegocio('Ingresá la dirección de la visita.');
            // Tiene que haber al menos un técnico que ofrezca esa especialidad (igual que en la web).
            $hayTecnico = false;
            foreach ($c->query('SELECT especialidades FROM solicitud')->fetchAll(PDO::FETCH_COLUMN) as $espTec) {
                if (tecnicoOfrece($espTec, $esp)) { $hayTecnico = true; break; }
            }
            if (!$hayTecnico) throw new ErrorNegocio('Por ahora no hay técnicos disponibles para esa especialidad.');

            $c->beginTransaction();
            $c->prepare('
                INSERT INTO pedidos (id_cliente, especialidad, titulo, problema, fecha_visita, hora_visita, direccion_visita)
                VALUES (:c, :e, :t, :p, :f, :h, :d)
            ')->execute([':c' => $ID, ':e' => $esp, ':t' => $titulo, ':p' => $prob, ':f' => $fecha, ':h' => $hora, ':d' => $dir]);
            registrarHistorial($c, (int) $c->lastInsertId(), 'pendiente');
            $c->commit();
            return;

        case 'cancelar_pedido':
            if ($TIPO !== 'cliente') throw new ErrorNegocio('Acción no permitida.');
            $c->beginTransaction();
            $p = bloquearPedido($c, $idPedido);
            if ((int) $p['id_cliente'] !== $ID) throw new ErrorNegocio('Ese pedido no es tuyo.');
            if (!in_array($p['estado'], ['pendiente', 'por_confirmar', 'aceptado'], true)) {
                throw new ErrorNegocio('Este pedido ya está en camino o finalizó, no se puede cancelar.');
            }
            $c->prepare('UPDATE pedidos SET estado = "cancelado" WHERE id_pedido = :p')->execute([':p' => $idPedido]);
            registrarHistorial($c, $idPedido, 'cancelado', $p['id_tecnico'] ? (int) $p['id_tecnico'] : null);
            if (!empty($p['id_tecnico'])) {
                crearNotificacion($c, 'tecnico', (int) $p['id_tecnico'], 'danger', 'Pedido cancelado',
                    'El cliente canceló «' . $p['titulo'] . '».', BASE_URL . '/tecnico/trabajos.php', 'Ver trabajos');
            }
            $c->commit();
            return;

        case 'responder_pedido': // el cliente acepta o rechaza al técnico que tomó el pedido
            if ($TIPO !== 'cliente') throw new ErrorNegocio('Acción no permitida.');
            $resp = $d['respuesta'] ?? '';
            if (!in_array($resp, ['aceptar', 'rechazar'], true)) throw new ErrorNegocio('Respuesta inválida.');
            $c->beginTransaction();
            $p = bloquearPedido($c, $idPedido);
            if ((int) $p['id_cliente'] !== $ID) throw new ErrorNegocio('Ese pedido no es tuyo.');
            if ($p['estado'] !== 'por_confirmar' || empty($p['id_tecnico'])) {
                throw new ErrorNegocio('Este pedido ya no espera tu respuesta.');
            }
            $idTec = (int) $p['id_tecnico'];
            if ($resp === 'aceptar') {
                $c->prepare('UPDATE pedidos SET estado = "aceptado" WHERE id_pedido = :p')->execute([':p' => $idPedido]);
                registrarHistorial($c, $idPedido, 'aceptado', $idTec);
                $cuando = !empty($p['fecha_visita'])
                    ? ' para el ' . date('d/m/Y', strtotime($p['fecha_visita'])) . ' a las ' . substr($p['hora_visita'], 0, 5) . ' hs' : '';
                crearNotificacion($c, 'tecnico', $idTec, 'success', '¡El cliente te aceptó!',
                    nombreCliente($c, $ID) . ' confirmó que vas a atender «' . $p['titulo'] . '»' . $cuando
                    . '. Ya podés avisar cuando salgas hacia el lugar.', BASE_URL . '/tecnico/trabajos.php', 'Ver trabajo');
            } else {
                excluirTecnicoDePedido($c, $idPedido, $idTec);
                $c->prepare('UPDATE pedidos SET id_tecnico = NULL, estado = "pendiente" WHERE id_pedido = :p')->execute([':p' => $idPedido]);
                registrarHistorial($c, $idPedido, 'pendiente');
                crearNotificacion($c, 'tecnico', $idTec, 'warning', 'El cliente no aceptó tu postulación',
                    'El cliente decidió no continuar con «' . $p['titulo'] . '». El pedido volvió a quedar disponible para otros.',
                    BASE_URL . '/tecnico/home.php', 'Ver pedidos');
            }
            $c->commit();
            return;

        // ---------------- TÉCNICO ----------------
        case 'tomar_pedido':
        case 'ocultar_pedido':
            if ($TIPO !== 'tecnico') throw new ErrorNegocio('Acción no permitida.');
            $c->beginTransaction();
            $p = bloquearPedido($c, $idPedido);
            [$cond, $params] = condicionPedidosAbiertos($c, $ID);
            $stAb = $c->prepare("SELECT 1 FROM pedidos p WHERE p.id_pedido = :ab_pedido AND $cond");
            $stAb->execute($params + [':ab_pedido' => $idPedido]);
            if (!$stAb->fetchColumn()) {
                throw new ErrorNegocio('Este pedido ya no está disponible: otro técnico lo tomó o cambió.');
            }
            if ($accion === 'tomar_pedido') {
                $c->prepare('UPDATE pedidos SET id_tecnico = :t, estado = "por_confirmar", aviso_cliente = 1 WHERE id_pedido = :p')
                  ->execute([':t' => $ID, ':p' => $idPedido]);
                registrarHistorial($c, $idPedido, 'por_confirmar', $ID);
            } else {
                excluirTecnicoDePedido($c, $idPedido, $ID);
            }
            $c->commit();
            return;

        case 'avanzar_pedido':
            if ($TIPO !== 'tecnico') throw new ErrorNegocio('Acción no permitida.');
            $c->beginTransaction();
            $p = bloquearPedido($c, $idPedido);
            $esMio  = $p['id_tecnico'] !== null && (int) $p['id_tecnico'] === $ID;
            $avance = $esMio ? avanceTecnico($p['estado']) : null;
            if ($avance === null || ($d['desde'] ?? '') !== $p['estado']) {
                throw new ErrorNegocio('Ese trabajo no está en una etapa que puedas avanzar (o ya la actualizaste).');
            }
            $nuevo = $avance['siguiente'];
            $c->prepare('UPDATE pedidos SET estado = :e, aviso_cliente = 1 WHERE id_pedido = :p')->execute([':e' => $nuevo, ':p' => $idPedido]);
            registrarHistorial($c, $idPedido, $nuevo, $ID);
            $msg = [
                'en_camino'  => ['El técnico va en camino', 'El técnico salió hacia el lugar para «' . $p['titulo'] . '».'],
                'en_curso'   => ['Trabajo en curso', 'El técnico empezó «' . $p['titulo'] . '».'],
                'finalizado' => ['Trabajo finalizado', '«' . $p['titulo'] . '» quedó finalizado. Ya podés calificar al técnico.'],
            ];
            crearNotificacion($c, 'cliente', (int) $p['id_cliente'], $nuevo === 'finalizado' ? 'success' : 'info',
                $msg[$nuevo][0], $msg[$nuevo][1], BASE_URL . '/cliente/pedido.php#activos', 'Ver pedido');
            $c->commit();
            return;

        // ---------------- AMBOS ----------------
        case 'calificar':
            $puntaje = (int) ($d['puntaje'] ?? 0);
            $coment  = trim($d['comentario'] ?? '');
            if ($puntaje < 1 || $puntaje > 10) throw new ErrorNegocio('Elegí un puntaje entre 1 y 10.');
            $campo = $TIPO === 'cliente' ? 'id_cliente' : 'id_tecnico';
            $st = $c->prepare("SELECT id_pedido, id_cliente, id_tecnico FROM pedidos WHERE id_pedido = :p AND $campo = :u AND estado = 'finalizado'");
            $st->execute([':p' => $idPedido, ':u' => $ID]);
            $p = $st->fetch(PDO::FETCH_ASSOC);
            if (!$p) throw new ErrorNegocio('Ese pedido no está disponible para calificar.');
            try {
                $c->prepare('INSERT INTO calificaciones (id_pedido, autor, puntaje, comentario) VALUES (:p, :a, :pu, :co)')
                  ->execute([':p' => $idPedido, ':a' => $TIPO, ':pu' => $puntaje, ':co' => $coment !== '' ? $coment : null]);
            } catch (PDOException $e) {
                throw new ErrorNegocio('Ya calificaste este pedido.');
            }
            if ($TIPO === 'cliente') actualizarRatingTecnico($c, (int) $p['id_tecnico']);
            else                     actualizarRatingCliente($c, (int) $p['id_cliente']);
            return;

        case 'perfil_actualizar':
            $sobre = trim($d['sobre_mi'] ?? '');
            if ($TIPO === 'cliente') {
                $tel = trim($d['telefono'] ?? '');
                $dir = trim($d['direccion'] ?? '');
                if ($dir === '') throw new ErrorNegocio('La dirección no puede quedar vacía.');
                $c->prepare('UPDATE clientes SET telefono = :t, direccion = :d, sobre_mi = :s WHERE id_cliente = :id')
                  ->execute([':t' => $tel !== '' ? $tel : null, ':d' => $dir, ':s' => $sobre !== '' ? $sobre : null, ':id' => $ID]);
            } else {
                $c->prepare('UPDATE solicitud SET sobre_mi = :s WHERE id_solicitud = :id')
                  ->execute([':s' => $sobre !== '' ? $sobre : null, ':id' => $ID]);
            }
            return;
    }
    throw new ErrorNegocio('Acción desconocida.');
}

$resultados = [];
foreach (($in['acciones'] ?? []) as $a) {
    $uid = substr((string) ($a['uid'] ?? ''), 0, 64);
    if ($uid === '') {
        continue;
    }
    $st = $conexion->prepare('SELECT resultado FROM api_acciones WHERE uid = :u');
    $st->execute([':u' => $uid]);
    if ($st->fetch()) { // ya se aplicó en un intento anterior
        $resultados[] = ['uid' => $uid, 'ok' => true, 'repetida' => true];
        continue;
    }
    try {
        ejecutarAccion($conexion, $TIPO, $ID, (string) ($a['accion'] ?? ''), (array) ($a['datos'] ?? []));
        $res = ['uid' => $uid, 'ok' => true];
    } catch (ErrorNegocio $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        $res = ['uid' => $uid, 'ok' => false, 'error' => $e->getMessage()];
    } catch (Throwable $e) {
        if ($conexion->inTransaction()) $conexion->rollBack();
        $res = ['uid' => $uid, 'ok' => false, 'error' => 'Error del servidor, intentá de nuevo.'];
    }
    $conexion->prepare('INSERT IGNORE INTO api_acciones (uid, resultado) VALUES (:u, :r)')
             ->execute([':u' => $uid, ':r' => $res['ok'] ? 'ok' : substr($res['error'], 0, 250)]);
    $resultados[] = $res;
}

// ---------------------------------------------------------------------
// FOTO ACTUAL (lo que la app guarda en su SQLite)
// ---------------------------------------------------------------------
try {
    $usuario = cargarUsuario($conexion, $TIPO, $ID);

    if ($TIPO === 'cliente') {
        $st = $conexion->prepare('
            SELECT p.*, CONCAT(s.nombre, " ", s.apellido) AS tecnico_nombre, s.rating_promedio AS tecnico_rating,
                   CONCAT(cl.nombre, " ", cl.apellido) AS cliente_nombre, cl.rating_promedio AS cliente_rating
            FROM pedidos p
            JOIN clientes cl ON cl.id_cliente = p.id_cliente
            LEFT JOIN solicitud s ON s.id_solicitud = p.id_tecnico
            WHERE p.id_cliente = :id
            ORDER BY p.fecha_creacion DESC, p.id_pedido DESC
        ');
        $st->execute([':id' => $ID]);
    } else {
        [$cond, $params] = condicionPedidosAbiertos($conexion, $ID);
        $st = $conexion->prepare("
            SELECT p.*, CONCAT(s.nombre, ' ', s.apellido) AS tecnico_nombre, s.rating_promedio AS tecnico_rating,
                   CONCAT(cl.nombre, ' ', cl.apellido) AS cliente_nombre, cl.rating_promedio AS cliente_rating
            FROM pedidos p
            JOIN clientes cl ON cl.id_cliente = p.id_cliente
            LEFT JOIN solicitud s ON s.id_solicitud = p.id_tecnico
            WHERE p.id_tecnico = :ab_yo OR ($cond)
            ORDER BY p.fecha_creacion DESC, p.id_pedido DESC
        ");
        $st->execute($params + [':ab_yo' => $ID]);
    }
    $pedidos = [];
    $ids = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $ids[] = (int) $p['id_pedido'];
        $pedidos[] = [
            'id_pedido' => (int) $p['id_pedido'], 'id_cliente' => (int) $p['id_cliente'],
            'id_tecnico' => $p['id_tecnico'] !== null ? (int) $p['id_tecnico'] : null,
            'especialidad' => $p['especialidad'], 'fecha_visita' => $p['fecha_visita'], 'hora_visita' => $p['hora_visita'],
            'direccion_visita' => $p['direccion_visita'], 'titulo' => $p['titulo'], 'problema' => $p['problema'],
            'estado' => $p['estado'], 'fecha_creacion' => $p['fecha_creacion'],
            'tecnico_nombre' => $p['tecnico_nombre'], 'tecnico_rating' => $p['tecnico_rating'] !== null ? (float) $p['tecnico_rating'] : null,
            'cliente_nombre' => $p['cliente_nombre'], 'cliente_rating' => $p['cliente_rating'] !== null ? (float) $p['cliente_rating'] : null,
        ];
    }

    $calificaciones = [];
    $historial = [];
    if (!empty($ids)) {
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $st = $conexion->prepare("SELECT id_calificacion, id_pedido, autor, puntaje, comentario, fecha FROM calificaciones WHERE id_pedido IN ($marcas)");
        $st->execute($ids);
        $calificaciones = $st->fetchAll(PDO::FETCH_ASSOC);
        $st = $conexion->prepare("SELECT id_historial, id_pedido, estado, fecha FROM pedido_historial WHERE id_pedido IN ($marcas) ORDER BY id_historial");
        $st->execute($ids);
        $historial = $st->fetchAll(PDO::FETCH_ASSOC);
    }

    // Notificaciones: solo se leen (la marca "leída" de la web no se toca).
    $st = $conexion->prepare('
        SELECT id_notificacion, tipo, titulo, mensaje, fecha FROM notificaciones
        WHERE tipo_usuario = :t AND id_usuario = :id ORDER BY id_notificacion DESC LIMIT 50
    ');
    $st->execute([':t' => $TIPO, ':id' => $ID]);
    $notificaciones = $st->fetchAll(PDO::FETCH_ASSOC);

    // Ranking: trabajos más pedidos (sin contar los cancelados).
    $ranking = $conexion->query('
        SELECT especialidad, COUNT(*) AS cantidad FROM pedidos
        WHERE estado <> "cancelado" GROUP BY especialidad ORDER BY cantidad DESC, especialidad
    ')->fetchAll(PDO::FETCH_ASSOC);

    responder(200, [
        'ok' => true, 'resultados' => $resultados, 'hora_servidor' => date('Y-m-d H:i:s'),
        'usuario' => $usuario, 'pedidos' => $pedidos, 'calificaciones' => $calificaciones,
        'historial' => $historial, 'notificaciones' => $notificaciones, 'ranking' => $ranking,
    ]);
} catch (Throwable $e) {
    responder(500, ['ok' => false, 'error' => 'Error al armar los datos: ' . $e->getMessage()]);
}