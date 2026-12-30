<?php
/**
 * Conexión PDO centralizada.
 * Cualquier controlador que necesite la base de datos hace:
 *     require_once __DIR__ . '/../includes/db.php';
 * y ya tiene disponible la variable $conexion.
 */

require_once __DIR__ . '/config.php';

try {
    $conexion = new PDO('mysql:host=localhost;dbname=marketplace', 'root', '');
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Etapas de los pedidos y avisos emergentes (flash), disponibles en todas las páginas.
require_once __DIR__ . '/pedidos.php';
require_once __DIR__ . '/avisos.php';

// Tabla de notificaciones en tiempo real (se crea sola la primera vez).
asegurarTablaNotificaciones($conexion);
