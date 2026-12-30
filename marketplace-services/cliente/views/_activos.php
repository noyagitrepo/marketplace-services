<?php
// Lista de pedidos activos. La usan la página (pedido.view.php) y el refresco en vivo (pedidos_fragmento.php).
require_once __DIR__ . '/../../includes/perfil.php';
if (!isset($fotoTecnico)) {
    $fotoTecnico = function (?string $fotoCarnet): string {
        return fotoPerfilUrl('tecnico', $fotoCarnet);
    };
}
?>
<?php if (empty($misPedidos)): ?>
    <p class="text-secondary">Todavía no tenés pedidos activos.</p>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($misPedidos as $p): ?>
            <?php
                $info         = infoEstadoPedido($p['estado']);
                $tieneTecnico = !empty($p['id_tecnico']);
                $nombreTec    = trim($p['nombre_tecnico'] . ' ' . $p['apellido_tecnico']);
                $porConfirmar = $p['estado'] === 'por_confirmar';
                $textosVisita = [
                    'aceptado'  => ['va a ir al lugar del servicio', 'Mirá su perfil antes de que llegue.'],
                    'en_camino' => ['está en camino', 'Salió hacia el lugar del servicio.'],
                    'en_curso'  => ['está trabajando en tu pedido', 'Te avisamos cuando lo finalice.'],
                ];
            ?>
            <div class="info-card pedido-card pedido-card-<?php echo htmlspecialchars($p['estado']); ?> p-3">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <p class="fw-semibold mb-1"><?php echo htmlspecialchars($p['titulo']); ?></p>
                    <span class="badge <?php echo $info['clase']; ?> flex-shrink-0">
                        <i class="fa-solid <?php echo $info['icono']; ?> me-1"></i><?php echo htmlspecialchars($info['badge']); ?>
                    </span>
                </div>

                <?php renderEtapas($p['estado'], $fechasEtapas[$p['id_pedido']] ?? []); ?>

                <p class="small text-secondary mb-1"><?php echo htmlspecialchars($p['especialidad']); ?></p>
                <?php if (!empty($p['fecha_visita'])): ?>
                    <p class="small text-secondary mb-1">
                        <i class="fa-solid fa-calendar-days"></i>
                        <?php echo htmlspecialchars(date('d/m/Y', strtotime($p['fecha_visita']))); ?>
                        a las <?php echo htmlspecialchars(substr($p['hora_visita'], 0, 5)); ?> hs
                        ·
                        <i class="fa-solid fa-location-dot"></i>
                        <?php echo htmlspecialchars($p['direccion_visita']); ?>
                    </p>
                <?php endif; ?>
                <p class="small mb-0"><?php echo nl2br(htmlspecialchars($p['problema'])); ?></p>

                <?php if (!$tieneTecnico): ?>
                    <p class="small text-secondary fst-italic mt-3 mb-0">
                        <i class="fa-solid fa-bolt"></i> Esperando al primer técnico de <?php echo htmlspecialchars($p['especialidad']); ?> que lo tome.
                    </p>

                <?php elseif ($porConfirmar): ?>
                    <div class="visita-aviso visita-aviso-confirmar mt-3 flex-wrap">
                        <img src="<?php echo htmlspecialchars($fotoTecnico($p['foto_carnet'])); ?>" alt="" class="avatar avatar-generico" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">
                        <div class="flex-grow-1">
                            <p class="fw-semibold small mb-0"><?php echo htmlspecialchars($nombreTec); ?> quiere tomar tu pedido</p>
                            <p class="small text-secondary mb-0">
                                <?php if ($p['rating_tecnico'] !== null): ?>
                                    <i class="fa-solid fa-star text-warning"></i> <?php echo htmlspecialchars($p['rating_tecnico']); ?>/10 (<?php echo (int) $p['cantidad_tecnico']; ?> opiniones) ·
                                <?php else: ?>
                                    Todavía sin calificaciones ·
                                <?php endif; ?>
                                <a href="<?php echo htmlspecialchars(urlPerfil('tecnico', (int) $p['id_tecnico'])); ?>" class="link-perfil">Ver perfil</a>
                            </p>
                        </div>
                        <div class="d-flex gap-2 w-100 mt-1">
                            <form method="post" action="<?php echo BASE_URL; ?>/cliente/pedido_responder.php" class="flex-fill">
                                <input type="hidden" name="id_pedido" value="<?php echo (int) $p['id_pedido']; ?>">
                                <input type="hidden" name="accion" value="aceptar">
                                <button type="submit" class="btn btn-sm btn-success w-100"><i class="fa-solid fa-check me-1"></i>Aceptar</button>
                            </form>
                            <form method="post" action="<?php echo BASE_URL; ?>/cliente/pedido_responder.php" class="flex-fill"
                                  onsubmit="return confirm('¿Rechazar a este técnico? Tu pedido va a quedar disponible para otros.');">
                                <input type="hidden" name="id_pedido" value="<?php echo (int) $p['id_pedido']; ?>">
                                <input type="hidden" name="accion" value="rechazar">
                                <button type="submit" class="btn btn-sm btn-outline-danger w-100"><i class="fa-solid fa-xmark me-1"></i>Rechazar</button>
                            </form>
                        </div>
                    </div>

                <?php elseif (isset($textosVisita[$p['estado']])): ?>
                    <div class="visita-aviso mt-3">
                        <img src="<?php echo htmlspecialchars($fotoTecnico($p['foto_carnet'])); ?>" alt="" class="avatar avatar-generico" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">
                        <div class="flex-grow-1">
                            <p class="fw-semibold small mb-0"><?php echo htmlspecialchars($nombreTec); ?> <?php echo $textosVisita[$p['estado']][0]; ?></p>
                            <p class="small text-secondary mb-0"><?php echo $textosVisita[$p['estado']][1]; ?></p>
                        </div>
                        <a href="<?php echo htmlspecialchars(urlPerfil('tecnico', (int) $p['id_tecnico'])); ?>" class="btn btn-sm btn-primary rounded-pill">Ver perfil</a>
                    </div>
                <?php endif; ?>

                <?php if (in_array($p['estado'], ['pendiente', 'por_confirmar', 'aceptado'], true)): ?>
                    <form method="post" action="<?php echo BASE_URL; ?>/cliente/pedido_cancelar.php" class="mt-3"
                          onsubmit="return confirm('¿Cancelar este pedido? Después vas a poder enviar otro.');">
                        <input type="hidden" name="id_pedido" value="<?php echo (int) $p['id_pedido']; ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-ban me-1"></i>Cancelar pedido</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="empty-state empty-state-compact text-center mt-3">
    <i class="fa-regular fa-clock empty-state-icon"></i>
    <p class="text-secondary mb-0">Acá van a aparecer tus otros pedidos a medida que los vayas enviando.</p>
</div>
