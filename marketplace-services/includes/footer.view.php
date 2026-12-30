</main>

<footer class="main-footer">
    <div class="container">
        <div class="row gy-4">
            <div class="col-6 col-md-4">
                <h3>Nosotros</h3>
                <ul>
                    <li><a href="#">Sobre nosotros</a></li>
                    <li><a href="#">Como entrar a la pagina</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-4">
                <h3>Soporte</h3>
                <ul>
                    <li><a href="#">Contacto</a></li>
                    <li><a href="#">Preguntas frecuentes</a></li>
                    <li><a href="#">Atención al cliente</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-4">
                <h3>Contactanos</h3>
                <div>
                    <a href="https://instagram.com" target="_blank" rel="noopener" class="icono-red instagram">
                        <i class="fa-brands fa-instagram"></i>
                    </a>
                    <a href="https://facebook.com" target="_blank" rel="noopener" class="icono-red facebook">
                        <i class="fa-brands fa-facebook"></i>
                    </a>
                    <a href="https://wa.me/tu-numero" target="_blank" rel="noopener" class="icono-red whatsapp">
                        <i class="fa-brands fa-whatsapp"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p class="mb-0">&copy; 2026 Marketplace. Todos los derechos reservados.</p>
        </div>
    </div>
</footer>

<script src="<?php echo BASE_URL; ?>/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($_SESSION['tipo'])): ?>
<style>
    #avisos-vivo { position: fixed; top: 76px; right: 16px; z-index: 2000; display: flex; flex-direction: column; gap: 10px; width: min(320px, calc(100vw - 32px)); }
    .aviso-vivo { background: #fff; border-radius: 14px; box-shadow: 0 8px 28px rgba(20,30,70,.25); border-left: 6px solid #0dcaf0; padding: 10px 12px; display: flex; gap: 10px; align-items: flex-start; animation: avisoEntra .35s ease-out; }
    .aviso-vivo.success { border-left-color: #198754; } .aviso-vivo.danger { border-left-color: #dc3545; }
    .aviso-vivo.warning { border-left-color: #ffc107; } .aviso-vivo.info { border-left-color: #0dcaf0; }
    .aviso-vivo h3 { font-size: .92rem; font-weight: 700; margin: 0 0 2px; }
    .aviso-vivo p { margin: 0; font-size: .82rem; color: #5b6472; }
    .aviso-vivo .aviso-acciones { margin-top: 8px; display: flex; gap: 6px; flex-wrap: wrap; }
    .aviso-vivo .aviso-cerrar { margin-left: auto; background: none; border: 0; font-size: 1.2rem; line-height: 1; color: #8a93a3; cursor: pointer; }
    @keyframes avisoEntra { from { transform: translateX(40px); opacity: 0; } to { transform: none; opacity: 1; } }
</style>
<div id="avisos-vivo" aria-live="polite"></div>
<script>
// Notificaciones en tiempo real: consulta al servidor cada pocos segundos.
(function () {
    const URL_POLL = '<?php echo BASE_URL; ?>/includes/avisos_poll.php';
    const caja = document.getElementById('avisos-vivo');
    let enCurso = false;

    window.mostrarAviso = mostrar;
    function mostrar(a) {
        const tipo = ['success', 'info', 'warning', 'danger'].includes(a.tipo) ? a.tipo : 'info';
        const iconos = { success: 'fa-circle-check', info: 'fa-bell', warning: 'fa-triangle-exclamation', danger: 'fa-circle-xmark' };
        const el = document.createElement('div');
        el.className = 'aviso-vivo ' + tipo;
        el.setAttribute('role', 'alert');

        const ic = document.createElement('i');
        ic.className = 'fa-solid ' + iconos[tipo];
        ic.style.fontSize = '1.2rem';
        el.appendChild(ic);

        const cuerpo = document.createElement('div');
        const h = document.createElement('h3'); h.textContent = a.titulo;
        const p = document.createElement('p'); p.textContent = a.mensaje;
        cuerpo.append(h, p);

        const acc = document.createElement('div');
        acc.className = 'aviso-acciones';
        if (a.url) {
            const destino = new URL(a.url, location.href);
            const mismaPagina = destino.pathname === location.pathname;
            const b = document.createElement('a');
            b.className = 'btn btn-sm btn-primary rounded-pill';
            b.href = a.url;
            b.textContent = a.boton || 'Ver';
            if (mismaPagina) {
                // Ya estás en esa página: cambia de pestaña (o recarga) sin perder lo que escribías.
                b.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (destino.hash) { location.hash = destino.hash; el.remove(); } else { location.reload(); }
                });
            }
            acc.appendChild(b);
        }
        cuerpo.appendChild(acc);
        el.appendChild(cuerpo);

        const x = document.createElement('button');
        x.className = 'aviso-cerrar'; x.type = 'button'; x.setAttribute('aria-label', 'Cerrar'); x.innerHTML = '&times;';
        x.addEventListener('click', function () { el.remove(); });
        el.appendChild(x);

        caja.appendChild(el);
        // Temporal: se va solo a los 6 segundos (se frena si apoyás el mouse encima).
        let reloj;
        const programar = function () { clearTimeout(reloj); reloj = setTimeout(function () { if (el.isConnected) { el.remove(); } }, 6000); };
        el.addEventListener('mouseenter', function () { clearTimeout(reloj); });
        el.addEventListener('mouseleave', programar);
        programar();
    }

    // Sonidos de los avisos (assets/sounds/): uno por tipo de aviso.
    const SONIDOS = {
        info:    new Audio('<?php echo BASE_URL; ?>/assets/sounds/notification.mp3'),
        success: new Audio('<?php echo BASE_URL; ?>/assets/sounds/success.mp3'),
        error:   new Audio('<?php echo BASE_URL; ?>/assets/sounds/error.mp3')
    };
    Object.keys(SONIDOS).forEach(function (k) { SONIDOS[k].preload = 'auto'; SONIDOS[k].volume = 0.6; });

    // Suena UNA sola vez por tanda de avisos: error > éxito > resto.
    window.sonarAvisos = sonido;
    function sonido(avisos) {
        const tipos = (avisos || []).map(function (a) { return a.tipo; });
        const clave = tipos.includes('danger') ? 'error' : (tipos.includes('success') ? 'success' : 'info');
        const audio = SONIDOS[clave];
        try {
            audio.currentTime = 0;
            const p = audio.play();
            // Si el navegador bloquea el audio (todavía no hubo ningún clic en la página), se ignora.
            if (p && p.catch) { p.catch(function () {}); }
        } catch (e) { /* sin sonido */ }
    }

    async function consultar() {
        if (enCurso) { return; }
        enCurso = true;
        try {
            const r = await fetch(URL_POLL, { credentials: 'same-origin', cache: 'no-store' });
            const d = await r.json();
            if (d.logueado === false) { return; }
            if (d.avisos && d.avisos.length) {
                d.avisos.forEach(mostrar); sonido(d.avisos);
                document.dispatchEvent(new CustomEvent('marketplace:aviso'));
            }
        } catch (e) { /* sin conexión: se reintenta */ }
        finally { enCurso = false; }
    }

    function ciclo() {
        consultar().finally(function () { setTimeout(ciclo, document.hidden ? 10000 : 3000); });
    }
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { consultar(); } });
    setTimeout(ciclo, 3000);
})();
</script>
<?php endif; ?>
<?php
if (function_exists('renderAvisos')) {
    renderAvisos(isset($conexion) ? $conexion : null);
}
?>
</body>
</html>
