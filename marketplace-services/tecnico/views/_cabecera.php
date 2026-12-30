<?php
// Pestañas (con contadores en vivo) + calificación propia. La usan home.view.php y trabajos.view.php.
// Necesita: $activo ('pendientes' | 'trabajos'), $miRating y $cuentas (['disponibles' => n, 'trabajos' => n]).
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="tabs-pedidos" role="navigation" aria-label="Secciones del técnico">
        <a href="<?php echo BASE_URL; ?>/tecnico/home.php" class="tab-pedido <?php echo $activo === 'pendientes' ? 'activa' : ''; ?>"
           <?php echo $activo === 'pendientes' ? 'aria-current="page"' : ''; ?>>
            <i class="fa-solid fa-inbox"></i><span>Pedidos disponibles</span>
            <span class="tab-cuenta" data-cuenta="disponibles"><?php echo (int) $cuentas['disponibles']; ?></span>
            <span class="tab-alerta" data-alerta="disponibles" hidden title="Hay novedades">!</span>
        </a>
        <a href="<?php echo BASE_URL; ?>/tecnico/trabajos.php" class="tab-pedido <?php echo $activo === 'trabajos' ? 'activa' : ''; ?>"
           <?php echo $activo === 'trabajos' ? 'aria-current="page"' : ''; ?>>
            <i class="fa-solid fa-briefcase"></i><span>Mis trabajos</span>
            <span class="tab-cuenta" data-cuenta="trabajos"><?php echo (int) $cuentas['trabajos']; ?></span>
            <span class="tab-alerta" data-alerta="trabajos" hidden title="Hay novedades">!</span>
        </a>
    </div>

    <div class="rating-banner">
        <span class="rating-icon"><i class="fa-solid fa-star"></i></span>
        <div>
            <p class="text-secondary small mb-0">Tu calificación como técnico</p>
            <?php if ($miRating['rating_promedio'] !== null): ?>
                <span class="rating-valor"><?php echo htmlspecialchars($miRating['rating_promedio']); ?>/10</span>
                <span class="text-secondary small">(<?php echo (int) $miRating['rating_cantidad']; ?> opiniones)</span>
            <?php else: ?>
                <span class="fst-italic text-secondary">todavía sin calificaciones</span>
            <?php endif; ?>
        </div>
    </div>
</div>
