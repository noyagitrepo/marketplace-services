<?php
/**
 * Header global del sitio.
 * Todas las páginas ahora comparten este mismo header (navbar + banner hero),
 * el mismo diseño que antes vivía solo en cliente/home.php.
 *
 * Variables opcionales que puede definir la vista ANTES de este include:
 *   $pageTitle    -> título de la pestaña del navegador (default "Marketplace")
 *   $heroTitle    -> texto del banner (default el de cliente/home)
 *   $heroSubtitle -> bajada opcional debajo del título del banner
 *   $showHero     -> false para ocultar el banner y mostrar solo la navbar
 *   $backUrl      -> si se define, muestra un botón "Volver" debajo de la navbar
 *   $backLabel    -> texto del botón volver (default "Volver")
 */
if (!defined('BASE_URL')) {
    require_once __DIR__ . '/config.php';
}
require_once __DIR__ . '/perfil.php';

$pageTitle    = $pageTitle    ?? 'Marketplace';
$heroTitle    = $heroTitle    ?? 'Nuevo día, nuevos problemas, <br class="d-none d-md-inline">pero nosotros te ayudamos a solucionarlos';
$heroSubtitle = $heroSubtitle ?? null;
$showHero     = $showHero     ?? true;
$backUrl      = $backUrl      ?? null;
$backLabel    = $backLabel    ?? 'Volver';

$logoPath    = __DIR__ . '/../assets/img/logo.png';
$logoVersion = is_file($logoPath) ? filemtime($logoPath) : time();
// Versión del CSS: cambia cuando se edita el archivo, así el navegador no usa una copia vieja.
$cssVersion  = @filemtime(__DIR__ . '/style.css') ?: time();
$darkVersion = @filemtime(__DIR__ . '/dark.css') ?: time();
$themeJsVer  = @filemtime(__DIR__ . '/theme.js') ?: time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="icon" href="<?php echo BASE_URL; ?>/assets/img/logo.png?v=<?php echo $logoVersion;?>" type="image/png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Modo noche: se aplica antes de pintar para que no parpadee en blanco -->
    <script src="<?php echo BASE_URL; ?>/includes/theme.js?v=<?php echo $themeJsVer; ?>"></script>
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/includes/style.css?v=<?php echo $cssVersion; ?>">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/includes/dark.css?v=<?php echo $darkVersion; ?>">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-marktech sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="<?php echo BASE_URL; ?>/index.php">
            <img src="<?php echo BASE_URL; ?>/assets/img/logo.png?v=<?php echo $logoVersion; ?>" alt="Marketplace" class="brand-logo-img">
            <span>Marketplace</span>
        </a>
        <a href="#" role="button" class="theme-toggle js-theme-toggle d-lg-none ms-auto me-2" aria-label="Cambiar a modo noche" title="Cambiar a modo noche">
            <i class="fa-solid fa-moon theme-icon-moon"></i><i class="fa-solid fa-sun theme-icon-sun"></i>
        </a>
        <?php if (!empty($_SESSION['tipo'])): ?>
        <?php /* El menú plegable solo tiene el perfil: sin sesión no hay nada que mostrar. */ ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain" aria-controls="navMain" aria-expanded="false" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <?php endif; ?>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item d-none d-lg-block me-lg-2">
                    <a href="#" role="button" class="theme-toggle js-theme-toggle" aria-label="Cambiar a modo noche" title="Cambiar a modo noche">
                        <i class="fa-solid fa-moon theme-icon-moon"></i><i class="fa-solid fa-sun theme-icon-sun"></i>
                    </a>
                </li>
                <?php if (!empty($_SESSION['tipo'])): ?>
                    <?php
                        // Foto del usuario logueado (o avatar genérico) para el menú de perfil.
                        $headerFoto   = fotoUsuarioActual(isset($conexion) ? $conexion : null);
                        $headerNombre = $_SESSION['nombre'] ?? '';
                        $headerRol    = $_SESSION['tipo'] === 'tecnico' ? 'Técnico' : 'Cliente';
                    ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle nav-perfil d-flex align-items-center gap-2" href="#" id="menuPerfil"
                           role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="<?php echo htmlspecialchars($headerFoto); ?>" alt="" class="nav-avatar" width="36" height="36" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">
                            <span class="nav-perfil-nombre"><?php echo htmlspecialchars($headerNombre); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm menu-perfil" aria-labelledby="menuPerfil">
                            <li class="menu-perfil-cabecera">
                                <img src="<?php echo htmlspecialchars($headerFoto); ?>" alt="" class="menu-perfil-avatar" width="56" height="56" onerror="this.onerror=null;this.src='<?php echo BASE_URL; ?>/assets/img/avatar-generico.png';">
                                <div>
                                    <p class="fw-semibold mb-0"><?php echo htmlspecialchars($headerNombre); ?></p>
                                    <p class="small text-secondary mb-0"><?php echo $headerRol; ?></p>
                                </div>
                            </li>
                            <li class="px-3 pb-2">
                                <a class="btn btn-sm btn-outline-primary w-100 rounded-pill fw-semibold" href="<?php echo htmlspecialchars(urlMiPerfil()); ?>">Ver perfil</a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item" href="<?php echo BASE_URL; ?>/auth/logout.php">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i>Cerrar sesión
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<?php if ($backUrl): ?>
<div class="back-bar">
    <div class="container">
        <a href="<?php echo htmlspecialchars($backUrl); ?>" class="btn-volver">
            <i class="fa-solid fa-arrow-left"></i> <?php echo htmlspecialchars($backLabel); ?>
        </a>
    </div>
</div>
<?php endif; ?>

<?php if ($showHero): ?>
<header class="main-header" style="background-image: linear-gradient(#39496df3, #39496df3), url('<?php echo BASE_URL; ?>/assets/img/tecnicos.jpg');">
    <div class="container">
        <h1 class="display-6 fw-bold mb-0"><?php echo $heroTitle; ?></h1>
        <?php if ($heroSubtitle): ?>
            <p class="lead mt-3 mb-0"><?php echo $heroSubtitle; ?></p>
        <?php endif; ?>
    </div>
</header>
<?php endif; ?>

<main>
