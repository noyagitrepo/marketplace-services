<?php
/**
 * Configuración global del sitio.
 * Se incluye siempre PRIMERO, antes que cualquier controlador o vista.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Nombre de la carpeta del proyecto dentro de htdocs.
// Si algún día se renombrs la carpeta marketplace, solo cambiamos esta línea.
if (!defined('BASE_URL')) {
    define('BASE_URL', '/marketplace');
}

// Evita que el navegador guarde páginas privadas: al usar la flecha "atrás"
// después de cerrar sesión, se vuelve a pedir al servidor y se redirige bien.
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

/**
 * Si ya hay una sesión iniciada, manda a la persona a su inicio.
 * Se usa en login, registro y recuperación de contraseña.
 */
function redirigirSiLogueado(): void
{
    if (!empty($_SESSION['tipo'])) {
        $destino = $_SESSION['tipo'] === 'tecnico' ? '/tecnico/home.php' : '/cliente/home.php';
        header('Location: ' . BASE_URL . $destino);
        exit();
    }
}
