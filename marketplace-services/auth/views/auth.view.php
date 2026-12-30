<?php
// Zonas de trabajo disponibles (Zona Sur GBA). Se define acá también
// por si esta vista se incluye desde login.php, donde no se arma la lista.
$zonasSur = $zonasSur ?? [
    'Avellaneda', 'Lanús', 'Lomas de Zamora', 'Quilmes',
    'Almirante Brown', 'Berazategui', 'Florencio Varela',
    'Esteban Echeverría', 'Ezeiza', 'San Vicente', 'Presidente Perón',
];
$pageTitle = 'Marketplace | Ingresar / Registrarse';
$heroTitle = 'Bienvenido a Marketplace';
$heroSubtitle = 'Conectamos clientes con técnicos matriculados de confianza';
include __DIR__ . '/../../includes/header.view.php';
?>
<?php
    // Cache-busting: el navegador (sobre todo en celulares) suele guardar
    // este CSS en caché. Si no le cambiamos la URL cuando editamos el
    // archivo, el usuario puede seguir viendo la versión vieja aunque el
    // archivo en el servidor ya esté actualizado.
    $authCssPath    = __DIR__ . '/../style.css';
    $authCssVersion = is_file($authCssPath) ? filemtime($authCssPath) : time();
?>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/auth/style.css?v=<?php echo $authCssVersion; ?>">

<div class="container">
<?php if (!empty($errores)): ?>
    <div class="alert alert-danger mx-auto" style="max-width:500px;">
        <ul class="mb-0 ps-3">
            <?php echo $errores; ?>
        </ul>
    </div>
<?php endif; ?>

<div id="container">

    <div class="form-container register-container">
        <form method="post" action="<?php echo BASE_URL; ?>/auth/register.php" enctype="multipart/form-data">
            <input type="hidden" name="accion" id="accion_registro" value="registro_cliente">
            <div class="socials-wrapper">
                <header>
                    <h2>Registrarse</h2>
                </header>
            </div>
            <div class="tabs-usuarios">
                <button type="button" class="tab-btn active" data-target="reg-cliente" onclick="document.getElementById('accion_registro').value='registro_cliente';">
                    <i class="fa-solid fa-user me-1"></i> Cliente
                </button>
                <button type="button" class="tab-btn" data-target="reg-tecnico" onclick="document.getElementById('accion_registro').value='registro_tecnico';">
                    <i class="fa-solid fa-screwdriver-wrench me-1"></i> Técnico
                </button>
            </div>
            <div id="reg-cliente" class="content-tab active">
                <div class="button-input-group">
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="nombre_cliente" class="form-control" placeholder="Nombre" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="apellido_cliente" class="form-control" placeholder="Apellido" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                        <input type="email" name="email_cliente" class="form-control" placeholder="Email" autocomplete="off" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password_cliente" class="form-control" placeholder="Contraseña" autocomplete="new-password" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password2_cliente" class="form-control" placeholder="Repetir contraseña" autocomplete="new-password" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-id-card"></i></span>
                        <input type="text" name="dni_cliente" class="form-control" placeholder="DNI" inputmode="numeric" pattern="[0-9]{1,8}" maxlength="8" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-location-dot"></i></span>
                        <input type="text" name="direccion_cliente" class="form-control" placeholder="Dirección" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
                        <input type="tel" name="telefono_cliente" class="form-control" placeholder="Teléfono (opcional). Ej: 11 6877 0912" maxlength="20" pattern="[0-9 +()\-]{6,20}" title="Ingresá un teléfono válido: solo números, espacios, + ( ) y guiones (entre 6 y 20 caracteres). Ej: 11 6877 0912">
                    </div>
                    <div class="group">
                        <button type="submit" class="signup-btn"><i class="fa-solid fa-user-plus me-1"></i> Registrarse como cliente</button>
                    </div>
                </div>
            </div>
            <div id="reg-tecnico" class="content-tab">
                <div class="button-input-group">
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="nombre" class="form-control" placeholder="Nombre" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="apellido" class="form-control" placeholder="Apellido" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-id-card"></i></span>
                        <input type="text" name="dni" class="form-control" placeholder="DNI" inputmode="numeric" pattern="[0-9]{1,8}" maxlength="8" required>
                    </div>
                    <div class="campo-bloque">
                        <label class="campo-label">Zonas de trabajo (Zona Sur GBA)</label>
                        <div class="input-group campo dropdown zonas-dropdown">
                            <span class="input-group-text"><i class="fa-solid fa-map-location-dot"></i></span>
                            <button type="button" class="form-control text-start dropdown-toggle zonas-dropdown-btn"
                                    data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                <span class="zonas-resumen">Seleccioná una o más zonas</span>
                            </button>
                            <div class="dropdown-menu zonas-menu w-100 p-2">
                                <?php foreach ($zonasSur as $item): ?>
                                    <?php $idChk = 'zona_' . preg_replace('/[^a-z0-9]+/i', '', $item); ?>
                                    <div class="form-check">
                                        <input class="form-check-input zona-checkbox" type="checkbox" name="zonas[]" value="<?php echo htmlspecialchars($item); ?>" id="<?php echo $idChk; ?>">
                                        <label class="form-check-label" for="<?php echo $idChk; ?>"><?php echo htmlspecialchars($item); ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="campo-bloque">
                        <label class="campo-label">Especialidades</label>
                        <div class="input-group campo dropdown zonas-dropdown" data-vacio="Seleccioná una o más especialidades" data-plural="especialidades seleccionadas">
                            <span class="input-group-text"><i class="fa-solid fa-screwdriver-wrench"></i></span>
                            <button type="button" class="form-control text-start dropdown-toggle zonas-dropdown-btn"
                                    data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                                <span class="zonas-resumen">Seleccioná una o más especialidades</span>
                            </button>
                            <div class="dropdown-menu zonas-menu w-100 p-2">
                                <?php foreach (($especialidadesTec ?? ['Electricista', 'Gasista', 'Plomero', 'Pintor', 'Cerrajero']) as $item): ?>
                                    <?php $idChk = 'esp_' . preg_replace('/[^a-z0-9]+/i', '', $item); ?>
                                    <div class="form-check">
                                        <input class="form-check-input zona-checkbox" type="checkbox" name="especialidades[]" value="<?php echo htmlspecialchars($item); ?>" id="<?php echo $idChk; ?>">
                                        <label class="form-check-label" for="<?php echo $idChk; ?>"><?php echo htmlspecialchars($item); ?></label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="campo-bloque">
                        <label class="campo-label" for="archivo">CV</label>
                        <div class="input-group campo">
                            <span class="input-group-text"><i class="fa-solid fa-file-arrow-up"></i></span>
                            <input type="file" id="archivo" name="archivo" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                        </div>
                    </div>
                    <div class="campo-bloque">
                        <label class="campo-label" for="foto_carnet">Foto carnet 4x4</label>
                        <div class="input-group campo">
                            <span class="input-group-text"><i class="fa-solid fa-image"></i></span>
                            <input type="file" id="foto_carnet" name="foto_carnet" class="form-control" accept=".jpg,.jpeg,.png" required>
                        </div>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
                        <input type="email" name="email" class="form-control" placeholder="Email" autocomplete="off" required>
                    </div>
                    <div class="input-group campo">
                        <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Contraseña" autocomplete="new-password" required>
                    </div>
                    <div class="group">
                        <button type="submit" class="signin-btn"><i class="fa-solid fa-user-plus me-1"></i> Registrarse como Técnico</button>
                    </div>
                </div>
            </div>

            <div class="mobile-switch">
                ¿Ya tenés cuenta? <a href="#" class="js-show-login">Iniciá sesión</a>
            </div>
        </form>
    </div>
    <div class="form-container login-container">
    <form method="post" action="<?php echo BASE_URL; ?>/auth/login.php">
        <input type="hidden" name="tipo_usuario" id="tipo_usuario" value="cliente">
        <div class="header">Login</div>

        <div class="tabs-usuarios">
            <button type="button" class="tab-btn active" data-target="log-cliente" onclick="cambiarTabLogin('cliente');">
                <i class="fa-solid fa-user me-1"></i> Cliente
            </button>
            <button type="button" class="tab-btn" data-target="log-tecnico" onclick="cambiarTabLogin('tecnico');">
                <i class="fa-solid fa-screwdriver-wrench me-1"></i> Técnico
            </button>
        </div>

        <div id="log-cliente" class="content-tab active">
            <div class="button-input-group">
                <div class="group input-group">
                    <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                    <input type="email" autocomplete="off" name="email" class="form-control" placeholder="Email" required>
                </div>
                <div class="group input-group">
                    <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" autocomplete="off" name="password" class="form-control" placeholder="Contraseña" required>
                </div>
                <div class="group">
                    <button type="submit" class="signin-btn" id="btn"><i class="fa-solid fa-right-to-bracket me-1"></i> Ingresar como cliente</button>
                </div>
            </div>
        </div>

        <div id="log-tecnico" class="content-tab">
            <div class="button-input-group">
                <div class="group input-group">
                    <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                    <input type="email" autocomplete="off" name="email" class="form-control" placeholder="Email" required>
                </div>
                <div class="group input-group">
                    <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" autocomplete="off" name="password" class="form-control" placeholder="Contraseña" required>
                </div>
                <div class="group">
                    <button type="submit" class="signin-btn" id="btn-tecnico"><i class="fa-solid fa-right-to-bracket me-1"></i> Ingresar como Técnico</button>
                </div>
            </div>
        </div>

        <div class="form-link forgot">
            <a href="<?php echo BASE_URL; ?>/auth/password_use.php" id="forgot-link-login" class="login-link">¿Te olvidaste la contraseña?</a>
        </div>

        <div class="mobile-switch">
            ¿No tenés cuenta? <a href="#" class="js-show-register">Registrate</a>
        </div>
    </form>
    </div>
    <div class="overlay-container">
        <div class="overlay" style="background-image: linear-gradient(135deg, rgba(26,42,117,0.88), rgba(39,59,160,0.88)), url('<?php echo BASE_URL; ?>/assets/img/tecnicos.jpg');">
            <div class="overlay-panel overlay-left">
                <h1>Bienvenido</h1>
                <p>Registrate para empezar a disfrutar los beneficios de nuestra página, en caso de tener una cuenta inicie sesion.</p>
                <div class="group button-group">
                    <button class="trigger" id="login"><i class="fa-solid fa-right-to-bracket me-1"></i> Iniciar Sesion</button>
                </div>
            </div>
            <div class="overlay-panel overlay-right">
                <h1>¡Bienvenido de nuevo!</h1>
                <p>Inicie sesion, en caso de no tener una cuenta registrese.</p>
                <div class="group button-group">
                    <button class="trigger" id="register"><i class="fa-solid fa-user-plus me-1"></i> Registrarse</button>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
    function cambiarTabLogin(tipo) {
        document.getElementById('tipo_usuario').value = tipo;

        const link = document.getElementById('forgot-link-login');
        const base = '<?php echo BASE_URL; ?>';
        if (tipo === 'tecnico') {
            link.href = base + '/auth/password_tec.php';
        } else {
            link.href = base + '/auth/password_use.php';
        }
    }
</script>
<?php
    $authJsPath    = __DIR__ . '/../script.js';
    $authJsVersion = is_file($authJsPath) ? filemtime($authJsPath) : time();
?>
<script src="<?php echo BASE_URL; ?>/auth/script.js?v=<?php echo $authJsVersion; ?>"></script>
<?php include __DIR__ . '/../../includes/footer.view.php'; ?>