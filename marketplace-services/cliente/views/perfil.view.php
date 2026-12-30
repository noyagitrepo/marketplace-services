<?php
$pageTitle = 'Marketplace | Mi perfil';
$showHero  = false; // el perfil funciona como una red social: sin banner de bienvenida
include __DIR__ . '/../../includes/header.view.php';
?>

<?php
renderPerfil($perfil, [
    'propio'      => true,
    'completitud' => $completitud,
]);
?>

<div class="modal fade" id="modalPerfil" tabindex="-1" aria-labelledby="modalPerfilLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="<?php echo BASE_URL; ?>/cliente/perfil.php" enctype="multipart/form-data" class="modal-content">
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
                        <?php if (!empty($cliente['foto'])): ?>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="quitar_foto" value="1" id="quitar_foto">
                                <label class="form-check-label small" for="quitar_foto">Quitar foto actual</label>
                            </div>
                        <?php else: ?>
                            <div class="form-text">JPG, PNG o WEBP, hasta 5MB.</div>
                        <?php endif; ?>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Banner</label>
                        <input type="file" name="banner" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                        <?php if (!empty($cliente['banner'])): ?>
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" name="quitar_banner" value="1" id="quitar_banner">
                                <label class="form-check-label small" for="quitar_banner">Quitar banner actual</label>
                            </div>
                        <?php else: ?>
                            <div class="form-text">Recomendado: imagen horizontal, por ejemplo 1200×300.</div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Teléfono</label>
                        <input type="text" name="telefono" class="form-control" maxlength="20" pattern="[0-9 +()\-]{6,20}" title="Solo números, espacios, + ( ) y guiones (entre 6 y 20 caracteres)"
                               placeholder="Ej: 11 6877 0912"
                               value="<?php echo htmlspecialchars($form['telefono']); ?>">
                        <div class="form-text">Lo ven los técnicos a los que les mandás un pedido.</div>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label fw-semibold">Dirección de mi hogar *</label>
                        <input type="text" name="direccion" class="form-control" maxlength="255" required
                               value="<?php echo htmlspecialchars($form['direccion']); ?>">
                        <div class="form-text">Es la que se usa cuando elegís "mi hogar" en un pedido. No se muestra en tu perfil público.</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">Sobre mí</label>
                        <textarea name="sobre_mi" class="form-control" rows="4" maxlength="1000"
                                  placeholder="Contale a los técnicos algo útil: si hay mascotas, cómo llegar, horarios en los que estás en casa..."><?php echo htmlspecialchars($form['sobre_mi']); ?></textarea>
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
