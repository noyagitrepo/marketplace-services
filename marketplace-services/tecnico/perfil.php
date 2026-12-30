<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/perfil.php';

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'tecnico') {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

$idTecnico = (int) $_SESSION['id_tecnico'];

$errores = '';
$exito   = '';

$especialidadesPermitidas = ESPECIALIDADES_PERFIL;
$zonasPermitidas          = ZONAS_PERFIL;

function cargarTecnico(PDO $conexion, int $id): array
{
    $st = $conexion->prepare('SELECT * FROM solicitud WHERE id_solicitud = :id');
    $st->execute([':id' => $id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: [];
}

$tecnico = cargarTecnico($conexion, $idTecnico);
if (empty($tecnico)) {
    header('Location: ' . BASE_URL . '/auth/logout.php');
    exit();
}

// Valores del formulario (los actuales, o lo que se envió si hubo errores).
$form = [
    'fecha_nacimiento' => $tecnico['fecha_nacimiento'] ?? '',
    'educacion'        => $tecnico['educacion'] ?? '',
    'sobre_mi'         => $tecnico['sobre_mi'] ?? '',
    'especialidades'   => array_filter(array_map('trim', explode(',', (string) ($tecnico['especialidades'] ?? '')))),
    'zonas'            => array_filter(array_map('trim', explode(',', (string) $tecnico['zonas_trabajo']))),
];
$abrirModal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form['fecha_nacimiento'] = trim($_POST['fecha_nacimiento'] ?? '');
    $form['educacion']        = trim($_POST['educacion'] ?? '');
    $form['sobre_mi']         = trim($_POST['sobre_mi'] ?? '');
    $form['especialidades']   = array_values(array_intersect($especialidadesPermitidas, (array) ($_POST['especialidades'] ?? [])));
    $form['zonas']            = array_values(array_intersect($zonasPermitidas, (array) ($_POST['zonas'] ?? [])));

    if ($form['fecha_nacimiento'] !== '') {
        $d = DateTime::createFromFormat('Y-m-d', $form['fecha_nacimiento']);
        if (!$d || $d->format('Y-m-d') !== $form['fecha_nacimiento']) {
            $errores .= '<li>La fecha de nacimiento no es válida</li>';
        } else {
            $edad = $d->diff(new DateTime('today'))->y;
            if ($d > new DateTime('today') || $edad < 18 || $edad > 100) {
                $errores .= '<li>La edad tiene que estar entre 18 y 100 años</li>';
            }
        }
    }
    if (mb_strlen($form['educacion']) > 255) {
        $errores .= '<li>La educación puede tener hasta 255 caracteres</li>';
    }
    if (mb_strlen($form['sobre_mi']) > 1000) {
        $errores .= '<li>"Sobre mí" puede tener hasta 1000 caracteres</li>';
    }
    if (empty($form['especialidades'])) {
        $errores .= '<li>Elegí al menos una especialidad</li>';
    }
    if (empty($form['zonas'])) {
        $errores .= '<li>Elegí al menos una zona de trabajo</li>';
    }

    $nuevaFoto   = guardarImagenPerfil('foto', __DIR__ . '/../uploads/carnet/', 'carnet_perfil', $idTecnico, $errores, 'La foto de perfil');
    $nuevoBanner = guardarImagenPerfil('banner', __DIR__ . '/../uploads/banner/', 'banner', $idTecnico, $errores, 'El banner');

    if (empty($errores)) {
        $bannerFinal = $tecnico['banner'];
        if ($nuevoBanner !== null) {
            $bannerFinal = $nuevoBanner;
        } elseif (!empty($_POST['quitar_banner'])) {
            $bannerFinal = null;
        }
        $fotoFinal = $nuevaFoto ?? $tecnico['foto_carnet'];

        $st = $conexion->prepare('
            UPDATE solicitud SET
                fecha_nacimiento = :fn, educacion = :edu, sobre_mi = :sobre,
                especialidades = :esp, zonas_trabajo = :zonas,
                foto_carnet = :foto, banner = :banner
            WHERE id_solicitud = :id
        ');
        $st->execute([
            ':fn'     => $form['fecha_nacimiento'] !== '' ? $form['fecha_nacimiento'] : null,
            ':edu'    => $form['educacion'] !== '' ? $form['educacion'] : null,
            ':sobre'  => $form['sobre_mi'] !== '' ? $form['sobre_mi'] : null,
            ':esp'    => implode(', ', $form['especialidades']),
            ':zonas'  => implode(', ', $form['zonas']),
            ':foto'   => $fotoFinal,
            ':banner' => $bannerFinal,
            ':id'     => $idTecnico,
        ]);

        // Borramos los archivos viejos que quedaron reemplazados.
        if ($nuevaFoto !== null && !empty($tecnico['foto_carnet']) && strpos($tecnico['foto_carnet'], 'carnet_perfil_') === 0) {
            @unlink(__DIR__ . '/../uploads/carnet/' . basename($tecnico['foto_carnet']));
        }
        if (!empty($tecnico['banner']) && $bannerFinal !== $tecnico['banner']) {
            @unlink(__DIR__ . '/../uploads/banner/' . basename($tecnico['banner']));
        }

        flash('success', 'Perfil actualizado', 'Tus cambios se guardaron correctamente.');
        header('Location: ' . BASE_URL . '/tecnico/perfil.php');
        exit();
    }

    $abrirModal = true;
}

$perfil      = cargarPerfil($conexion, 'tecnico', $idTecnico);
$completitud = completitudPerfil($perfil);

include __DIR__ . '/views/perfil.view.php';
