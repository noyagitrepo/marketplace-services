<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/perfil.php';

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'cliente') {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

$idCliente = (int) $_SESSION['id_cliente'];
asegurarColumnasCliente($conexion);

$errores = '';

$st = $conexion->prepare('SELECT * FROM clientes WHERE id_cliente = :id');
$st->execute([':id' => $idCliente]);
$cliente = $st->fetch(PDO::FETCH_ASSOC);
if (!$cliente) {
    header('Location: ' . BASE_URL . '/auth/logout.php');
    exit();
}

// Valores del formulario (los actuales, o lo que se envió si hubo errores).
$form = [
    'sobre_mi'  => $cliente['sobre_mi'] ?? '',
    'telefono'  => $cliente['telefono'] ?? '',
    'direccion' => $cliente['direccion'] ?? '',
];
$abrirModal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $form['sobre_mi']  = trim($_POST['sobre_mi'] ?? '');
    $form['telefono']  = trim($_POST['telefono'] ?? '');
    $form['direccion'] = trim($_POST['direccion'] ?? '');

    if (mb_strlen($form['sobre_mi']) > 1000) {
        $errores .= '<li>"Sobre mí" puede tener hasta 1000 caracteres</li>';
    }
    if ($form['telefono'] !== '' && !preg_match('/^[0-9 +()\-]{6,20}$/', $form['telefono'])) {
        $errores .= '<li>El teléfono solo puede tener números, espacios, + y guiones (hasta 20 caracteres)</li>';
    }
    if ($form['direccion'] === '') {
        $errores .= '<li>La dirección es obligatoria: se usa como "mi hogar" en tus pedidos</li>';
    } elseif (mb_strlen($form['direccion']) > 255) {
        $errores .= '<li>La dirección puede tener hasta 255 caracteres</li>';
    }

    $nuevaFoto   = guardarImagenPerfil('foto', __DIR__ . '/../uploads/carnet/', 'cliente', $idCliente, $errores, 'La foto de perfil');
    $nuevoBanner = guardarImagenPerfil('banner', __DIR__ . '/../uploads/banner/', 'banner_cli', $idCliente, $errores, 'El banner');

    if (empty($errores)) {
        $bannerFinal = $cliente['banner'];
        if ($nuevoBanner !== null) {
            $bannerFinal = $nuevoBanner;
        } elseif (!empty($_POST['quitar_banner'])) {
            $bannerFinal = null;
        }

        $fotoFinal = $cliente['foto'];
        if ($nuevaFoto !== null) {
            $fotoFinal = $nuevaFoto;
        } elseif (!empty($_POST['quitar_foto'])) {
            $fotoFinal = null;
        }

        $st = $conexion->prepare('
            UPDATE clientes SET
                sobre_mi = :sobre, telefono = :tel, direccion = :dir,
                foto = :foto, banner = :banner
            WHERE id_cliente = :id
        ');
        $st->execute([
            ':sobre'  => $form['sobre_mi'] !== '' ? $form['sobre_mi'] : null,
            ':tel'    => $form['telefono'] !== '' ? $form['telefono'] : null,
            ':dir'    => $form['direccion'],
            ':foto'   => $fotoFinal,
            ':banner' => $bannerFinal,
            ':id'     => $idCliente,
        ]);

        // Borramos los archivos viejos que quedaron reemplazados.
        if (!empty($cliente['foto']) && $fotoFinal !== $cliente['foto']) {
            @unlink(__DIR__ . '/../uploads/carnet/' . basename($cliente['foto']));
        }
        if (!empty($cliente['banner']) && $bannerFinal !== $cliente['banner']) {
            @unlink(__DIR__ . '/../uploads/banner/' . basename($cliente['banner']));
        }

        flash('success', 'Perfil actualizado', 'Tus cambios se guardaron correctamente.');
        header('Location: ' . BASE_URL . '/cliente/perfil.php');
        exit();
    }

    $abrirModal = true;
}

$perfil      = cargarPerfil($conexion, 'cliente', $idCliente);
$completitud = completitudPerfil($perfil);

include __DIR__ . '/views/perfil.view.php';
