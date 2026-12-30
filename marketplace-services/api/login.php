<?php
/**
 * API de inicio de sesión para la app Android.
 * Ubicación: marketplace/api/login.php
 *
 * Recibe: { "tipo": "cliente"|"tecnico", "correo": "...", "password_hash": "<sha512>" }
 * Valida igual que auth/login.php (correo + contraseña SHA-512) y devuelve los datos del usuario
 * (sin la contraseña) para que la app los guarde en su SQLite.
 */

ob_start();
require_once __DIR__ . '/../includes/db.php';
ini_set('display_errors', '0');

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido']);
}

$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in)) {
    responder(400, ['ok' => false, 'error' => 'JSON inválido']);
}

$tipo   = $in['tipo'] ?? 'cliente';
$correo = filter_var(strtolower(trim($in['correo'] ?? '')), FILTER_SANITIZE_EMAIL);
$hash   = strtolower(trim($in['password_hash'] ?? ''));

if ($correo === '' || $hash === '') {
    responder(422, ['ok' => false, 'error' => 'Por favor ingrese todos los datos.']);
}

try {
    if ($tipo === 'tecnico') {
        $st = $conexion->prepare('SELECT * FROM solicitud WHERE correo = :correo AND `contraseña` = :password LIMIT 1');
    } else {
        $st = $conexion->prepare('SELECT * FROM clientes WHERE correo = :correo AND `contraseña` = :password LIMIT 1');
    }
    $st->execute([':correo' => $correo, ':password' => $hash]);
    $u = $st->fetch(PDO::FETCH_ASSOC);

    if (!$u) {
        responder(401, ['ok' => false, 'error' => 'Correo o contraseña incorrectos.']);
    }

    if ($tipo === 'tecnico') {
        $usuario = [
            'id'             => (int)$u['id_solicitud'],
            'nombre'         => $u['nombre'],
            'apellido'       => $u['apellido'],
            'dni'            => (string)$u['DNI'],
            'correo'         => $u['correo'],
            'zonas'          => $u['zonas_trabajo'],
            'especialidades' => $u['especialidades'] ?? '',
            'cv'             => $u['cv'],
            'foto_carnet'    => $u['foto_carnet'] ?? '',
        ];
    } else {
        $usuario = [
            'id'        => (int)$u['id_cliente'],
            'nombre'    => $u['nombre'],
            'apellido'  => $u['apellido'],
            'dni'       => (string)$u['DNI'],
            'correo'    => $u['correo'],
            'telefono'  => $u['telefono'] ?? '',
            'direccion' => $u['direccion'],
        ];
    }

    responder(200, ['ok' => true, 'usuario' => $usuario]);

} catch (Throwable $e) {
    responder(500, ['ok' => false, 'error' => 'Error al validar los datos.']);
}
