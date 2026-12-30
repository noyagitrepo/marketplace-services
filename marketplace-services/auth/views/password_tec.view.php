<?php
$pageTitle = 'Marketplace | Recuperar contraseña';
$heroTitle = 'Recuperá el acceso a tu cuenta';
$heroSubtitle = 'Técnicos: actualizá tu contraseña en unos pasos';
include __DIR__ . '/../../includes/header.view.php';
?>
<?php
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

    <div class="form-container login-container tecnico-theme">
        <form method="post" action="<?php echo BASE_URL; ?>/auth/password_tec.php" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="cambiar_password_tecnico">

            <div class="socials-wrapper">
                <header>
                    <h2><i class="fa-solid fa-key me-2"></i>Cambiar Contraseña</h2>
                </header>
            </div>

            <div class="button-input-group">
                <div class="group input-group">
                    <span class="input-icon"><i class="fa-solid fa-user"></i></span>
                    <input type="text" name="nombre_tecnico" class="form-control" placeholder="Nombre" required>
                </div>
                <div class="group input-group">
                    <span class="input-icon"><i class="fa-solid fa-id-card"></i></span>
                    <input type="text" inputmode="numeric" pattern="[0-9]{1,8}" maxlength="8" name="dni_tecnico" class="form-control" placeholder="DNI" required>
                </div>
                <div class="group input-group">
                    <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password_nueva_tecnico" class="form-control" placeholder="Nueva contraseña" required>
                </div>
                <div class="group input-group">
                    <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" name="password_nueva2_tecnico" class="form-control" placeholder="Repita la nueva contraseña" required>
                </div>
                <div class="group">
                    <button type="submit" class="signin-btn"><i class="fa-solid fa-rotate me-1"></i> Cambiar Contraseña</button>
                </div>
            </div>

            <div class="form-link forgot">
                <a href="<?php echo BASE_URL; ?>/auth/login.php" class="login-link"><i class="fa-solid fa-arrow-left me-1"></i>Volver al inicio de sesión</a>
            </div>
        </form>
    </div>

    <div class="overlay-container single-panel">
        <div class="overlay" style="background-image: linear-gradient(135deg, rgba(150,44,33,0.9), rgba(192,57,43,0.88)), url('<?php echo BASE_URL; ?>/assets/img/tecnicos.jpg');">
            <div class="overlay-panel overlay-right">
                <h1>Recuperá el acceso a tu cuenta</h1>
                <p>Completá tus datos y la nueva contraseña para actualizar tu acceso. Recordá elegir una contraseña segura.</p>
            </div>
        </div>
    </div>

</div>
</div>

<script src="<?php echo BASE_URL; ?>/auth/script.js"></script>
<?php include __DIR__ . '/../../includes/footer.view.php'; ?>
