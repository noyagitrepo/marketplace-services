<?php
// Lista de pedidos disponibles. La usan la página (home.view.php) y el refresco en vivo (pedidos_fragmento.php).
require_once __DIR__ . '/../../includes/perfil.php';
?>
<?php if (empty($pedidosPendientes)): ?>
    <div class="empty-state text-center">
        <i class="fa-regular fa-clock empty-state-icon"></i>
        <p class="fw-semibold mb-1">Por ahora no hay pedidos para vos</p>
        <p class="text-secondary mb-3">Esta lista se actualiza sola: apenas un cliente envíe un pedido de tus especialidades, aparece acá.</p>
        <a href="<?php echo BASE_URL; ?>/tecnico/perfil.php" class="btn btn-outline-primary">
            <i class="fa-solid fa-sliders me-1"></i> Revisar mis especialidades
        </a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($pedidosPendientes as $p): ?>
            <?php $nombreCli = trim($p['nombre'] . ' ' . $p['apellido']); ?>
            <div class="col-12 col-lg-6" data-pedido="<?php echo (int) $p['id_pedido']; ?>">
                <div class="info-card pedido-card pedido-card-pendiente p-3 d-flex flex-column">

                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <a href="<?php echo htmlspecialchars(urlPerfil('cliente', (int) $p['id_cliente'])); ?>" title="Ver perfil">
                                <img src="<?php echo htmlspecialchars(fotoPerfilUrl('cliente', $p['foto_cliente'])); ?>" alt="" class="avatar avatar-generico" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">
                            </a>
                            <div>
                                <p class="fw-semibold mb-0"><a href="<?php echo htmlspecialchars(urlPerfil('cliente', (int) $p['id_cliente'])); ?>" class="link-perfil"><?php echo htmlspecialchars($nombreCli); ?></a></p>
                                <?php if ($p['rating_cliente'] !== null): ?>
                                    <div class="estrellas estrellas-sm" title="<?php echo htmlspecialchars($p['rating_cliente']); ?>/10">
                                        <?php echo estrellasHtml((float) $p['rating_cliente']); ?>
                                        <span class="text-secondary small ms-1">(<?php echo (int) $p['cantidad_cliente']; ?>)</span>
                                    </div>
                                <?php else: ?>
                                    <span class="text-secondary small fst-italic">Cliente sin calificaciones aún</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <span class="badge text-bg-warning flex-shrink-0"><i class="fa-solid fa-bolt me-1"></i>Disponible</span>
                    </div>

                    <hr class="my-3">

                    <p class="fw-semibold mb-2"><?php echo htmlspecialchars($p['titulo']); ?></p>
                    <p class="mb-2 d-flex flex-wrap gap-2">
                        <span class="chip-esp"><i class="fa-solid fa-screwdriver-wrench"></i><?php echo htmlspecialchars($p['especialidad']); ?></span>
                        <span class="badge text-bg-info align-self-center">Se lo queda el primero que lo tome</span>
                    </p>
                    <p class="small mb-3"><?php echo nl2br(htmlspecialchars($p['problema'])); ?></p>

                    <p class="small text-secondary mb-1">
                        <i class="fa-regular fa-calendar me-1 icono-dato"></i>
                        Visita: <?php echo htmlspecialchars(fechaCorta($p['fecha_visita'])); ?>, <?php echo htmlspecialchars(substr($p['hora_visita'], 0, 5)); ?> hs
                    </p>
                    <p class="small text-secondary mb-1">
                        <i class="fa-solid fa-location-dot me-1 icono-dato"></i><?php echo htmlspecialchars($p['direccion_visita']); ?>
                    </p>
                    <p class="small text-secondary mb-3">
                        <i class="fa-regular fa-clock me-1 icono-dato"></i>Publicado <?php echo htmlspecialchars(tiempoDesde((int) $p['segundos_desde'])); ?>
                    </p>

                    <?php if (!empty($imagenesPorPedido[$p['id_pedido']])): ?>
                        <div class="d-flex gap-2 flex-wrap mb-3">
                            <?php foreach ($imagenesPorPedido[$p['id_pedido']] as $img): ?>
                                <a href="<?php echo BASE_URL; ?>/uploads/pedidos/<?php echo htmlspecialchars($img); ?>" target="_blank">
                                    <img src="<?php echo BASE_URL; ?>/uploads/pedidos/<?php echo htmlspecialchars($img); ?>"
                                         class="foto-pedido" alt="Foto del problema">
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="mt-auto">
                        <p class="aviso-contacto mb-3">
                            <i class="fa-solid fa-lock"></i> Los datos de contacto del cliente se habilitan cuando te acepte.
                        </p>

                        <div class="d-flex gap-2">
                            <form method="post" action="<?php echo BASE_URL; ?>/tecnico/pedido_actualizar.php" class="flex-fill">
                                <input type="hidden" name="id_pedido" value="<?php echo (int) $p['id_pedido']; ?>">
                                <input type="hidden" name="accion" value="tomar">
                                <button type="submit" class="btn btn-success w-100 rounded-pill"><i class="fa-solid fa-hand me-1"></i>Tomar pedido</button>
                            </form>
                            <form method="post" action="<?php echo BASE_URL; ?>/tecnico/pedido_actualizar.php">
                                <input type="hidden" name="id_pedido" value="<?php echo (int) $p['id_pedido']; ?>">
                                <input type="hidden" name="accion" value="ocultar">
                                <button type="submit" class="btn btn-outline-secondary rounded-pill" title="No me interesa, ocultar este pedido">
                                    <i class="fa-solid fa-eye-slash"></i><span class="d-none d-sm-inline ms-1">No me interesa</span>
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
