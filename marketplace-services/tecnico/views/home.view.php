<?php
$pageTitle = 'Marketplace | Inicio';
$heroTitle = 'Ayudar puede mejorar el día o la vida de alguien';
include __DIR__ . '/../../includes/header.view.php';

$maxServicio = 0;
foreach ($serviciosDestacados as $s) {
    $maxServicio = max($maxServicio, (int) $s['total']);
}
?>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/tecnico/style.css?v=<?php echo @filemtime(__DIR__ . '/../style.css'); ?>">

<div class="container py-5">

    <?php include __DIR__ . '/_cabecera.php'; ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-3">
        <div>
            <h1 class="h3 fw-bold mb-0">
                Pedidos disponibles
                <span class="badge text-bg-warning rounded-pill align-middle fs-6" data-cuenta="disponibles" data-ocultar-cero<?php echo $cuentas['disponibles'] === 0 ? ' hidden' : ''; ?>><?php echo (int) $cuentas['disponibles']; ?></span>
            </h1>
        </div>
        <a href="<?php echo BASE_URL; ?>/tecnico/perfil.php" class="btn btn-outline-primary btn-lg btn-cta">
            <i class="fa-solid fa-sliders me-2"></i>Mis especialidades
        </a>
    </div>
    <hr class="section-divider mt-3 mb-4">

    <!-- Se actualiza sola (ver live.js) -->
    <div id="contenido-disponibles" class="mb-5" data-hash="<?php echo md5($htmlDisponibles); ?>"
         data-vivo-vista="disponibles"
         data-vivo-url="<?php echo BASE_URL; ?>/tecnico/pedidos_fragmento.php?vista=disponibles"><?php echo $htmlDisponibles; ?></div>

    <div class="row g-4">

        <div class="col-12 col-lg-6">
            <div class="section-title mb-3">
                <span class="icon-badge"><i class="fa-solid fa-fire"></i></span>
                <h2 class="h5 fw-bold mb-0">Servicios más pedidos</h2>
            </div>
            <?php if (empty($serviciosDestacados)): ?>
                <p class="text-secondary">Todavía no hay pedidos registrados en el sitio.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($serviciosDestacados as $pos => $s): ?>
                        <?php
                            $rangoClase = ['rango-oro', 'rango-plata', 'rango-bronce'][$pos] ?? 'rango-azul';
                            $porcentaje = $maxServicio > 0 ? round(((int) $s['total'] / $maxServicio) * 100) : 0;
                            $esMia      = tecnicoOfrece($espTecnico, $s['especialidad']) && trim((string) $espTecnico) !== '' && $s['especialidad'] !== 'Otro';
                        ?>
                        <div class="servicio-item <?php echo $rangoClase; ?>">
                            <div class="d-flex justify-content-between align-items-center mb-1 gap-2">
                                <span class="fw-semibold servicio-nombre">
                                    <i class="fa-solid <?php echo $pos < 3 ? 'fa-medal' : 'fa-wrench'; ?> me-2"></i><?php echo htmlspecialchars($s['especialidad']); ?>
                                    <?php if ($esMia): ?><span class="badge text-bg-light border ms-1 fw-normal">Tu especialidad</span><?php endif; ?>
                                </span>
                                <span class="text-secondary small text-nowrap"><?php echo number_format((int) $s['total'], 0, ',', '.'); ?> pedidos</span>
                            </div>
                            <div class="progress servicio-progress" role="progressbar" aria-valuenow="<?php echo $porcentaje; ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?php echo $porcentaje; ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-12 col-lg-6">
            <div class="section-title mb-3">
                <span class="icon-badge"><i class="fa-solid fa-comment-dots"></i></span>
                <h2 class="h5 fw-bold mb-0">Reseñas de tu trabajo</h2>
            </div>
            <?php if (empty($resenas)): ?>
                <div class="empty-state empty-state-compact text-center">
                    <i class="fa-regular fa-comment-dots empty-state-icon"></i>
                    <p class="text-secondary mb-0">Todavía no tenés reseñas. Cada trabajo finalizado es una oportunidad de sumar una.</p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($resenas as $r): ?>
                        <div class="info-card opinion-card p-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?php echo BASE_URL; ?>/assets/img/avatar-generico.png" alt="" class="avatar avatar-generico avatar-sm">
                                    <div>
                                        <p class="fw-semibold mb-0">Cliente anónimo</p>
                                        <span class="text-secondary small"><?php echo (int) $r['puntaje']; ?>/10</span>
                                    </div>
                                </div>
                                <div class="estrellas estrellas-sm text-nowrap">
                                    <?php echo estrellasHtml((float) $r['puntaje']); ?>
                                </div>
                            </div>
                            <p class="small mb-0 fst-italic"><?php echo nl2br(htmlspecialchars($r['comentario'])); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

    <div class="empty-state empty-state-compact text-center mt-5">
        <i class="fa-regular fa-circle-question empty-state-icon"></i>
        <p class="fw-semibold mb-1">¿Necesitás ayuda?</p>
        <p class="text-secondary mb-0">Contactanos desde el pie de página.</p>
    </div>

</div>

<script src="<?php echo BASE_URL; ?>/tecnico/live.js?v=<?php echo @filemtime(__DIR__ . '/../live.js'); ?>"></script>
<?php include __DIR__ . '/../../includes/footer.view.php'; ?>
