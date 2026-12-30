<?php
$pageTitle = 'Marketplace | Mi perfil';
$showHero  = false; // el perfil funciona como una red social: sin banner de bienvenida
include __DIR__ . '/../../includes/header.view.php';
?>

<?php if (!empty($exito)): ?>
<div class="container pt-4">
    <?php if (!empty($exito)): ?>
        <div class="alert alert-success mb-0"><?php echo htmlspecialchars($exito); ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php
renderPerfil($perfil, [
    'propio'      => true,
    'completitud' => $completitud,
]);
?>

<div class="modal fade" id="modalPerfil" tabindex="-1" aria-labelledby="modalPerfilLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="<?php echo BASE_URL; ?>/tecnico/perfil.php" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 fw-bold" id="modalPerfilLabel">Editar perfil</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <?php if (!empty($errores)): ?>
                    <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php echo $errores; ?></ul></div>
                <?php endif; ?>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Foto de perfil</label>
                        <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text">JPG, PNG o WEBP, hasta 5MB. Si no subís nada, queda la actual.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Banner</label>
                        <input type="file" name="banner" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <?php if (!empty($tecnico['banner'])): ?>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="quitar_banner" value="1" id="quitar_banner">
                                <label class="form-check-label small" for="quitar_banner">Quitar banner actual</label>
                            </div>
                        <?php else: ?>
                            <div class="form-text">Recomendado: imagen horizontal, por ejemplo 1200×300.</div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Fecha de nacimiento</label>
                        <input type="date" name="fecha_nacimiento" class="form-control"
                               value="<?php echo htmlspecialchars($form['fecha_nacimiento']); ?>"
                               min="<?php echo date('Y-m-d', strtotime('-100 years')); ?>"
                               max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                        <div class="form-text">En tu perfil se muestra solo la edad.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Educación</label>
                        <input type="text" name="educacion" class="form-control" maxlength="255"
                               placeholder="Ej: Técnico electricista, EEST N°1"
                               value="<?php echo htmlspecialchars($form['educacion']); ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Sobre mí</label>
                        <textarea name="sobre_mi" class="form-control" rows="4" maxlength="1000"
                                  placeholder="Contá tu experiencia y cómo trabajás"><?php echo htmlspecialchars($form['sobre_mi']); ?></textarea>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Especialidades *</label>
                        <?php foreach ($especialidadesPermitidas as $esp): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="especialidades[]" value="<?php echo htmlspecialchars($esp); ?>"
                                       id="p_esp_<?php echo htmlspecialchars($esp); ?>" <?php echo in_array($esp, $form['especialidades'], true) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="p_esp_<?php echo htmlspecialchars($esp); ?>"><?php echo htmlspecialchars($esp); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Zonas de trabajo *</label>
                        <?php foreach ($zonasPermitidas as $z): ?>
                            <?php $zid = 'p_zona_' . preg_replace('/[^a-z0-9]+/i', '', $z); ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="zonas[]" value="<?php echo htmlspecialchars($z); ?>"
                                       id="<?php echo $zid; ?>" <?php echo in_array($z, $form['zonas'], true) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="<?php echo $zid; ?>"><?php echo htmlspecialchars($z); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-2"></i>Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.view.php'; ?>

<?php if ($abrirModal): ?>
<script>
    // Si hubo errores al guardar, reabrimos el formulario con lo que se había escrito.
    new bootstrap.Modal(document.getElementById('modalPerfil')).show();
</script>
<?php endif; ?>
