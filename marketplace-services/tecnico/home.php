<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/pedidos_datos.php';

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'tecnico') {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

$activo = 'pendientes';

// Rating propio del técnico (lo que le pusieron los clientes).
$stmtRating = $conexion->prepare('SELECT rating_promedio, rating_cantidad FROM solicitud WHERE id_solicitud = :id');
$stmtRating->execute([':id' => $_SESSION['id_tecnico']]);
$miRating = $stmtRating->fetch(PDO::FETCH_ASSOC);

// Reseñas que le dejaron los clientes a este técnico. No mostramos
// el nombre del cliente que la escribió, solo el comentario y el puntaje.
$stmtResenas = $conexion->prepare('
    SELECT cal.puntaje, cal.comentario, cal.fecha
    FROM calificaciones cal
    JOIN pedidos p ON p.id_pedido = cal.id_pedido
    WHERE p.id_tecnico = :id_tecnico
      AND cal.autor = "cliente"
      AND cal.comentario IS NOT NULL AND cal.comentario <> ""
    ORDER BY cal.puntaje DESC, cal.fecha DESC
');
$stmtResenas->execute([':id_tecnico' => $_SESSION['id_tecnico']]);
$resenas = $stmtResenas->fetchAll(PDO::FETCH_ASSOC);

// Contadores de las pestañas y especialidades de este técnico.
$cuentas = contarPedidosTecnico($conexion, (int) $_SESSION['id_tecnico']);
$stmtEsp = $conexion->prepare('SELECT especialidades FROM solicitud WHERE id_solicitud = :id');
$stmtEsp->execute([':id' => $_SESSION['id_tecnico']]);
$espTecnico = (string) $stmtEsp->fetchColumn();

// Servicios más pedidos: cantidad real de pedidos por especialidad en todo el sitio (igual que en la home del cliente).
$serviciosDestacados = $conexion->query('
    SELECT especialidad, COUNT(*) AS total
    FROM pedidos
    GROUP BY especialidad
    ORDER BY total DESC
    LIMIT 5
')->fetchAll(PDO::FETCH_ASSOC);

// Pedidos disponibles (abiertos, de una especialidad que este técnico ofrece y que no ocultó).
// El HTML se arma con el mismo parcial que usa el refresco en vivo (pedidos_fragmento.php).
[$pedidosPendientes, $imagenesPorPedido] = cargarPedidosDisponibles($conexion, (int) $_SESSION['id_tecnico']);
$htmlDisponibles = htmlParcialTecnico('_disponibles.php', compact('pedidosPendientes', 'imagenesPorPedido'));

include __DIR__ . '/views/home.view.php';
