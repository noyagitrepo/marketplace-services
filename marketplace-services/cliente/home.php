<?php
require_once __DIR__ . '/../includes/db.php';

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'cliente') {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

$idCliente = (int) $_SESSION['id_cliente'];

// ------------------------------------------------------------------
// Perfiles que más contrata este cliente: técnicos a los que ya le
// envió pedidos, con la cantidad de veces, la fecha del último pedido
// y la especialidad que más pidió con ese técnico.
// ------------------------------------------------------------------
$statement = $conexion->prepare('
    SELECT
        s.id_solicitud,
        s.nombre,
        s.apellido,
        s.zonas_trabajo,
        s.rating_promedio,
        s.rating_cantidad,
        s.foto_carnet,
        COUNT(*) AS total_contratado,
        MAX(p.fecha_creacion) AS ultima_contratacion,
        (
            SELECT p2.especialidad
            FROM pedidos p2
            WHERE p2.id_cliente = :id_cliente1 AND p2.id_tecnico = s.id_solicitud
              AND p2.estado IN ("aceptado", "en_camino", "en_curso", "finalizado")
            GROUP BY p2.especialidad
            ORDER BY COUNT(*) DESC, MAX(p2.fecha_creacion) DESC
            LIMIT 1
        ) AS especialidad_frecuente
    FROM pedidos p
    JOIN solicitud s ON s.id_solicitud = p.id_tecnico
    WHERE p.id_cliente = :id_cliente2 AND p.estado IN ("aceptado", "en_camino", "en_curso", "finalizado")
    GROUP BY s.id_solicitud, s.nombre, s.apellido, s.zonas_trabajo, s.rating_promedio, s.rating_cantidad, s.foto_carnet
    ORDER BY total_contratado DESC, ultima_contratacion DESC
    LIMIT 3
');
$statement->execute([
    ':id_cliente1' => $idCliente,
    ':id_cliente2' => $idCliente,
]);
$perfilesFrecuentes = $statement->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// Servicios destacados: cantidad real de pedidos por especialidad
// en todo el sitio, de mayor a menor.
// ------------------------------------------------------------------
$serviciosDestacados = $conexion->query('
    SELECT especialidad, COUNT(*) AS total
    FROM pedidos
    GROUP BY especialidad
    ORDER BY total DESC
    LIMIT 5
')->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------------------------
// Opiniones de clientes a técnicos, sin mostrar el nombre del autor.
// Priorizamos comentarios sobre los técnicos que este cliente ya
// contrató; si no hay suficientes, completamos con los más recientes
// de todo el sitio.
// ------------------------------------------------------------------
$idsFrecuentes = array_column($perfilesFrecuentes, 'id_solicitud');

$opiniones = [];
if (!empty($idsFrecuentes)) {
    $placeholders = implode(',', array_fill(0, count($idsFrecuentes), '?'));
    $stmtOp = $conexion->prepare("
        SELECT cal.puntaje, cal.comentario, cal.fecha,
               s.nombre AS nombre_tecnico, s.apellido AS apellido_tecnico
        FROM calificaciones cal
        JOIN pedidos p ON p.id_pedido = cal.id_pedido
        JOIN solicitud s ON s.id_solicitud = p.id_tecnico
        WHERE cal.autor = 'cliente'
          AND cal.comentario IS NOT NULL AND cal.comentario <> ''
          AND p.id_tecnico IN ($placeholders)
        ORDER BY cal.puntaje DESC, cal.fecha DESC
        LIMIT 6
    ");
    $stmtOp->execute($idsFrecuentes);
    $opiniones = $stmtOp->fetchAll(PDO::FETCH_ASSOC);
}

if (count($opiniones) < 6) {
    $faltan = 6 - count($opiniones);
    $stmtOp2 = $conexion->prepare('
        SELECT cal.puntaje, cal.comentario, cal.fecha,
               s.nombre AS nombre_tecnico, s.apellido AS apellido_tecnico
        FROM calificaciones cal
        JOIN pedidos p ON p.id_pedido = cal.id_pedido
        JOIN solicitud s ON s.id_solicitud = p.id_tecnico
        WHERE cal.autor = "cliente"
          AND cal.comentario IS NOT NULL AND cal.comentario <> ""
        ORDER BY cal.puntaje DESC, cal.fecha DESC
        LIMIT ' . (int) $faltan . '
    ');
    $stmtOp2->execute();
    $extra = $stmtOp2->fetchAll(PDO::FETCH_ASSOC);

    // Evitamos duplicar opiniones ya incluidas arriba.
    $yaVistas = array_map(fn($o) => $o['nombre_tecnico'] . $o['fecha'] . $o['comentario'], $opiniones);
    foreach ($extra as $o) {
        $clave = $o['nombre_tecnico'] . $o['fecha'] . $o['comentario'];
        if (!in_array($clave, $yaVistas, true)) {
            $opiniones[] = $o;
        }
    }
}

// Orden final: de mayor a menor puntaje.
usort($opiniones, fn($a, $b) => $b['puntaje'] <=> $a['puntaje']);

include __DIR__ . '/views/home.view.php';
