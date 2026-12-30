<?php
/**
 * Perfil estilo LinkedIn, compartido por:
 *   - tecnico/perfil.php  (perfil propio del técnico, editable)
 *   - cliente/perfil.php  (perfil propio del cliente, editable)
 *   - ver_perfil.php      (perfil de otra persona, solo lectura)
 *
 * Variables: $perfil (ver cargarPerfil) y $ctx:
 *   propio       bool    es el perfil del usuario logueado (muestra botones de editar)
 *   contacto     bool    el visor puede ver el contacto
 *   acciones     string  HTML de botones extra (ej. "Enviar pedido")
 *   otros        array   técnicos sugeridos para la barra lateral
 *   completitud  array   porcentaje + pendientes (solo perfil propio)
 */
$propio   = !empty($ctx['propio']);
$contacto = $propio || !empty($ctx['contacto']);
$acciones = $ctx['acciones'] ?? '';
$otros    = $ctx['otros'] ?? [];
$compl    = $ctx['completitud'] ?? null;
$esTec    = $perfil['tipo'] === 'tecnico';
$h        = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$bannerStyle = $perfil['banner_url'] ? "background-image: url('" . $h($perfil['banner_url']) . "');" : '';
$resenas     = $perfil['resenas'];
$resenasVisibles = 3;
?>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/includes/perfil.css?v=<?php echo @filemtime(__DIR__ . '/perfil.css'); ?>">

<div class="container py-4 perfil-li">
    <div class="row g-3">

        <!-- ============ Columna principal ============ -->
        <div class="col-12 col-lg-8">

            <!-- Cabecera: banner + foto + datos -->
            <section class="li-card li-hero">
                <div class="li-banner" style="<?php echo $bannerStyle; ?>">
                    <?php if ($propio): ?>
                        <button type="button" class="li-icon-btn li-banner-edit" data-bs-toggle="modal" data-bs-target="#modalPerfil" title="Editar foto y banner" aria-label="Editar foto y banner">
                            <i class="fa-solid fa-camera"></i>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="li-hero-body">
                    <img src="<?php echo $h($perfil['foto_url']); ?>" alt="Foto de <?php echo $h($perfil['nombre']); ?>" class="li-avatar" width="152" height="152" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">

                    <?php if ($propio): ?>
                        <button type="button" class="li-icon-btn li-hero-edit" data-bs-toggle="modal" data-bs-target="#modalPerfil" title="Editar perfil" aria-label="Editar perfil">
                            <i class="fa-solid fa-pencil"></i>
                        </button>
                    <?php endif; ?>

                    <div class="row g-3 li-hero-row">
                        <div class="col-12 col-md-7">
                            <h1 class="li-nombre"><?php echo $h($perfil['nombre']); ?></h1>
                            <p class="li-titular"><?php echo $h($perfil['titular']); ?></p>

                            <p class="li-meta">
                                <?php if ($perfil['ubicacion']): ?>
                                    <i class="fa-solid fa-location-dot"></i> <?php echo $h($perfil['ubicacion']); ?> ·
                                <?php endif; ?>
                                <a href="#" class="li-link" data-bs-toggle="modal" data-bs-target="#modalContacto">Información de contacto</a>
                            </p>

                            <p class="li-meta mb-0">
                                <?php if ($perfil['rating'] !== null): ?>
                                    <span class="estrellas"><?php echo estrellasHtml($perfil['rating']); ?></span>
                                    <strong><?php echo $h($perfil['rating']); ?>/10</strong> ·
                                    <a href="#resenas" class="li-link"><?php echo $perfil['cantidad']; ?> <?php echo $perfil['cantidad'] === 1 ? 'opinión' : 'opiniones'; ?></a>
                                <?php else: ?>
                                    <i class="fa-regular fa-star"></i> <span class="fst-italic">Todavía sin calificaciones</span>
                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="col-12 col-md-5">
                            <ul class="li-side-list">
                                <?php if ($esTec): ?>
                                    <?php if (!empty($perfil['especialidades'])): ?>
                                        <li><span class="li-logo"><i class="fa-solid fa-screwdriver-wrench"></i></span><?php echo $h($perfil['especialidades'][0]); ?><?php echo count($perfil['especialidades']) > 1 ? ' y ' . (count($perfil['especialidades']) - 1) . ' más' : ''; ?></li>
                                    <?php endif; ?>
                                    <?php if (!empty($perfil['educacion'])): ?>
                                        <li><span class="li-logo"><i class="fa-solid fa-graduation-cap"></i></span><?php echo $h($perfil['educacion']); ?></li>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <li><span class="li-logo"><i class="fa-solid fa-clipboard-check"></i></span><?php echo (int) $perfil['finalizados']; ?> <?php echo $perfil['finalizados'] === 1 ? 'pedido finalizado' : 'pedidos finalizados'; ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="li-actions">
                        <?php if ($propio): ?>
                            <button type="button" class="btn btn-primary li-pill" data-bs-toggle="modal" data-bs-target="#modalPerfil">
                                <i class="fa-solid fa-pen me-2"></i>Editar perfil
                            </button>
                        <?php endif; ?>
                        <?php echo $acciones; ?>
                        <button type="button" class="btn btn-outline-primary li-pill" data-bs-toggle="modal" data-bs-target="#modalContacto">
                            <i class="fa-regular fa-address-card me-2"></i>Contacto
                        </button>
                    </div>
                </div>
            </section>

            <!-- Acerca de -->
            <?php if (!empty($perfil['sobre_mi']) || $propio): ?>
            <section class="li-card li-section">
                <div class="li-section-head">
                    <h2>Acerca de</h2>
                    <?php if ($propio): ?>
                        <button type="button" class="li-icon-btn" data-bs-toggle="modal" data-bs-target="#modalPerfil" title="Editar" aria-label="Editar Acerca de"><i class="fa-solid fa-pencil"></i></button>
                    <?php endif; ?>
                </div>
                <?php if (!empty($perfil['sobre_mi'])): ?>
                    <p class="mb-0"><?php echo nl2br($h($perfil['sobre_mi'])); ?></p>
                <?php else: ?>
                    <p class="text-secondary fst-italic mb-0">
                        <?php echo $esTec
                            ? 'Contale a tus clientes quién sos y cómo trabajás.'
                            : 'Contale a los técnicos algo sobre vos y tu hogar (por ejemplo, si hay mascotas o cómo llegar).'; ?>
                    </p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <!-- Experiencia (solo técnicos) -->
            <?php if ($esTec): ?>
            <section class="li-card li-section">
                <div class="li-section-head">
                    <h2>Experiencia</h2>
                    <?php if ($propio): ?>
                        <button type="button" class="li-icon-btn" data-bs-toggle="modal" data-bs-target="#modalPerfil" title="Editar" aria-label="Editar especialidades"><i class="fa-solid fa-pencil"></i></button>
                    <?php endif; ?>
                </div>
                <?php if (empty($perfil['experiencia'])): ?>
                    <p class="text-secondary fst-italic mb-0">Todavía no cargó especialidades.</p>
                <?php else: ?>
                    <ul class="li-items">
                        <?php foreach ($perfil['experiencia'] as $e): ?>
                            <li>
                                <span class="li-logo li-logo-lg"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                                <div>
                                    <p class="li-item-title"><?php echo $h($e['especialidad']); ?></p>
                                    <p class="li-item-sub">
                                        <?php if ($e['trabajos'] > 0): ?>
                                            <?php echo $e['trabajos']; ?> <?php echo $e['trabajos'] === 1 ? 'trabajo finalizado' : 'trabajos finalizados'; ?> en Marketplace
                                        <?php else: ?>
                                            Sin trabajos finalizados todavía
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <?php if (!empty($perfil['educacion']) || $propio): ?>
            <section class="li-card li-section">
                <div class="li-section-head">
                    <h2>Educación</h2>
                    <?php if ($propio): ?>
                        <button type="button" class="li-icon-btn" data-bs-toggle="modal" data-bs-target="#modalPerfil" title="Editar" aria-label="Editar educación"><i class="fa-solid fa-pencil"></i></button>
                    <?php endif; ?>
                </div>
                <?php if (!empty($perfil['educacion'])): ?>
                    <ul class="li-items">
                        <li>
                            <span class="li-logo li-logo-lg"><i class="fa-solid fa-graduation-cap"></i></span>
                            <div><p class="li-item-title mb-0"><?php echo $h($perfil['educacion']); ?></p></div>
                        </li>
                    </ul>
                <?php else: ?>
                    <p class="text-secondary fst-italic mb-0">Sumá tu formación, por ejemplo: "Técnico electricista, EEST N°1".</p>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <section class="li-card li-section">
                <div class="li-section-head">
                    <h2>Zonas de trabajo</h2>
                    <?php if ($propio): ?>
                        <button type="button" class="li-icon-btn" data-bs-toggle="modal" data-bs-target="#modalPerfil" title="Editar" aria-label="Editar zonas"><i class="fa-solid fa-pencil"></i></button>
                    <?php endif; ?>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($perfil['zonas'] as $z): ?>
                        <span class="li-chip"><i class="fa-solid fa-location-dot me-1"></i><?php echo $h($z); ?></span>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <!-- Opiniones -->
            <section class="li-card li-section" id="resenas">
                <div class="li-section-head">
                    <h2>Opiniones <?php if ($perfil['cantidad'] > 0): ?><span class="li-count"><?php echo $perfil['cantidad']; ?></span><?php endif; ?></h2>
                </div>

                <?php if ($perfil['rating'] !== null): ?>
                    <div class="li-rating-resumen">
                        <span class="li-rating-numero"><?php echo $h($perfil['rating']); ?></span>
                        <div>
                            <div class="estrellas"><?php echo estrellasHtml($perfil['rating']); ?></div>
                            <span class="text-secondary small">sobre 10, según <?php echo $perfil['cantidad']; ?> <?php echo $perfil['cantidad'] === 1 ? 'calificación' : 'calificaciones'; ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($resenas)): ?>
                    <p class="text-secondary mb-0"><?php echo $propio ? 'Todavía no tenés opiniones con comentarios.' : 'Todavía no tiene opiniones con comentarios.'; ?></p>
                <?php else: ?>
                    <ul class="li-resenas">
                        <?php foreach ($resenas as $i => $r): ?>
                            <li class="<?php echo $i >= $resenasVisibles ? 'collapse resenas-extra' : ''; ?>">
                                <img src="<?php echo BASE_URL; ?>/assets/img/avatar-generico.png" alt="" class="li-avatar-sm" width="40" height="40">
                                <div class="flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <p class="li-item-title mb-0"><?php echo $esTec ? 'Cliente anónimo' : 'Técnico anónimo'; ?></p>
                                            <p class="li-item-sub mb-1"><?php echo $h(date('d/m/Y', strtotime($r['fecha']))); ?></p>
                                        </div>
                                        <span class="badge text-bg-primary"><?php echo (int) $r['puntaje']; ?>/10</span>
                                    </div>
                                    <p class="mb-0 small"><?php echo nl2br($h($r['comentario'])); ?></p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if (count($resenas) > $resenasVisibles): ?>
                        <button type="button" class="li-more" data-bs-toggle="collapse" data-bs-target=".resenas-extra" aria-expanded="false">
                            Mostrar todas las opiniones (<?php echo count($resenas); ?>) <i class="fa-solid fa-arrow-right ms-1"></i>
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        </div>

        <!-- ============ Barra lateral ============ -->
        <aside class="col-12 col-lg-4">

            <?php if ($propio && $compl): ?>
            <section class="li-card li-section">
                <div class="li-section-head"><h2>Fuerza del perfil</h2></div>
                <div class="d-flex justify-content-between small mb-1">
                    <span class="text-secondary"><?php echo $compl['porcentaje'] === 100 ? '¡Perfil completo!' : 'Seguí completando tu perfil'; ?></span>
                    <strong><?php echo $compl['porcentaje']; ?>%</strong>
                </div>
                <div class="progress li-progress" role="progressbar" aria-valuenow="<?php echo $compl['porcentaje']; ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: <?php echo $compl['porcentaje']; ?>%;"></div>
                </div>
                <?php if (!empty($compl['faltan'])): ?>
                    <ul class="li-todo">
                        <?php foreach ($compl['faltan'] as $falta): ?>
                            <li><a href="#" data-bs-toggle="modal" data-bs-target="#modalPerfil"><i class="fa-solid fa-plus"></i> <?php echo $h($falta); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <?php endif; ?>

            <?php if (!empty($otros)): ?>
            <section class="li-card li-section">
                <div class="li-section-head"><h2>Otros técnicos para vos</h2></div>
                <ul class="li-sugeridos">
                    <?php foreach ($otros as $o): ?>
                        <li>
                            <a href="<?php echo $h(urlPerfil('tecnico', $o['id'])); ?>" class="d-flex gap-2 text-decoration-none">
                                <img src="<?php echo $h($o['foto_url']); ?>" alt="" class="li-avatar-md" width="56" height="56" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">
                                <div>
                                    <p class="li-item-title mb-0"><?php echo $h($o['nombre']); ?></p>
                                    <p class="li-item-sub mb-0"><?php echo $h($o['titular']); ?></p>
                                    <p class="li-item-sub mb-0">
                                        <?php if ($o['rating'] !== null): ?>
                                            <i class="fa-solid fa-star text-warning"></i> <?php echo $h($o['rating']); ?>/10
                                        <?php else: ?>
                                            Sin calificaciones
                                        <?php endif; ?>
                                    </p>
                                </div>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php endif; ?>

        </aside>
    </div>
</div>

<!-- Modal: información de contacto -->
<div class="modal fade" id="modalContacto" tabindex="-1" aria-labelledby="modalContactoLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold" id="modalContactoLabel">Información de contacto</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <img src="<?php echo $h($perfil['foto_url']); ?>" alt="" class="li-avatar-md" width="56" height="56" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">
                    <div>
                        <p class="fw-semibold mb-0"><?php echo $h($perfil['nombre']); ?></p>
                        <p class="small text-secondary mb-0"><?php echo $h($perfil['titular']); ?></p>
                    </div>
                </div>

                <?php if ($contacto): ?>
                    <ul class="li-contacto">
                        <li><i class="fa-solid fa-envelope"></i><a href="mailto:<?php echo $h($perfil['correo']); ?>"><?php echo $h($perfil['correo']); ?></a></li>
                        <?php if (!empty($perfil['telefono'])): ?>
                            <li><i class="fa-solid fa-phone"></i><a href="tel:<?php echo $h($perfil['telefono']); ?>"><?php echo $h($perfil['telefono']); ?></a></li>
                        <?php endif; ?>
                        <?php if ($propio && !$esTec && !empty($perfil['direccion'])): ?>
                            <li><i class="fa-solid fa-house"></i><?php echo $h($perfil['direccion']); ?></li>
                        <?php endif; ?>
                        <?php if ($esTec && $perfil['edad'] !== null): ?>
                            <li><i class="fa-solid fa-cake-candles"></i><?php echo (int) $perfil['edad']; ?> años</li>
                        <?php endif; ?>
                    </ul>
                <?php else: ?>
                    <div class="alert alert-light border mb-0">
                        <i class="fa-solid fa-lock me-2"></i>
                        El contacto de este técnico se comparte cuando acepta tu pedido.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
