<?php
// Lista de pedidos realizados (finalizados) con su calificación.
require_once __DIR__ . '/../../includes/perfil.php';
?>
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
                        <form method="post" action="<?php echo BASE_URL; ?>/cliente/pedido.php" class="border-top pt-3">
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

