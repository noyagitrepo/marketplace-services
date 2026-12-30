const container = document.getElementById('container');

function ajustarAlturaContainer() {
    if (window.matchMedia('(max-width: 900px)').matches) {
        container.style.height = '';
        return;
    }

    // Con overflow:visible, scrollHeight devuelve clientHeight (no el alto
    // real del contenido desbordado). Por eso medimos sacando temporalmente
    // el height:100%/position:absolute de cada panel.
    let maxAltura = 0;
    container.querySelectorAll('.form-container').forEach((panel) => {
        const prevPosition = panel.style.position;
        const prevHeight = panel.style.height;
        const prevVisibility = panel.style.visibility;

        panel.style.position = 'static';
        panel.style.height = 'auto';
        panel.style.visibility = 'hidden';

        const alturaReal = panel.scrollHeight;

        panel.style.position = prevPosition;
        panel.style.height = prevHeight;
        panel.style.visibility = prevVisibility;

        if (alturaReal > maxAltura) {
            maxAltura = alturaReal;
        }
    });

    if (maxAltura > 0) {
        container.style.height = maxAltura + 'px';
    }
}

document.querySelectorAll('.js-show-register, #register').forEach((btn) => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        container.classList.add('right-panel-active');
        ajustarAlturaContainer();
    });
});

document.querySelectorAll('.js-show-login, #login').forEach((btn) => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        container.classList.remove('right-panel-active');
        ajustarAlturaContainer();
    });
});

const tabButtons = document.querySelectorAll('.tab-btn');

tabButtons.forEach(button => {
    button.addEventListener('click', () => {
        const parentForm = button.closest('.form-container');

        const siblingButtons = parentForm.querySelectorAll('.tab-btn');
        const siblingContents = parentForm.querySelectorAll('.content-tab');

        siblingButtons.forEach(btn => btn.classList.remove('active'));
        siblingContents.forEach(content => content.classList.remove('active'));

        button.classList.add('active');
        if (container.classList.contains("right-panel-active")) {
            let acc = document.getElementById("btn");
            acc.innerHTML = "Ingresar como cliente";
        }

        const targetId = button.getAttribute('data-target');
        parentForm.querySelector(`#${targetId}`).classList.add('active');

        siblingContents.forEach(content => {
            const isActive = content.classList.contains('active');
            content.querySelectorAll('input, select, textarea').forEach(field => {
                field.disabled = !isActive;

                if (!isActive) {
                    if (field.type === 'checkbox' || field.type === 'radio') {
                        field.checked = false;
                    } else if (field.tagName === 'SELECT') {
                        field.selectedIndex = 0;
                    } else {
                        field.value = '';
                    }
                }
            });
        });

        const esTecnico = targetId.includes('tecnico');

        const accionInput = parentForm.querySelector('input[type="hidden"][id="accion_registro"]');
        if (accionInput) {
            accionInput.value = esTecnico ? 'registro_tecnico' : 'registro_cliente';
        }

        const forgotLink = parentForm.querySelector('input[type="hidden"][id="tipo_usuario"]')
            ? parentForm.querySelector('.forgot .login-link')
            : null;
        if (forgotLink) {
            forgotLink.href = esTecnico ? 'password_tec.php' : 'password_use.php';
        }

        ajustarAlturaContainer();
    });
});

document.querySelectorAll('.content-tab:not(.active) input, .content-tab:not(.active) select, .content-tab:not(.active) textarea')
    .forEach(field => field.disabled = true);

document.querySelectorAll('.zonas-dropdown').forEach((dropdown) => {
    const boton = dropdown.querySelector('.zonas-dropdown-btn');
    const resumen = dropdown.querySelector('.zonas-resumen');
    const checks = dropdown.querySelectorAll('.zona-checkbox');
    const textoVacio = dropdown.dataset.vacio || 'Seleccioná una o más zonas';
    const textoPlural = dropdown.dataset.plural || 'zonas seleccionadas';

    function actualizarResumen() {
        const elegidas = Array.from(checks).filter(c => c.checked).map(c => c.value);

        if (elegidas.length === 0) {
            resumen.textContent = textoVacio;
        } else if (elegidas.length <= 2) {
            resumen.textContent = elegidas.join(', ');
        } else {
            resumen.textContent = elegidas.length + ' ' + textoPlural;
        }

        boton.classList.toggle('is-invalid', false);
    }

    checks.forEach(c => c.addEventListener('change', actualizarResumen));
    actualizarResumen();

    const form = dropdown.closest('form');
    if (form) {
        form.addEventListener('submit', (e) => {
            if (checks[0] && checks[0].disabled) {
                return;
            }
            const algunaElegida = Array.from(checks).some(c => c.checked);
            if (!algunaElegida) {
                e.preventDefault();
                boton.classList.add('is-invalid');
                boton.click();
                boton.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    }
});

const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('registered') === '1') {
    container.classList.remove("right-panel-active");
    window.history.replaceState({}, document.title, window.location.pathname);
}

ajustarAlturaContainer();
window.addEventListener('resize', ajustarAlturaContainer);
window.addEventListener('load', ajustarAlturaContainer);

if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(ajustarAlturaContainer);
}