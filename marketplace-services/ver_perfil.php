<?php
/**
 * Ver el perfil de otra persona (solo lectura).
 *
 *   ver_perfil.php?tipo=tecnico&id=2   -> un cliente (o técnico) mira a un técnico
 *   ver_perfil.php?tipo=cliente&id=4   -> un técnico mira a un cliente con el que tiene un pedido
 *
 * Reglas de acceso en includes/perfil.php (permisosPerfil).
 */
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/perfil.php';

if (empty($_SESSION['tipo'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

$tipoVisor = $_SESSION['tipo'];
$idVisor   = (int) ($tipoVisor === 'tecnico' ? $_SESSION['id_tecnico'] : $_SESSION['id_cliente']);

$tipoObjetivo = $_GET['tipo'] ?? '';
$idObjetivo   = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

if (!in_array($tipoObjetivo, ['tecnico', 'cliente'], true) || !$idObjetivo) {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

// Si es el propio perfil, mandamos a la versión editable.
if ($tipoObjetivo === $tipoVisor && $idObjetivo === $idVisor) {
    header('Location: ' . urlMiPerfil());
    exit();
}

$perfil = cargarPerfil($conexion, $tipoObjetivo, $idObjetivo);
[$puedeVer, $puedeContacto] = permisosPerfil($conexion, $tipoVisor, $idVisor, $tipoObjetivo, $idObjetivo);

if (!$perfil || !$puedeVer) {
    flash('warning', 'Perfil no disponible', $perfil
        ? 'Solo podés ver el perfil de un cliente cuando tenés un pedido con esa persona.'
        : 'Ese perfil no existe.');
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

// Acciones según quién mira a quién. Los pedidos ya no se le envían a un técnico
// en particular (los toma el primero disponible), así que no hay botón de contratar.
$acciones = '';

// Barra lateral: otros técnicos de la misma especialidad (solo cuando un cliente mira a un técnico).
$otros = [];
if ($tipoObjetivo === 'tecnico' && $tipoVisor === 'cliente') {
    $lista = $conexion->prepare('
        SELECT id_solicitud, nombre, apellido, especialidades, rating_promedio, foto_carnet
        FROM solicitud
        WHERE id_solicitud <> :id
        ORDER BY rating_promedio IS NULL, rating_promedio DESC, rating_cantidad DESC
    ');
    $lista->execute([':id' => $idObjetivo]);
    foreach ($lista->fetchAll(PDO::FETCH_ASSOC) as $t) {
        $esp = listaDesdeTexto($t['especialidades']);
        // Compartir al menos una especialidad (o no tener ninguna cargada).
        if (!empty($perfil['especialidades']) && !empty($esp) && empty(array_intersect($esp, $perfil['especialidades']))) {
            continue;
        }
        $otros[] = [
            'id'       => (int) $t['id_solicitud'],
            'nombre'   => trim($t['nombre'] . ' ' . $t['apellido']),
            'foto_url' => fotoPerfilUrl('tecnico', $t['foto_carnet']),
            'titular'  => $esp ? implode(' · ', $esp) : 'Técnico',
            'rating'   => $t['rating_promedio'] !== null ? (float) $t['rating_promedio'] : null,
        ];
        if (count($otros) === 3) {
            break;
        }
    }
}

// "Volver": a la página desde la que se llegó (si es de este sitio) o al inicio.
$volver = BASE_URL . '/index.php';
$ref    = $_SERVER['HTTP_REFERER'] ?? '';
if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '')) {
    $refPath = (string) parse_url($ref, PHP_URL_PATH);
    if (strpos($refPath, BASE_URL . '/') === 0 && strpos($refPath, 'ver_perfil.php') === false) {
        $volver = $ref;
    }
}

$pageTitle = 'Marketplace | ' . $perfil['nombre'];
$showHero  = false;
$backUrl   = $volver;
$backLabel = 'Volver';
include __DIR__ . '/includes/header.view.php';

renderPerfil($perfil, [
    'propio'   => false,
    'contacto' => $puedeContacto,
    'acciones' => $acciones,
    'otros'    => $otros,
]);

include __DIR__ . '/includes/footer.view.php';
