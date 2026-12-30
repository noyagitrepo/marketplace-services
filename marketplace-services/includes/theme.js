/**
 * Modo noche / modo día.
 *
 * Se carga en el <head> (antes de pintar la página) para aplicar el tema
 * guardado enseguida y evitar el parpadeo en blanco al cambiar de página.
 * El tema se recuerda en el navegador (localStorage) y se aplica con
 * <html data-theme="dark">; los colores viven en includes/dark.css.
 */
(function () {
    'use strict';

    var CLAVE = 'marketplace-theme';
    var raiz  = document.documentElement;

    function leer() {
        try { return localStorage.getItem(CLAVE) === 'dark' ? 'dark' : 'light'; }
        catch (e) { return 'light'; }
    }

    function guardar(tema) {
        try { localStorage.setItem(CLAVE, tema); } catch (e) { /* modo privado: solo vale para esta página */ }
    }

    function aplicar(tema) {
        raiz.setAttribute('data-theme', tema);
        var noche = tema === 'dark';
        var texto = noche ? 'Cambiar a modo día' : 'Cambiar a modo noche';
        document.querySelectorAll('.js-theme-toggle').forEach(function (b) {
            b.setAttribute('aria-label', texto);
            b.setAttribute('title', texto);
            b.setAttribute('aria-pressed', noche ? 'true' : 'false');
        });
    }

    // 1) Inmediato: todavía no existe el <body>, pero sí <html>.
    raiz.setAttribute('data-theme', leer());

    // 2) Cuando carga la página: textos del botón y clics.
    document.addEventListener('DOMContentLoaded', function () {
        aplicar(leer());
        document.addEventListener('click', function (e) {
            var boton = e.target.closest ? e.target.closest('.js-theme-toggle') : null;
            if (!boton) { return; }
            e.preventDefault();
            var nuevo = raiz.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            guardar(nuevo);
            aplicar(nuevo);
        });
    });

    // 3) Si se cambia en otra pestaña, esta se actualiza sola.
    window.addEventListener('storage', function (e) {
        if (e.key === CLAVE) { aplicar(leer()); }
    });
})();
