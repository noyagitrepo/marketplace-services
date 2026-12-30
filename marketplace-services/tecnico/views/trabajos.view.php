<?php
$pageTitle = 'Marketplace | Mis trabajos';
$heroTitle = 'Mis trabajos';
include __DIR__ . '/../../includes/header.view.php';
?>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/tecnico/style.css?v=<?php echo @filemtime(__DIR__ . '/../style.css'); ?>">

<div class="container py-5">

    <?php include __DIR__ . '/_cabecera.php'; ?>

    <div class="mb-2">
        <h1 class="h3 fw-bold mb-0">Seguimiento de tus trabajos</h1>
    </div>
    <hr class="section-divider mt-3 mb-4">

    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3"><?php echo $errores; ?></ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($exito)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($exito); ?></div>
    <?php endif; ?>

    <!-- Se actualiza solo (ver live.js) -->
    <div id="contenido-trabajos" data-hash="<?php echo md5($htmlTrabajos); ?>"
         data-vivo-vista="trabajos"
         data-vivo-url="<?php echo BASE_URL; ?>/tecnico/pedidos_fragmento.php?vista=trabajos"><?php echo $htmlTrabajos; ?></div>

</div>

<script src="<?php echo BASE_URL; ?>/tecnico/live.js?v=<?php echo @filemtime(__DIR__ . '/../live.js'); ?>"></script>
<?php include __DIR__ . '/../../includes/footer.view.php'; ?>
