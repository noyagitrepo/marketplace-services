<?php
$pageTitle    = 'Marketplace | Pedidos realizados';
$heroTitle    = 'Tus pedidos realizados';
$heroSubtitle = 'Calificá a los técnicos que ya te ayudaron';
$backUrl      = BASE_URL . '/cliente/home.php';
$backLabel    = 'Volver al inicio';
include __DIR__ . '/../../includes/header.view.php';
?>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/cliente/style.css?v=<?php echo @filemtime(__DIR__ . '/../style.css'); ?>">

<div class="container py-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="btn-group tab-pills" role="group">
            <a href="<?php echo BASE_URL; ?>/cliente/pedido.php"
               class="btn <?php echo $activo === 'pedir' ? 'active' : ''; ?>">
                <i class="fa-solid fa-paper-plane me-2"></i>Pedir técnico
            </a>
            <a href="<?php echo BASE_URL; ?>/cliente/pedidos_realizados.php"
               class="btn <?php echo $activo === 'realizados' ? 'active' : ''; ?>">
                <i class="fa-solid fa-list-check me-2"></i>Pedidos realizados
            </a>
        </div>

        <div class="rating-banner">
            <span class="rating-icon"><i class="fa-solid fa-star"></i></span>
            <div>
                <p class="text-secondary small mb-0">Tu calificación como cliente</p>
                <?php if ($miRating['rating_promedio'] !== null): ?>
                    <span class="rating-valor"><?php echo htmlspecialchars($miRating['rating_promedio']); ?>/10</span>
                    <span class="text-secondary small">(<?php echo (int) $miRating['rating_cantidad']; ?> opiniones)</span>
                <?php else: ?>
                    <span class="fst-italic text-secondary">todavía sin calificaciones</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($errores)): ?>
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3"><?php echo $errores; ?></ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($exito)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($exito); ?></div>
    <?php endif; ?>

    <?php if (empty($pedidosFinalizados)): ?>
        <p class="text-secondary">Todavía no tenés pedidos finalizados.</p>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($pedidosFinalizados as $p): ?>
                <div class="col-12 col-lg-6">
                    <div class="info-card pedido-card p-3">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <p class="fw-semibold mb-0"><?php echo htmlspecialchars($p['titulo']); ?></p>
                            <span class="badge text-bg-secondary">Finalizado</span>
                        </div>
                        <p class="small text-secondary mb-2">
                            <?php echo htmlspecialchars($p['especialidad']); ?> ·
                            Técnico: <a href="<?php echo htmlspecialchars(urlPerfil('tecnico', (int) $p['id_tecnico'])); ?>" class="link-perfil"><?php echo htmlspecialchars($p['nombre_tecnico'] . ' ' . $p['apellido_tecnico']); ?></a>
                        </p>
                        <p class="small mb-3"><?php echo nl2br(htmlspecialchars($p['problema'])); ?></p>

                        <?php if ($p['mi_puntaje'] !== null): ?>
                            <div class="alert alert-light border mb-0">
                                <p class="mb-1"><strong>Tu calificación:</strong> <?php echo (int) $p['mi_puntaje']; ?>/10</p>
                                <?php if (!empty($p['mi_comentario'])): ?>
                                    <p class="small mb-0"><?php echo nl2br(htmlspecialchars($p['mi_comentario'])); ?></p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <form method="post" action="<?php echo BASE_URL; ?>/cliente/pedidos_realizados.php" class="border-top pt-3">
                                <input type="hidden" name="accion" value="calificar">
                                <input type="hidden" name="id_pedido" value="<?php echo (int) $p['id_pedido']; ?>">

                                <label class="form-label fw-semibold small mb-1">Calificá al técnico (1 a 10)</label>
                                <select name="puntaje" class="form-select form-select-sm mb-2" required>
                                    <option value="">Puntaje</option>
                                    <?php for ($n = 10; $n >= 1; $n--): ?>
                                        <option value="<?php echo $n; ?>"><?php echo $n; ?></option>
                                    <?php endfor; ?>
                                </select>

                                <textarea name="comentario" class="form-control form-control-sm mb-2" rows="2" placeholder="Comentario (opcional)"></textarea>

                                <button type="submit" class="btn btn-sm btn-primary w-100">Enviar calificación</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

<?php include __DIR__ . '/../../includes/footer.view.php'; ?>
