<?php
$pageTitle = 'Marketplace | Inicio';
// El header/hero global usa el mismo texto que tenía esta página.
$heroTitle = 'Nuevo día, nuevos problemas, <br class="d-none d-md-inline">pero nosotros te ayudamos a solucionarlos';
include __DIR__ . '/../../includes/header.view.php';

// Helper local: formatea una fecha DATETIME de MySQL como "12 de Agosto, 2026".
$meses = [1 => 'Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
$formatearFecha = function (?string $fecha) use ($meses): string {
    if (!$fecha) {
        return '';
    }
    $ts = strtotime($fecha);
    return (int) date('j', $ts) . ' de ' . $meses[(int) date('n', $ts)] . ', ' . date('Y', $ts);
};

// Helper local: dibuja el puntaje (escala 0-10) como 5 estrellas Font Awesome.
$renderEstrellas = function ($rating10): string {
    $rating5 = max(0, min(5, $rating10 / 2));
    $llenas  = (int) floor($rating5);
    $media   = ($rating5 - $llenas) >= 0.5;
    $vacias  = 5 - $llenas - ($media ? 1 : 0);

    $html = '';
    for ($i = 0; $i < $llenas; $i++) {
        $html .= '<i class="fa-solid fa-star"></i>';
    }
    if ($media) {
        $html .= '<i class="fa-solid fa-star-half-stroke"></i>';
    }
    for ($i = 0; $i < $vacias; $i++) {
        $html .= '<i class="fa-regular fa-star"></i>';
    }
    return $html;
};

// Helper local: URL de la foto carnet del técnico, o el avatar genérico si no cargó una.
require_once __DIR__ . '/../../includes/perfil.php';
$fotoTecnico = function (?string $fotoCarnet): string {
    return fotoPerfilUrl('tecnico', $fotoCarnet);
};

$maxServicio = 0;
foreach ($serviciosDestacados as $s) {
    $maxServicio = max($maxServicio, (int) $s['total']);
}
?>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/cliente/style.css?v=<?php echo @filemtime(__DIR__ . '/../style.css'); ?>">

<div class="container py-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-3">
        <div>
            <p class="section-eyebrow mb-1"><i class="fa-solid fa-clock-rotate-left me-1"></i> Basado en tu historial</p>
            <h1 class="h3 fw-bold mb-0">Perfiles que más contratás</h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?php echo BASE_URL; ?>/cliente/pedido.php#realizados" class="btn btn-outline-primary btn-lg">
                <i class="fa-solid fa-list-check me-2"></i>Ver pedidos
            </a>
            <a href="<?php echo BASE_URL; ?>/cliente/pedido.php" class="btn btn-primary btn-lg btn-cta">
                <i class="fa-solid fa-paper-plane me-2"></i>Enviar pedido
            </a>
        </div>
    </div>
    <hr class="section-divider mt-3 mb-4">

    <?php if (empty($perfilesFrecuentes)): ?>
        <div class="empty-state text-center mb-5">
            <i class="fa-solid fa-user-clock empty-state-icon"></i>
            <p class="fw-semibold mb-1">Todavía no le enviaste pedidos a ningún técnico</p>
            <p class="text-secondary mb-3">Enviá tu primer pedido y acá vas a ver a los técnicos que más contratás.</p>
            <a href="<?php echo BASE_URL; ?>/cliente/pedido.php" class="btn btn-outline-primary">
                <i class="fa-solid fa-paper-plane me-1"></i> Enviar mi primer pedido
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4 mb-5">
            <?php foreach ($perfilesFrecuentes as $posicion => $t): ?>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="profile-card profile-card-ranked p-3 position-relative">
                        <?php if ($posicion === 0): ?>
                            <span class="rank-badge rank-badge-top"><i class="fa-solid fa-crown me-1"></i>Más contratado</span>
                        <?php else: ?>
                            <span class="rank-badge">#<?php echo $posicion + 1; ?></span>
                        <?php endif; ?>

                        <div class="d-flex align-items-center gap-3 mt-2">
                            <a href="<?php echo htmlspecialchars(urlPerfil('tecnico', (int) $t['id_solicitud'])); ?>" title="Ver perfil">
                                <img src="<?php echo htmlspecialchars($fotoTecnico($t['foto_carnet'])); ?>" alt="" class="avatar avatar-generico" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">
                            </a>
                            <div>
                                <p class="fw-semibold mb-0"><a href="<?php echo htmlspecialchars(urlPerfil('tecnico', (int) $t['id_solicitud'])); ?>" class="link-perfil"><?php echo htmlspecialchars($t['nombre'] . ' ' . $t['apellido']); ?></a></p>
                                <?php if ($t['rating_promedio'] !== null): ?>
                                    <div class="estrellas estrellas-sm" title="<?php echo htmlspecialchars($t['rating_promedio']); ?>/10">
                                        <?php echo $renderEstrellas((float) $t['rating_promedio']); ?>
                                        <span class="text-secondary small ms-1">(<?php echo (int) $t['rating_cantidad']; ?>)</span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-secondary small fst-italic">Sin calificaciones aún</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <hr>
                        <p class="small text-secondary mb-1">
                            <i class="fa-solid fa-screwdriver-wrench me-1 icono-dato"></i>
                            <?php echo htmlspecialchars($t['especialidad_frecuente'] ?: $t['zonas_trabajo']); ?>
                        </p>
                        <p class="small text-secondary mb-1">
                            <i class="fa-regular fa-calendar me-1 icono-dato"></i>
                            Última vez: <?php echo htmlspecialchars($formatearFecha($t['ultima_contratacion'])); ?>
                        </p>
                        <p class="small text-secondary mb-3">
                            <i class="fa-solid fa-repeat me-1 icono-dato"></i>
                            Contratado <?php echo (int) $t['total_contratado']; ?> <?php echo $t['total_contratado'] == 1 ? 'vez' : 'veces'; ?>
                        </p>
                        <?php
                            // Ya no se elige técnico: el pedido lo toma el primero disponible.
                            $paramsRecontratar = [];
                            if (!empty($t['especialidad_frecuente'])) {
                                $paramsRecontratar['especialidad'] = $t['especialidad_frecuente'];
                            }
                        ?>
                        <div class="d-flex gap-2">
                            <a href="<?php echo htmlspecialchars(urlPerfil('tecnico', (int) $t['id_solicitud'])); ?>" class="btn btn-sm btn-outline-secondary flex-fill">
                                <i class="fa-regular fa-user me-1"></i> Ver perfil
                            </a>
                            <a href="<?php echo BASE_URL; ?>/cliente/pedido.php?<?php echo htmlspecialchars(http_build_query($paramsRecontratar)); ?>" class="btn btn-sm btn-outline-primary flex-fill">
                                <i class="fa-solid fa-rotate-right me-1"></i> Pedir de nuevo
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php for ($i = count($perfilesFrecuentes); $i < 3; $i++): ?>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="empty-state empty-state-slot h-100 d-flex flex-column align-items-center justify-content-center text-center">
                        <i class="fa-solid fa-user-plus empty-state-icon"></i>
                        <p class="fw-semibold mb-1">Todavía tenés lugar acá</p>
                        <p class="text-secondary small mb-3">Contratá a otro técnico y va a aparecer en este ranking.</p>
                        <a href="<?php echo BASE_URL; ?>/cliente/pedido.php" class="btn btn-sm btn-outline-primary">
                            <i class="fa-solid fa-paper-plane me-1"></i> Enviar pedido
                        </a>
                    </div>
                </div>
            <?php endfor; ?>
        </div>
    <?php endif; ?>

    <div class="row g-4">

        <div class="col-12 col-lg-6">
            <div class="section-title mb-3">
                <span class="icon-badge"><i class="fa-solid fa-fire"></i></span>
                <h2 class="h5 fw-bold mb-0">Servicios destacados</h2>
            </div>
            <?php if (empty($serviciosDestacados)): ?>
                <p class="text-secondary">Todavía no hay pedidos registrados en el sitio.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($serviciosDestacados as $pos => $s): ?>
                        <?php
                            $rangoClase = ['rango-oro', 'rango-plata', 'rango-bronce'][$pos] ?? 'rango-azul';
                            // Colores en línea para que se vean siempre, aunque el navegador tenga un CSS viejo en caché.
                            $colorRango = ['#d4a017', '#9aa5b1', '#b0702f'][$pos] ?? '#2f6fdb';
                        ?>
                        <?php $porcentaje = $maxServicio > 0 ? round(((int) $s['total'] / $maxServicio) * 100) : 0; ?>
                        <div class="servicio-item <?php echo $rangoClase; ?>" style="border-left: 5px solid <?php echo $colorRango; ?>;">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold servicio-nombre" style="color: <?php echo $colorRango; ?>;"><i class="fa-solid <?php echo $pos < 3 ? 'fa-medal' : 'fa-wrench'; ?> me-2"></i><?php echo htmlspecialchars($s['especialidad']); ?></span>
                                <span class="text-secondary small"><?php echo number_format((int) $s['total'], 0, ',', '.'); ?> contrataciones</span>
                            </div>
                            <div class="progress servicio-progress" role="progressbar" aria-valuenow="<?php echo $porcentaje; ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" style="width: <?php echo $porcentaje; ?>%; background-color: <?php echo $colorRango; ?>;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-12 col-lg-6">
            <div class="section-title mb-3">
                <span class="icon-badge"><i class="fa-solid fa-comment-dots"></i></span>
                <h2 class="h5 fw-bold mb-0">Opiniones de clientes</h2>
            </div>
            <?php if (empty($opiniones)): ?>
                <p class="text-secondary">Todavía no hay opiniones cargadas.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($opiniones as $o): ?>
                        <div class="info-card opinion-card p-3">
                            <i class="fa-solid fa-quote-left quote-icon"></i>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?php echo BASE_URL; ?>/assets/img/avatar-generico.png" alt="" class="avatar avatar-generico avatar-sm">
                                    <div>
                                        <p class="fw-semibold mb-0">Cliente anónimo</p>
                                        <span class="text-secondary small">
                                            sobre <?php echo htmlspecialchars($o['nombre_tecnico'] . ' ' . $o['apellido_tecnico']); ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="estrellas estrellas-sm text-nowrap">
                                    <?php echo $renderEstrellas((float) $o['puntaje']); ?>
                                </div>
                            </div>
                            <p class="small mb-0 fst-italic">"<?php echo nl2br(htmlspecialchars($o['comentario'])); ?>"</p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

</div>

<?php include __DIR__ . '/../../includes/footer.view.php'; ?>
