<?php
// Listas de "Mis trabajos". La usan la página (trabajos.view.php) y el refresco en vivo (pedidos_fragmento.php).
require_once __DIR__ . '/../../includes/perfil.php';

// Encabezado de tarjeta: foto + nombre + estrellas del cliente.
$cabeceraCliente = function (array $t): void {
    $nombre = trim($t['nombre'] . ' ' . $t['apellido']);
    $url    = urlPerfil('cliente', (int) $t['id_cliente']);
    ?>
    <div class="d-flex align-items-center gap-3">
        <a href="<?php echo htmlspecialchars($url); ?>" title="Ver perfil">
            <img src="<?php echo htmlspecialchars(fotoPerfilUrl('cliente', $t['foto_cliente'])); ?>" alt="" class="avatar avatar-generico" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">
        </a>
        <div>
            <p class="fw-semibold mb-0"><a href="<?php echo htmlspecialchars($url); ?>" class="link-perfil"><?php echo htmlspecialchars($nombre); ?></a></p>
            <?php if ($t['rating_cliente'] !== null): ?>
                <div class="estrellas estrellas-sm" title="<?php echo htmlspecialchars($t['rating_cliente']); ?>/10">
                    <?php echo estrellasHtml((float) $t['rating_cliente']); ?>
                    <span class="text-secondary small ms-1">(<?php echo (int) $t['cantidad_cliente']; ?>)</span>
                </div>
            <?php else: ?>
                <span class="text-secondary small fst-italic">Cliente sin calificaciones aún</span>
            <?php endif; ?>
        </div>
    </div>
    <?php
};
?>
<?php if (!empty($trabajosPorConfirmar)): ?>
    <div class="section-title mb-3">
        <span class="icon-badge"><i class="fa-solid fa-hourglass-half"></i></span>
        <h2 class="h5 fw-bold mb-0">
            Esperando al cliente
            <span class="badge text-bg-info rounded-pill align-middle"><?php echo count($trabajosPorConfirmar); ?></span>
        </h2>
    </div>
    <div class="row g-4 mb-5">
        <?php foreach ($trabajosPorConfirmar as $t): ?>
            <div class="col-12 col-lg-6">
                <div class="info-card pedido-card pedido-card-por_confirmar p-3 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <?php $cabeceraCliente($t); ?>
                        <span class="badge text-bg-info flex-shrink-0"><i class="fa-solid fa-user-check me-1"></i>Por confirmar</span>
                    </div>

                    <?php renderEtapas($t['estado'], $fechasEtapas[$t['id_pedido']] ?? []); ?>

                    <p class="fw-semibold mb-2"><?php echo htmlspecialchars($t['titulo']); ?></p>
                    <p class="mb-2"><span class="chip-esp"><i class="fa-solid fa-screwdriver-wrench"></i><?php echo htmlspecialchars($t['especialidad']); ?></span></p>
                    <p class="small text-secondary mb-1">
                        <i class="fa-regular fa-calendar me-1 icono-dato"></i>
                        Visita: <?php echo htmlspecialchars(fechaCorta($t['fecha_visita'])); ?>, <?php echo htmlspecialchars(substr($t['hora_visita'], 0, 5)); ?> hs
                    </p>
                    <p class="small text-secondary mb-3">
                        <i class="fa-solid fa-location-dot me-1 icono-dato"></i><?php echo htmlspecialchars($t['direccion_visita']); ?>
                    </p>

                    <div class="visita-aviso visita-aviso-confirmar mt-auto">
                        <i class="fa-solid fa-hourglass-half"></i>
                        <p class="small mb-0">El cliente tiene que aceptarte. Si te rechaza, el pedido vuelve a quedar disponible para otros.</p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="section-title mb-3">
    <span class="icon-badge"><i class="fa-solid fa-briefcase"></i></span>
    <h2 class="h5 fw-bold mb-0">
        En curso
        <?php if (!empty($trabajosEnCurso)): ?>
            <span class="badge text-bg-primary rounded-pill align-middle"><?php echo count($trabajosEnCurso); ?></span>
        <?php endif; ?>
    </h2>
</div>

<?php if (empty($trabajosEnCurso)): ?>
    <div class="empty-state text-center mb-5">
        <i class="fa-solid fa-briefcase empty-state-icon"></i>
        <p class="fw-semibold mb-1">No tenés trabajos en curso</p>
        <p class="text-secondary mb-3">Cuando un cliente te acepte, el trabajo aparece acá y desde acá vas informando cada etapa.</p>
        <a href="<?php echo BASE_URL; ?>/tecnico/home.php" class="btn btn-outline-primary">
            <i class="fa-solid fa-inbox me-1"></i> Ver pedidos disponibles
        </a>
    </div>
<?php else: ?>
    <div class="row g-4 mb-5">
        <?php foreach ($trabajosEnCurso as $t): ?>
            <?php
                $info   = infoEstadoPedido($t['estado']);
                $avance = avanceTecnico($t['estado']);
            ?>
            <div class="col-12 col-lg-6">
                <div class="info-card pedido-card pedido-card-<?php echo htmlspecialchars($t['estado']); ?> p-3 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <?php $cabeceraCliente($t); ?>
                        <span class="badge <?php echo $info['clase']; ?> flex-shrink-0">
                            <i class="fa-solid <?php echo $info['icono']; ?> me-1"></i><?php echo htmlspecialchars($info['badge']); ?>
                        </span>
                    </div>

                    <?php renderEtapas($t['estado'], $fechasEtapas[$t['id_pedido']] ?? []); ?>

                    <p class="fw-semibold mb-2"><?php echo htmlspecialchars($t['titulo']); ?></p>
                    <p class="mb-2"><span class="chip-esp"><i class="fa-solid fa-screwdriver-wrench"></i><?php echo htmlspecialchars($t['especialidad']); ?></span></p>
                    <p class="small mb-3"><?php echo nl2br(htmlspecialchars($t['problema'])); ?></p>

                    <p class="small text-secondary mb-1">
                        <i class="fa-regular fa-calendar me-1 icono-dato"></i>
                        Visita: <?php echo htmlspecialchars(fechaCorta($t['fecha_visita'])); ?>, <?php echo htmlspecialchars(substr($t['hora_visita'], 0, 5)); ?> hs
                    </p>
                    <p class="small text-secondary mb-3">
                        <i class="fa-solid fa-location-dot me-1 icono-dato"></i><?php echo htmlspecialchars($t['direccion_visita']); ?>
                    </p>

                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php if (!empty($t['telefono'])): ?>
                            <a href="tel:<?php echo htmlspecialchars($t['telefono']); ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                <i class="fa-solid fa-phone me-1"></i><?php echo htmlspecialchars($t['telefono']); ?>
                            </a>
                        <?php endif; ?>
                        <a href="mailto:<?php echo htmlspecialchars($t['correo']); ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                            <i class="fa-solid fa-envelope me-1"></i><?php echo htmlspecialchars($t['correo']); ?>
                        </a>
                    </div>

                    <?php if ($avance !== null): ?>
                        <form method="post" action="<?php echo BASE_URL; ?>/tecnico/pedido_actualizar.php" class="mt-auto">
                            <input type="hidden" name="id_pedido" value="<?php echo (int) $t['id_pedido']; ?>">
                            <input type="hidden" name="accion" value="avanzar">
                            <input type="hidden" name="desde" value="<?php echo htmlspecialchars($t['estado']); ?>">
                            <button type="submit" class="btn <?php echo $avance['clase']; ?> w-100 rounded-pill">
                                <i class="fa-solid <?php echo $avance['icono']; ?> me-1"></i><?php echo htmlspecialchars($avance['boton']); ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="section-title mb-3">
    <span class="icon-badge"><i class="fa-solid fa-box-archive"></i></span>
    <h2 class="h5 fw-bold mb-0">
        Finalizados
        <?php if (!empty($trabajosFinalizados)): ?>
            <span class="badge text-bg-secondary rounded-pill align-middle"><?php echo count($trabajosFinalizados); ?></span>
        <?php endif; ?>
    </h2>
</div>

<?php if (empty($trabajosFinalizados)): ?>
    <div class="empty-state empty-state-compact text-center">
        <i class="fa-regular fa-circle-check empty-state-icon"></i>
        <p class="text-secondary mb-0">Todavía no finalizaste ningún trabajo. Cuando lo hagas, vas a poder calificar al cliente desde acá.</p>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($trabajosFinalizados as $t): ?>
            <div class="col-12 col-lg-6">
                <div class="info-card pedido-card p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <?php $cabeceraCliente($t); ?>
                        <span class="badge text-bg-secondary flex-shrink-0"><i class="fa-solid fa-flag-checkered me-1"></i>Finalizado</span>
                    </div>

                    <p class="fw-semibold mb-2"><?php echo htmlspecialchars($t['titulo']); ?></p>
                    <p class="mb-3"><span class="chip-esp"><i class="fa-solid fa-screwdriver-wrench"></i><?php echo htmlspecialchars($t['especialidad']); ?></span></p>

                    <?php if ($t['mi_puntaje'] !== null): ?>
                        <div class="alert alert-light border mb-0">
                            <p class="mb-1 d-flex align-items-center flex-wrap gap-2">
                                <strong>Tu calificación:</strong>
                                <span class="estrellas estrellas-sm"><?php echo estrellasHtml((float) $t['mi_puntaje']); ?></span>
                                <span class="text-secondary small"><?php echo (int) $t['mi_puntaje']; ?>/10</span>
                            </p>
                            <?php if (!empty($t['mi_comentario'])): ?>
                                <p class="small mb-0 fst-italic">"<?php echo nl2br(htmlspecialchars($t['mi_comentario'])); ?>"</p>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <form method="post" action="<?php echo BASE_URL; ?>/tecnico/trabajos.php" class="border-top pt-3">
                            <input type="hidden" name="accion" value="calificar">
                            <input type="hidden" name="id_pedido" value="<?php echo (int) $t['id_pedido']; ?>">

                            <label class="form-label fw-semibold small mb-1">Calificá al cliente (1 a 10)</label>
                            <select name="puntaje" class="form-select form-select-sm mb-2" required>
                                <option value="">Puntaje</option>
                                <?php for ($n = 10; $n >= 1; $n--): ?>
                                    <option value="<?php echo $n; ?>"><?php echo $n; ?></option>
                                <?php endfor; ?>
                            </select>

                            <textarea name="comentario" class="form-control form-control-sm mb-2" rows="2" placeholder="Comentario (opcional)"></textarea>

                            <button type="submit" class="btn btn-primary w-100 rounded-pill"><i class="fa-solid fa-paper-plane me-1"></i>Enviar calificación</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
