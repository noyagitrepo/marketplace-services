// Actualización en vivo de las listas del técnico (misma idea que cliente/pedido.php).
// Cada 4 s (y apenas llega un aviso) pide el HTML nuevo y lo reemplaza solo si cambió.
// Lo que el técnico estaba escribiendo se conserva, los contadores de las pestañas se
// actualizan y los pedidos que acaban de llegar se resaltan un momento.
(function () {
    const cont = document.querySelector('[data-vivo-url]');
    if (!cont) { return; }
    const URL_FRAGMENTO = cont.dataset.vivoUrl;
    const VISTA = cont.dataset.vivoVista;           // 'disponibles' | 'trabajos'
    const OTRA = VISTA === 'disponibles' ? 'trabajos' : 'disponibles';

    // ---- Contadores (pestañas y título) y punto de novedades en la otra pestaña
    const cuentasPrevias = {};
    ['disponibles', 'trabajos'].forEach(function (k) {
        const el = document.querySelector('[data-cuenta="' + k + '"]');
        cuentasPrevias[k] = el ? parseInt(el.textContent, 10) || 0 : 0;
    });

    function aplicarCuentas(cuentas) {
        if (!cuentas) { return; }
        ['disponibles', 'trabajos'].forEach(function (k) {
            if (typeof cuentas[k] !== 'number') { return; }
            document.querySelectorAll('[data-cuenta="' + k + '"]').forEach(function (el) {
                el.textContent = cuentas[k];
                if (el.hasAttribute('data-ocultar-cero')) { el.hidden = cuentas[k] === 0; }
            });
        });
        // Si cambió la cantidad de la pestaña que no estás mirando, avisa con el puntito.
        if (cuentas[OTRA] !== undefined && cuentas[OTRA] !== cuentasPrevias[OTRA]) {
            const a = document.querySelector('[data-alerta="' + OTRA + '"]');
            if (a) { a.hidden = false; }
        }
        cuentasPrevias.disponibles = cuentas.disponibles;
        cuentasPrevias.trabajos = cuentas.trabajos;
    }

    // ---- Guardar y devolver lo que la persona estaba escribiendo dentro de la lista
    function clave(form) {
        return (form.querySelector('[name="id_pedido"]') || {}).value || '';
    }
    function guardarCampos() {
        const datos = [];
        cont.querySelectorAll('form').forEach(function (f) {
            const id = clave(f);
            f.querySelectorAll('select, textarea, input:not([type=hidden])').forEach(function (c) {
                datos.push({ id: id, name: c.name, value: c.value });
            });
        });
        const foco = document.activeElement && cont.contains(document.activeElement) ? document.activeElement : null;
        const focoInfo = foco && foco.form ? { id: clave(foco.form), name: foco.name } : null;
        return { datos: datos, foco: focoInfo };
    }
    function devolverCampos(guardado) {
        cont.querySelectorAll('form').forEach(function (f) {
            const id = clave(f);
            f.querySelectorAll('select, textarea, input:not([type=hidden])').forEach(function (c) {
                const g = guardado.datos.find(function (d) { return d.id === id && d.name === c.name; });
                if (g && g.value !== '') { c.value = g.value; }
            });
        });
        if (guardado.foco) {
            const f = Array.from(cont.querySelectorAll('form')).find(function (x) { return clave(x) === guardado.foco.id; });
            const c = f && f.querySelector('[name="' + guardado.foco.name + '"]');
            if (c) { c.focus(); }
        }
    }

    function idsPedidos() {
        return Array.from(cont.querySelectorAll('[data-pedido]')).map(function (e) { return e.dataset.pedido; });
    }

    function aplicar(d) {
        if (cont.dataset.hash === d.hash) { return; }
        const antes = idsPedidos();
        const guardado = guardarCampos();
        cont.innerHTML = d.html;
        cont.dataset.hash = d.hash;
        devolverCampos(guardado);
        // Resalta un momento los pedidos que no estaban.
        cont.querySelectorAll('[data-pedido]').forEach(function (e) {
            if (antes.indexOf(e.dataset.pedido) === -1) {
                e.classList.add('card-nueva');
                setTimeout(function () { e.classList.remove('card-nueva'); }, 3500);
            }
        });
    }

    let enCurso = false;
    async function refrescar() {
        if (enCurso) { return; }
        enCurso = true;
        try {
            const r = await fetch(URL_FRAGMENTO, { credentials: 'same-origin', cache: 'no-store' });
            const d = await r.json();
            if (d.logueado === false) { location.reload(); return; }
            if (d.html !== undefined) { aplicar(d); }
            aplicarCuentas(d.cuentas);
        } catch (e) { /* sin conexión: se reintenta */ }
        finally { enCurso = false; }
    }

    setInterval(function () { if (!document.hidden) { refrescar(); } }, 4000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { refrescar(); } });
    document.addEventListener('marketplace:aviso', function () { setTimeout(refrescar, 300); });
})();
