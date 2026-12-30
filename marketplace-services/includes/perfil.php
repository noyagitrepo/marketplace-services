<?php
/**
 * Funciones compartidas de perfiles (técnico y cliente).
 *
 * - Fotos y banners: URLs con avatar genérico de respaldo.
 * - Permisos: quién puede ver el perfil de quién.
 * - cargarPerfil(): arma un arreglo normalizado que dibuja includes/perfil.view.php
 *   (el mismo diseño estilo LinkedIn para perfil propio y para perfil visto por otro).
 */

require_once __DIR__ . '/config.php';

const ESPECIALIDADES_PERFIL = ['Electricista', 'Gasista', 'Plomero', 'Pintor', 'Cerrajero'];
const ZONAS_PERFIL = [
    'Avellaneda', 'Lanús', 'Lomas de Zamora', 'Quilmes',
    'Almirante Brown', 'Berazategui', 'Florencio Varela',
    'Esteban Echeverría', 'Ezeiza', 'San Vicente', 'Presidente Perón',
];

/**
 * La tabla clientes no tenía foto, banner ni "sobre mí". Si todavía no se
 * corrió sql/migracion_perfil_cliente.sql, agregamos las columnas una sola vez.
 */
function asegurarColumnasCliente(PDO $conexion): void
{
    if (!empty($_SESSION['_cols_cliente_ok'])) {
        return;
    }
    try {
        $columnas = [
            'foto'     => 'VARCHAR(255) DEFAULT NULL',
            'banner'   => 'VARCHAR(255) DEFAULT NULL',
            'sobre_mi' => 'TEXT DEFAULT NULL',
        ];
        foreach ($columnas as $nombre => $definicion) {
            $existe = $conexion->query("SHOW COLUMNS FROM clientes LIKE '$nombre'")->fetch();
            if (!$existe) {
                $conexion->exec("ALTER TABLE clientes ADD COLUMN $nombre $definicion");
            }
        }
        $_SESSION['_cols_cliente_ok'] = true;
    } catch (Throwable $e) {
        // Sin permisos para alterar la tabla: las páginas usan el avatar genérico.
    }
}

/* ------------------------------------------------------------------ */
/* URLs de imágenes                                                    */
/* ------------------------------------------------------------------ */

function fotoPerfilUrl(string $tipo, ?string $archivo): string
{
    if (!empty($archivo)) {
        // Las fotos de perfil van en uploads/carnet; también buscamos en uploads/clientes
        // por si alguna quedó guardada ahí antes.
        foreach (['carnet', 'clientes'] as $carpeta) {
            if (is_file(__DIR__ . '/../uploads/' . $carpeta . '/' . basename($archivo))) {
                return BASE_URL . '/uploads/' . $carpeta . '/' . rawurlencode(basename($archivo));
            }
        }
    }
    return BASE_URL . '/assets/img/avatar-generico.png';
}

function bannerPerfilUrl(?string $archivo): ?string
{
    return (!empty($archivo) && is_file(__DIR__ . '/../uploads/banner/' . basename($archivo))) ? BASE_URL . '/uploads/banner/' . rawurlencode(basename($archivo)) : null;
}

function urlPerfil(string $tipo, int $id): string
{
    return BASE_URL . '/ver_perfil.php?tipo=' . urlencode($tipo) . '&id=' . $id;
}

/** Foto del usuario logueado (para el avatar del header). */
function fotoUsuarioActual(?PDO $conexion): string
{
    $tipo = $_SESSION['tipo'] ?? '';
    if ($conexion === null || ($tipo !== 'tecnico' && $tipo !== 'cliente')) {
        return fotoPerfilUrl('cliente', null);
    }
    try {
        if ($tipo === 'tecnico') {
            $st = $conexion->prepare('SELECT foto_carnet FROM solicitud WHERE id_solicitud = :id');
            $st->execute([':id' => (int) ($_SESSION['id_tecnico'] ?? 0)]);
        } else {
            asegurarColumnasCliente($conexion);
            $st = $conexion->prepare('SELECT foto FROM clientes WHERE id_cliente = :id');
            $st->execute([':id' => (int) ($_SESSION['id_cliente'] ?? 0)]);
        }
        return fotoPerfilUrl($tipo, $st->fetchColumn() ?: null);
    } catch (Throwable $e) {
        return fotoPerfilUrl($tipo, null);
    }
}

function urlMiPerfil(): string
{
    return BASE_URL . (($_SESSION['tipo'] ?? '') === 'tecnico' ? '/tecnico/perfil.php' : '/cliente/perfil.php');
}

/* ------------------------------------------------------------------ */
/* Estrellas (escala 0-10 -> 5 estrellas)                              */
/* ------------------------------------------------------------------ */

function estrellasHtml(float $rating10): string
{
    $rating5 = max(0, min(5, $rating10 / 2));
    $llenas  = (int) floor($rating5);
    $media   = ($rating5 - $llenas) >= 0.5;
    $vacias  = 5 - $llenas - ($media ? 1 : 0);

    $html = str_repeat('<i class="fa-solid fa-star"></i>', $llenas);
    if ($media) {
        $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
    }
    return $html . str_repeat('<i class="fa-regular fa-star"></i>', $vacias);
}

/* ------------------------------------------------------------------ */
/* Subida de imágenes de perfil                                        */
/* ------------------------------------------------------------------ */

/**
 * Valida y guarda una imagen subida (JPG, PNG o WEBP, hasta 5MB).
 * Devuelve el nombre del archivo guardado o null si no se subió nada o hubo
 * un error (el mensaje se agrega a $errores).
 */
function guardarImagenPerfil(string $campo, string $carpeta, string $prefijo, int $id, string &$errores, string $etiqueta): ?string
{
    if (empty($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$campo]['error'] !== UPLOAD_ERR_OK) {
        $errores .= "<li>Hubo un problema al subir $etiqueta</li>";
        return null;
    }

    $extension = strtolower(pathinfo($_FILES[$campo]['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $errores .= "<li>$etiqueta debe ser JPG, PNG o WEBP</li>";
        return null;
    }
    if ($_FILES[$campo]['size'] > 5 * 1024 * 1024) {
        $errores .= "<li>$etiqueta no debe superar los 5MB</li>";
        return null;
    }
    if (@getimagesize($_FILES[$campo]['tmp_name']) === false) {
        $errores .= "<li>$etiqueta no es una imagen válida</li>";
        return null;
    }

    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }
    $nombre = $prefijo . '_' . $id . '_' . uniqid() . '.' . $extension;
    if (!move_uploaded_file($_FILES[$campo]['tmp_name'], $carpeta . $nombre)) {
        $errores .= "<li>No se pudo guardar $etiqueta</li>";
        return null;
    }
    return $nombre;
}

/* ------------------------------------------------------------------ */
/* Permisos: quién puede ver el perfil de quién                        */
/* ------------------------------------------------------------------ */

/**
 * Estado de la relación entre un cliente y un técnico según sus pedidos.
 * Devuelve banderas: pendiente, aceptado, finalizado.
 *  - pendiente:  el técnico puede tomar un pedido abierto del cliente, o ya lo
 *                tomó y el cliente todavía no respondió (por_confirmar).
 *  - aceptado:   el cliente aceptó al técnico (aceptado, en_camino, en_curso).
 *  - finalizado: trabajo terminado.
 */
function relacionPedidos(PDO $conexion, int $idCliente, int $idTecnico): array
{
    $rel = ['pendiente' => false, 'aceptado' => false, 'finalizado' => false];

    $equivalencias = [
        'por_confirmar' => 'pendiente',
        'aceptado'      => 'aceptado',
        'en_camino'     => 'aceptado',
        'en_curso'      => 'aceptado',
        'finalizado'    => 'finalizado',
    ];

    // Pedidos que ese técnico tomó.
    $st = $conexion->prepare('
        SELECT DISTINCT estado FROM pedidos
        WHERE id_cliente = :c AND id_tecnico = :t
    ');
    $st->execute([':c' => $idCliente, ':t' => $idTecnico]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $estado) {
        if (isset($equivalencias[$estado])) {
            $rel[$equivalencias[$estado]] = true;
        } elseif ($estado === 'pendiente') {
            $rel['pendiente'] = true;
        }
    }

    // Pedidos abiertos del cliente que ese técnico puede ver y tomar.
    [$cond, $params] = condicionPedidosAbiertos($conexion, $idTecnico);
    $st = $conexion->prepare("SELECT 1 FROM pedidos p WHERE p.id_cliente = :ab_cliente AND $cond LIMIT 1");
    $st->execute($params + [':ab_cliente' => $idCliente]);
    if ($st->fetchColumn()) {
        $rel['pendiente'] = true;
    }

    return $rel;
}

/**
 * Reglas:
 *  - Los perfiles de técnicos los puede ver cualquier usuario logueado
 *    (es la "vidriera" del marketplace).
 *  - El perfil de un cliente solo lo ve un técnico que tiene (o tuvo) un
 *    pedido con ese cliente: disponible para tomar, por confirmar, aceptado
 *    o finalizado. Sus datos de contacto, solo desde que el cliente lo aceptó.
 * Devuelve [puedeVer, puedeVerContacto].
 */
function permisosPerfil(PDO $conexion, string $tipoVisor, int $idVisor, string $tipoObjetivo, int $idObjetivo): array
{
    if ($tipoObjetivo === 'tecnico') {
        if ($tipoVisor === 'cliente') {
            $rel = relacionPedidos($conexion, $idVisor, $idObjetivo);
            return [true, $rel['aceptado'] || $rel['finalizado']];
        }
        return [true, false];
    }

    if ($tipoVisor === 'tecnico') {
        $rel = relacionPedidos($conexion, $idObjetivo, $idVisor);
        $hayRelacion = $rel['pendiente'] || $rel['aceptado'] || $rel['finalizado'];
        return [$hayRelacion, $rel['aceptado'] || $rel['finalizado']];
    }

    return [false, false];
}

/* ------------------------------------------------------------------ */
/* Carga de datos del perfil                                           */
/* ------------------------------------------------------------------ */

function listaDesdeTexto(?string $texto): array
{
    return array_values(array_filter(array_map('trim', explode(',', (string) $texto)), 'strlen'));
}

/**
 * Devuelve un arreglo normalizado con todo lo que dibuja perfil.view.php,
 * o null si el perfil no existe.
 */
function cargarPerfil(PDO $conexion, string $tipo, int $id): ?array
{
    if ($tipo === 'tecnico') {
        $st = $conexion->prepare('SELECT * FROM solicitud WHERE id_solicitud = :id');
        $st->execute([':id' => $id]);
        $f = $st->fetch(PDO::FETCH_ASSOC);
        if (!$f) {
            return null;
        }

        $especialidades = listaDesdeTexto($f['especialidades']);
        $zonas          = listaDesdeTexto($f['zonas_trabajo']);

        // Trabajos finalizados por especialidad (sección "Experiencia").
        $st = $conexion->prepare('
            SELECT especialidad, COUNT(*) AS total
            FROM pedidos
            WHERE id_tecnico = :id AND estado = "finalizado"
            GROUP BY especialidad
        ');
        $st->execute([':id' => $id]);
        $hechos = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $hechos[$r['especialidad']] = (int) $r['total'];
        }
        $experiencia = [];
        foreach ($especialidades as $esp) {
            $experiencia[] = ['especialidad' => $esp, 'trabajos' => $hechos[$esp] ?? 0];
        }

        // Reseñas de clientes (siempre anónimas).
        $st = $conexion->prepare('
            SELECT cal.puntaje, cal.comentario, cal.fecha
            FROM calificaciones cal
            JOIN pedidos p ON p.id_pedido = cal.id_pedido
            WHERE p.id_tecnico = :id AND cal.autor = "cliente"
              AND cal.comentario IS NOT NULL AND cal.comentario <> ""
            ORDER BY cal.fecha DESC
        ');
        $st->execute([':id' => $id]);

        $edad = null;
        if (!empty($f['fecha_nacimiento'])) {
            $edad = (new DateTime($f['fecha_nacimiento']))->diff(new DateTime('today'))->y;
        }

        return [
            'tipo'           => 'tecnico',
            'id'             => $id,
            'nombre'         => trim($f['nombre'] . ' ' . $f['apellido']),
            'nombre_pila'    => $f['nombre'],
            'foto_url'       => fotoPerfilUrl('tecnico', $f['foto_carnet']),
            'tiene_foto'     => !empty($f['foto_carnet']),
            'banner_url'     => bannerPerfilUrl($f['banner']),
            'titular'        => $especialidades ? implode(' · ', $especialidades) : 'Técnico',
            'ubicacion'      => $zonas ? implode(', ', $zonas) : null,
            'rating'         => $f['rating_promedio'] !== null ? (float) $f['rating_promedio'] : null,
            'cantidad'       => (int) $f['rating_cantidad'],
            'sobre_mi'       => $f['sobre_mi'],
            'educacion'      => $f['educacion'],
            'edad'           => $edad,
            'especialidades' => $especialidades,
            'experiencia'    => $experiencia,
            'zonas'          => $zonas,
            'correo'         => $f['correo'],
            'telefono'       => null,
            'fecha_nacimiento' => $f['fecha_nacimiento'],
            'banner_archivo' => $f['banner'],
            'foto_archivo'   => $f['foto_carnet'],
            'resenas'        => $st->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    asegurarColumnasCliente($conexion);
    $st = $conexion->prepare('SELECT * FROM clientes WHERE id_cliente = :id');
    $st->execute([':id' => $id]);
    $f = $st->fetch(PDO::FETCH_ASSOC);
    if (!$f) {
        return null;
    }

    $st = $conexion->prepare('SELECT COUNT(*) FROM pedidos WHERE id_cliente = :id AND estado = "finalizado"');
    $st->execute([':id' => $id]);
    $finalizados = (int) $st->fetchColumn();

    // Reseñas que le dejaron los técnicos (anónimas).
    $st = $conexion->prepare('
        SELECT cal.puntaje, cal.comentario, cal.fecha
        FROM calificaciones cal
        JOIN pedidos p ON p.id_pedido = cal.id_pedido
        WHERE p.id_cliente = :id AND cal.autor = "tecnico"
          AND cal.comentario IS NOT NULL AND cal.comentario <> ""
        ORDER BY cal.fecha DESC
    ');
    $st->execute([':id' => $id]);

    return [
        'tipo'           => 'cliente',
        'id'             => $id,
        'nombre'         => trim($f['nombre'] . ' ' . $f['apellido']),
        'nombre_pila'    => $f['nombre'],
        'foto_url'       => fotoPerfilUrl('cliente', $f['foto'] ?? null),
        'tiene_foto'     => !empty($f['foto']),
        'banner_url'     => bannerPerfilUrl($f['banner'] ?? null),
        'titular'        => 'Cliente de Marketplace',
        'ubicacion'      => null,
        'rating'         => $f['rating_promedio'] !== null ? (float) $f['rating_promedio'] : null,
        'cantidad'       => (int) $f['rating_cantidad'],
        'sobre_mi'       => $f['sobre_mi'] ?? null,
        'educacion'      => null,
        'edad'           => null,
        'especialidades' => [],
        'experiencia'    => [],
        'zonas'          => [],
        'correo'         => $f['correo'],
        'telefono'       => $f['telefono'],
        'direccion'      => $f['direccion'],
        'finalizados'    => $finalizados,
        'banner_archivo' => $f['banner'] ?? null,
        'foto_archivo'   => $f['foto'] ?? null,
        'resenas'        => $st->fetchAll(PDO::FETCH_ASSOC),
    ];
}

/**
 * "Fuerza del perfil" (solo se muestra en el perfil propio): porcentaje y
 * lista de lo que falta completar.
 */
function completitudPerfil(array $p): array
{
    $pasos = [
        'Subí una foto de perfil'   => $p['tiene_foto'],
        'Agregá un banner'          => !empty($p['banner_archivo']),
        'Escribí tu "Sobre mí"'     => !empty($p['sobre_mi']),
    ];
    if ($p['tipo'] === 'tecnico') {
        $pasos['Cargá tu educación']        = !empty($p['educacion']);
        $pasos['Cargá tu fecha de nacimiento'] = !empty($p['fecha_nacimiento']);
    } else {
        $pasos['Cargá tu teléfono'] = !empty($p['telefono']);
    }

    $hechos = count(array_filter($pasos));
    return [
        'porcentaje' => (int) round($hechos * 100 / count($pasos)),
        'faltan'     => array_keys(array_filter($pasos, fn($ok) => !$ok)),
    ];
}

/** Dibuja el perfil con el diseño compartido. $ctx: ver includes/perfil.view.php */
function renderPerfil(array $perfil, array $ctx = []): void
{
    include __DIR__ . '/perfil.view.php';
}
