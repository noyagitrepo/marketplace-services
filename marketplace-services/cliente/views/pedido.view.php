<?php
$pageTitle    = 'Marketplace | Nuevo pedido';
$heroTitle    = 'Contanos qué necesitás resolver';
$heroSubtitle = 'Contanos el problema y el primer técnico disponible lo toma. Vos decidís si lo aceptás';
$backUrl      = BASE_URL . '/cliente/home.php';
$backLabel    = 'Volver al inicio';
include __DIR__ . '/../../includes/header.view.php';

// Helper local: URL de la foto carnet del técnico, o el avatar genérico si no cargó una.
require_once __DIR__ . '/../../includes/perfil.php';
$fotoTecnico = function (?string $fotoCarnet): string {
    return fotoPerfilUrl('tecnico', $fotoCarnet);
};
?>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/cliente/style.css?v=<?php echo @filemtime(__DIR__ . '/../style.css'); ?>">

<div class="container py-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="tabs-pedidos" role="tablist" aria-label="Secciones de pedidos">
            <button type="button" class="tab-pedido" role="tab" data-tab="pedir" aria-controls="panel-pedir">
                <i class="fa-solid fa-paper-plane"></i><span>Pedir técnico</span>
            </button>
            <button type="button" class="tab-pedido" role="tab" data-tab="activos" aria-controls="panel-activos">
                <i class="fa-solid fa-list-check"></i><span>Pedidos activos</span>
                <span class="tab-cuenta" id="cuenta-activos"><?php echo count($misPedidos); ?></span>
                <span class="tab-alerta" id="alerta-activos" hidden title="Hay novedades">!</span>
            </button>
            <button type="button" class="tab-pedido" role="tab" data-tab="realizados" aria-controls="panel-realizados">
                <i class="fa-solid fa-circle-check"></i><span>Realizados</span>
                <span class="tab-cuenta" id="cuenta-realizados"><?php echo count($pedidosFinalizados); ?></span>
                <span class="tab-alerta" id="alerta-realizados" hidden title="Hay novedades">!</span>
            </button>
        </div>

        <div class="rating-banner">
            <span class="rating-icon"><i class="fa-solid fa-star"></i></span>
            <div>
                <p class="text-secondary small mb-0">Tu calificación como cliente</p>
                <?php if (!empty($miRating) && $miRating['rating_promedio'] !== null): ?>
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

    <!-- Pestaña 1: pedir técnico -->
    <section id="panel-pedir" class="panel-pedido" role="tabpanel" hidden>
        <div class="row g-4">
        <div class="col-12 col-lg-8 mx-auto">
            <div class="info-card p-4">
                <div class="section-title mb-4">
                    <span class="icon-badge"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                    <h1 class="h4 fw-bold mb-0">Pedir un técnico</h1>
                </div>

                <p class="small text-secondary mb-4">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    Enviás el pedido, <strong>el primer técnico disponible lo toma</strong> y vos lo aceptás o lo rechazás.
                    Después seguís cada etapa hasta que quede finalizado.
                </p>

                <form method="post" action="<?php echo BASE_URL; ?>/cliente/pedido.php" enctype="multipart/form-data">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Especialidad del problema *</label>
                        <select name="especialidad" id="sel_especialidad" class="form-select" required>
                            <option value="">Seleccioná una especialidad</option>
                            <?php foreach ($especialidades as $esp): ?>
                                <option value="<?php echo htmlspecialchars($esp); ?>" <?php echo $esp === $preEspecialidad ? 'selected' : ''; ?>><?php echo htmlspecialchars($esp); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="alert alert-info small d-none" id="hint_envio" role="status"></div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Título *</label>
                        <input type="text" name="titulo" class="form-control" placeholder="Ej: Pérdida de agua en la cocina" maxlength="150" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Contanos el problema *</label>
                        <textarea name="problema" class="form-control" rows="5" placeholder="Describí qué pasa, desde cuándo, y cualquier detalle que le sirva al técnico" required></textarea>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Día *</label>
                            <input type="date" name="fecha_visita" class="form-control" min="<?php echo date('Y-m-d'); ?>" max="<?php echo date('Y-m-d', strtotime('+1 year')); ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Hora *</label>
                            <select name="hora_visita" class="form-select" required>
                                <option value="">Seleccioná un horario</option>
                                <?php foreach ($horasDisponibles as $h): ?>
                                    <option value="<?php echo $h; ?>"><?php echo $h; ?> hs</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold d-block">Dirección del servicio *</label>

                        <label class="option-card mb-2" for="dir_hogar">
                            <input class="form-check-input mt-1" type="radio" name="tipo_direccion" id="dir_hogar" value="hogar" checked
                                   onclick="document.getElementById('otra_direccion_wrap').classList.add('d-none'); document.getElementById('direccion_otra').required = false;">
                            <span>
                                <span class="d-block fw-semibold"><i class="fa-solid fa-house me-1 icono-dato"></i> Mi hogar</span>
                                <?php if (!empty($direccionCliente)): ?>
                                    <span class="d-block text-secondary small"><?php echo htmlspecialchars($direccionCliente); ?></span>
                                <?php endif; ?>
                            </span>
                        </label>

                        <label class="option-card mb-2" for="dir_otra">
                            <input class="form-check-input mt-1" type="radio" name="tipo_direccion" id="dir_otra" value="otra"
                                   onclick="document.getElementById('otra_direccion_wrap').classList.remove('d-none'); document.getElementById('direccion_otra').required = true;">
                            <span>
                                <span class="d-block fw-semibold"><i class="fa-solid fa-location-dot me-1 icono-dato"></i> Otra dirección</span>
                                <span class="d-block text-secondary small">Cargá una dirección distinta para esta visita</span>
                            </span>
                        </label>

                        <div id="otra_direccion_wrap" class="d-none mt-2">
                            <input type="text" id="direccion_otra" name="direccion_otra" class="form-control" placeholder="Calle, número, localidad">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Imágenes <span class="text-secondary fw-normal">(opcional)</span></label>
                        <input type="file" name="imagenes[]" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple>
                        <div class="form-text"><i class="fa-solid fa-circle-info me-1"></i>Podés subir varias fotos del problema. JPG, PNG o WEBP, hasta 5MB cada una.</div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="fa-solid fa-paper-plane me-2"></i>Enviar pedido
                    </button>
                </form>
            </div>
        </div>
        </div>
    </section>

    <!-- Pestaña 2: pedidos activos (se actualiza sola) -->
    <section id="panel-activos" class="panel-pedido" role="tabpanel" hidden>
        <div class="section-title mb-3">
            <span class="icon-badge"><i class="fa-solid fa-list-check"></i></span>
            <h2 class="h5 fw-bold mb-0">Tus pedidos activos</h2>
        </div>
        <div id="contenido-activos" data-hash="<?php echo md5($htmlActivos); ?>"><?php echo $htmlActivos; ?></div>
    </section>

    <!-- Pestaña 3: pedidos realizados (se actualiza sola) -->
    <section id="panel-realizados" class="panel-pedido" role="tabpanel" hidden>
        <div class="section-title mb-3">
            <span class="icon-badge"><i class="fa-solid fa-circle-check"></i></span>
            <h2 class="h5 fw-bold mb-0">Pedidos realizados</h2>
        </div>
        <div id="contenido-realizados" data-hash="<?php echo md5($htmlRealizados); ?>"><?php echo $htmlRealizados; ?></div>
    </section>

</div>

<script>
// Avisa a cuántos técnicos les va a llegar el pedido según la especialidad.
// Un técnico sin especialidades cargadas (cuentas anteriores) cuenta para todas;
// "Otro" le llega a todos. Misma regla que el servidor.
(function () {
    const tecnicos = <?php
        echo json_encode(array_map(function ($t) {
            return array_values(array_filter(array_map('trim', explode(',', (string) $t['especialidades']))));
        }, $tecnicos), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    ?>;

    const selEsp = document.getElementById('sel_especialidad');
    const hint   = document.getElementById('hint_envio');

    function actualizar() {
        const esp = selEsp.value;
        if (!esp) {
            hint.classList.add('d-none');
            return;
        }
        const n = tecnicos.filter(lista => esp === 'Otro' || lista.length === 0 || lista.includes(esp)).length;
        hint.classList.remove('d-none', 'alert-info', 'alert-warning');
        if (n === 0) {
            hint.classList.add('alert-warning');
            hint.textContent = 'Por ahora no hay técnicos disponibles para esta especialidad.';
        } else {
            hint.classList.add('alert-info');
            hint.textContent = 'Tu pedido les va a llegar a ' + n + (n === 1 ? ' técnico' : ' técnicos') + ' de ' + esp + '. El primero que lo tome espera tu confirmación.';
        }
    }

    selEsp.addEventListener('change', actualizar);
    actualizar();
})();
</script>

<script>
// Pestañas + actualización en vivo de "Pedidos activos" y "Realizados".
// Se actualiza solo el contenido de esas listas: el formulario de pedido y lo que estés escribiendo no se pierde.
(function () {
    const TABS = ['pedir', 'activos', 'realizados'];
    const URL_FRAGMENTO = '<?php echo BASE_URL; ?>/cliente/pedidos_fragmento.php';
    let actual = null;

    function elegir(tab, guardarHash) {
        if (!TABS.includes(tab)) { tab = '<?php echo $tabInicial; ?>'; }
        actual = tab;
        TABS.forEach(function (t) {
            const panel = document.getElementById('panel-' + t);
            const boton = document.querySelector('.tab-pedido[data-tab="' + t + '"]');
            panel.hidden = t !== tab;
            boton.classList.toggle('activa', t === tab);
            boton.setAttribute('aria-selected', t === tab ? 'true' : 'false');
        });
        quitarAlerta(tab);
        if (guardarHash && location.hash !== '#' + tab) { history.replaceState(null, '', '#' + tab); }
    }

    function ponerAlerta(tab) {
        const a = document.getElementById('alerta-' + tab);
        if (a && actual !== tab) { a.hidden = false; }
    }
    function quitarAlerta(tab) {
        const a = document.getElementById('alerta-' + tab);
        if (a) { a.hidden = true; }
    }

    document.querySelectorAll('.tab-pedido').forEach(function (b) {
        b.addEventListener('click', function () { elegir(b.dataset.tab, true); });
    });
    window.addEventListener('hashchange', function () { elegir(location.hash.slice(1), false); });

    // ---- Guardar y devolver lo que la persona estaba escribiendo dentro de una lista
    function guardarCampos(cont) {
        const datos = [];
        cont.querySelectorAll('form').forEach(function (f) {
            const id = (f.querySelector('[name="id_pedido"]') || {}).value || '';
            f.querySelectorAll('select, textarea, input:not([type=hidden])').forEach(function (c) {
                datos.push({ id: id, name: c.name, value: c.value });
            });
        });
        const foco = document.activeElement && cont.contains(document.activeElement) ? document.activeElement : null;
        let focoInfo = null;
        if (foco && foco.form) {
            focoInfo = { id: (foco.form.querySelector('[name="id_pedido"]') || {}).value || '', name: foco.name };
        }
        return { datos: datos, foco: focoInfo };
    }
    function devolverCampos(cont, guardado) {
        cont.querySelectorAll('form').forEach(function (f) {
            const id = (f.querySelector('[name="id_pedido"]') || {}).value || '';
            f.querySelectorAll('select, textarea, input:not([type=hidden])').forEach(function (c) {
                const g = guardado.datos.find(function (d) { return d.id === id && d.name === c.name; });
                if (g && g.value !== '') { c.value = g.value; }
            });
        });
        if (guardado.foco) {
            const f = Array.from(cont.querySelectorAll('form')).find(function (x) {
                return ((x.querySelector('[name="id_pedido"]') || {}).value || '') === guardado.foco.id;
            });
            const c = f && f.querySelector('[name="' + guardado.foco.name + '"]');
            if (c) { c.focus(); }
        }
    }

    function aplicar(tab, datos) {
        const cont = document.getElementById('contenido-' + tab);
        const cuenta = document.getElementById('cuenta-' + tab);
        if (cuenta) { cuenta.textContent = datos.count; }
        if (cont.dataset.hash === datos.hash) { return; }
        const guardado = guardarCampos(cont);
        cont.innerHTML = datos.html;
        cont.dataset.hash = datos.hash;
        devolverCampos(cont, guardado);
        ponerAlerta(tab);
    }

    let enCurso = false;
    async function refrescar() {
        if (enCurso) { return; }
        enCurso = true;
        try {
            const r = await fetch(URL_FRAGMENTO, { credentials: 'same-origin', cache: 'no-store' });
            const d = await r.json();
            if (d.activos) { aplicar('activos', d.activos); }
            if (d.realizados) { aplicar('realizados', d.realizados); }
        } catch (e) { /* sin conexión: se reintenta */ }
        finally { enCurso = false; }
    }

    // Se refresca cada 4 segundos y también apenas llega una notificación.
    setInterval(function () { if (!document.hidden) { refrescar(); } }, 4000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { refrescar(); } });
    document.addEventListener('marketplace:aviso', function () { setTimeout(refrescar, 300); });

    elegir(location.hash.slice(1), false);
})();
</script>

<?php include __DIR__ . '/../../includes/footer.view.php'; ?>
