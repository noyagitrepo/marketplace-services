<?php
/**
 * API de registro para la app Android.
 * Ubicación: marketplace/api/register.php  (misma carpeta de proyecto que auth/, cliente/, tecnico/)
 *
 * Recibe un JSON por POST y guarda en las mismas tablas y con las mismas reglas que auth/register.php:
 *   tipo = "cliente"  -> tabla clientes
 *   tipo = "tecnico"  -> tabla solicitud (con CV y foto carnet en uploads/cv y uploads/carnet)
 *
 * La app manda la contraseña ya convertida con SHA-512 (igual que hash('sha512', $password) de la web),
 * así que el login de la web sigue funcionando con las cuentas creadas desde la app.
 */

ob_start(); // por si db.php/config.php imprimen algún aviso: no debe romper el JSON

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

$zonasPermitidas = [
    'Avellaneda', 'Lanús', 'Lomas de Zamora', 'Quilmes',
    'Almirante Brown', 'Berazategui', 'Florencio Varela',
    'Esteban Echeverría', 'Ezeiza', 'San Vicente', 'Presidente Perón',
];
$especialidadesPermitidas = ['Electricista', 'Gasista', 'Plomero', 'Pintor', 'Cerrajero'];

$tipo     = $in['tipo'] ?? '';
$nombre   = trim($in['nombre'] ?? '');
$apellido = trim($in['apellido'] ?? '');
$dni      = trim($in['dni'] ?? '');
$correo   = filter_var(strtolower(trim($in['correo'] ?? '')), FILTER_SANITIZE_EMAIL);
$hash     = strtolower(trim($in['password_hash'] ?? ''));

// ---- validaciones comunes ----
if ($nombre === '' || $apellido === '' || $dni === '' || $correo === '' || $hash === '') {
    responder(422, ['ok' => false, 'error' => 'Complete todos los campos']);
}
if (!ctype_digit($dni) || strlen($dni) > 8) {
    responder(422, ['ok' => false, 'error' => 'El DNI debe ser numérico y tener como máximo 8 dígitos']);
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    responder(422, ['ok' => false, 'error' => 'El email no es válido']);
}
if (!preg_match('/^[a-f0-9]{128}$/', $hash)) {
    responder(422, ['ok' => false, 'error' => 'Contraseña con formato inválido']);
}

try {

    // =====================================================================
    //  CLIENTE
    // =====================================================================
    if ($tipo === 'cliente') {

        $direccion = trim($in['direccion'] ?? '');
        $telefono  = trim($in['telefono'] ?? '');
        if ($direccion === '') {
            responder(422, ['ok' => false, 'error' => 'Complete todos los campos']);
        }

        $st = $conexion->prepare('SELECT id_cliente, correo, `contraseña` AS pass FROM clientes WHERE DNI = :dni LIMIT 1');
        $st->execute([':dni' => $dni]);
        $existente = $st->fetch(PDO::FETCH_ASSOC);
        if ($existente) {
            // Reintento de la misma app (mismo DNI + email + contraseña): se considera ya sincronizado.
            if ($existente['correo'] === $correo && $existente['pass'] === $hash) {
                responder(200, ['ok' => true, 'id' => (int)$existente['id_cliente'], 'repetido' => true]);
            }
            responder(409, ['ok' => false, 'error' => 'Ya existe un cliente con ese DNI']);
        }

        $st = $conexion->prepare('SELECT 1 FROM clientes WHERE correo = :correo LIMIT 1');
        $st->execute([':correo' => $correo]);
        if ($st->fetch()) {
            responder(409, ['ok' => false, 'error' => 'Ya existe una cuenta con ese email']);
        }

        $st = $conexion->prepare('
            INSERT INTO clientes (nombre, apellido, `contraseña`, correo, telefono, DNI, direccion)
            VALUES (:nombre, :apellido, :password, :correo, :telefono, :dni, :direccion)
        ');
        $st->execute([
            ':nombre'    => $nombre,
            ':apellido'  => $apellido,
            ':password'  => $hash,
            ':correo'    => $correo,
            ':telefono'  => $telefono !== '' ? $telefono : null,
            ':dni'       => $dni,
            ':direccion' => $direccion,
        ]);

        responder(200, ['ok' => true, 'id' => (int)$conexion->lastInsertId()]);
    }

    // =====================================================================
    //  TÉCNICO
    // =====================================================================
    if ($tipo === 'tecnico') {

        $zonas = array_values(array_intersect($zonasPermitidas, array_map('trim', explode(',', $in['zonas'] ?? ''))));
        $esps  = array_values(array_intersect($especialidadesPermitidas, array_map('trim', explode(',', $in['especialidades'] ?? ''))));
        if (empty($zonas) || empty($esps)) {
            responder(422, ['ok' => false, 'error' => 'Elija al menos una zona de trabajo y una especialidad']);
        }
        $zonasTrabajo = implode(', ', $zonas);
        $especialidadesTrabajo = implode(', ', $esps);

        $st = $conexion->prepare('SELECT id_solicitud, correo, `contraseña` AS pass FROM solicitud WHERE DNI = :dni LIMIT 1');
        $st->execute([':dni' => $dni]);
        $existente = $st->fetch(PDO::FETCH_ASSOC);
        if ($existente) {
            if ($existente['correo'] === $correo && $existente['pass'] === $hash) {
                responder(200, ['ok' => true, 'id' => (int)$existente['id_solicitud'], 'repetido' => true]);
            }
            responder(409, ['ok' => false, 'error' => 'Ya existe un técnico con ese DNI']);
        }

        $st = $conexion->prepare('SELECT 1 FROM solicitud WHERE correo = :correo LIMIT 1');
        $st->execute([':correo' => $correo]);
        if ($st->fetch()) {
            responder(409, ['ok' => false, 'error' => 'Ya existe una cuenta con ese email']);
        }

        // ---- archivos (llegan en base64) ----
        $cvBytes   = base64_decode($in['cv_base64'] ?? '', true);
        $fotoBytes = base64_decode($in['foto_carnet_base64'] ?? '', true);
        if ($cvBytes === false || $cvBytes === '') {
            responder(422, ['ok' => false, 'error' => 'Debe adjuntar su CV']);
        }
        if ($fotoBytes === false || $fotoBytes === '') {
            responder(422, ['ok' => false, 'error' => 'Debe adjuntar su foto carnet 4x4']);
        }

        $extCv   = strtolower(pathinfo($in['cv'] ?? '', PATHINFO_EXTENSION));
        $extFoto = strtolower(pathinfo($in['foto_carnet'] ?? '', PATHINFO_EXTENSION));

        if (!in_array($extCv, ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'], true)) {
            responder(422, ['ok' => false, 'error' => 'El CV debe ser PDF, DOC, DOCX, JPG o PNG']);
        }
        if (strlen($cvBytes) > 5 * 1024 * 1024) {
            responder(422, ['ok' => false, 'error' => 'El CV no debe superar los 5MB']);
        }
        if (!in_array($extFoto, ['jpg', 'jpeg', 'png'], true)) {
            responder(422, ['ok' => false, 'error' => 'La foto carnet debe ser JPG o PNG']);
        }
        if (strlen($fotoBytes) > 3 * 1024 * 1024) {
            responder(422, ['ok' => false, 'error' => 'La foto carnet no debe superar los 3MB']);
        }
        // Las imágenes deben ser imágenes de verdad
        if (@getimagesizefromstring($fotoBytes) === false) {
            responder(422, ['ok' => false, 'error' => 'La foto carnet no es una imagen válida']);
        }
        if (in_array($extCv, ['jpg', 'jpeg', 'png'], true) && @getimagesizefromstring($cvBytes) === false) {
            responder(422, ['ok' => false, 'error' => 'El CV no es una imagen válida']);
        }

        // Mismo criterio de nombres que auth/register.php: prefijo_apellido_dni
        $apellidoLimpio = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $apellido);
        $apellidoLimpio = strtolower(preg_replace('/[^A-Za-z0-9]+/', '', $apellidoLimpio));
        $dniLimpio      = preg_replace('/[^0-9]+/', '', $dni);
        if ($apellidoLimpio === '') { $apellidoLimpio = 'tecnico'; }
        if ($dniLimpio === '')      { $dniLimpio = 'sindni'; }

        $guardar = function (string $carpeta, string $prefijo, string $ext, string $bytes) use ($apellidoLimpio, $dniLimpio): string {
            $dir = __DIR__ . '/../uploads/' . $carpeta . '/';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $base   = $prefijo . '_' . $apellidoLimpio . '_' . $dniLimpio;
            $nombre = $base . '.' . $ext;
            $n = 1;
            while (file_exists($dir . $nombre)) {
                $nombre = $base . '_' . $n . '.' . $ext;
                $n++;
            }
            if (file_put_contents($dir . $nombre, $bytes) === false) {
                throw new Exception('No se pudo guardar el archivo en el servidor');
            }
            return $nombre;
        };

        $nombreCv    = $guardar('cv', 'cv', $extCv, $cvBytes);
        $nombreCarnet = $guardar('carnet', 'carnet', $extFoto, $fotoBytes);

        $st = $conexion->prepare('
            INSERT INTO solicitud
                (nombre, apellido, DNI, zonas_trabajo, especialidades, correo, `contraseña`, cv, foto_carnet)
            VALUES
                (:nombre, :apellido, :dni, :zonas, :esp, :correo, :password, :cv, :foto)
        ');
        $st->execute([
            ':nombre'   => $nombre,
            ':apellido' => $apellido,
            ':dni'      => $dni,
            ':zonas'    => $zonasTrabajo,
            ':esp'      => $especialidadesTrabajo,
            ':correo'   => $correo,
            ':password' => $hash,
            ':cv'       => $nombreCv,
            ':foto'     => $nombreCarnet,
        ]);

        responder(200, ['ok' => true, 'id' => (int)$conexion->lastInsertId()]);
    }

    responder(422, ['ok' => false, 'error' => 'Tipo de usuario inválido']);

} catch (Throwable $e) {
    responder(500, ['ok' => false, 'error' => 'Error del servidor: ' . $e->getMessage()]);
}
