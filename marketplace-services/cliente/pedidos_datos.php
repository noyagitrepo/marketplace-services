<?php
/**
 * Datos de las pestañas "Pedidos activos" y "Realizados" del cliente.
 * Los usan la página (pedido.php) y el refresco en vivo (pedidos_fragmento.php).
 */

function cargarPedidosCliente(PDO $conexion, int $idCliente): array
{
    // Pedidos activos (todavía no finalizados). Los que esperan su respuesta van primero.
    $st = $conexion->prepare('
        SELECT p.id_pedido, p.titulo, p.problema, p.especialidad, p.estado, p.fecha_creacion,
               p.fecha_visita, p.hora_visita, p.direccion_visita, p.id_tecnico,
               s.nombre AS nombre_tecnico, s.apellido AS apellido_tecnico, s.foto_carnet,
               s.rating_promedio AS rating_tecnico, s.rating_cantidad AS cantidad_tecnico
        FROM pedidos p
        LEFT JOIN solicitud s ON s.id_solicitud = p.id_tecnico
        WHERE p.id_cliente = :id_cliente
          AND p.estado IN ("pendiente", "por_confirmar", "aceptado", "en_camino", "en_curso")
        ORDER BY (p.estado = "por_confirmar") DESC, p.fecha_creacion DESC
    ');
    $st->execute([':id_cliente' => $idCliente]);
    $misPedidos = $st->fetchAll(PDO::FETCH_ASSOC);

    $fechasEtapas = fechasEtapasPedidos($conexion, array_column($misPedidos, 'id_pedido'));

    // Pedidos finalizados, con la calificación que ya haya dado el cliente.
    $st = $conexion->prepare('
        SELECT p.id_pedido, p.id_tecnico, p.titulo, p.problema, p.especialidad, p.fecha_creacion,
               s.nombre AS nombre_tecnico, s.apellido AS apellido_tecnico,
               cal.puntaje AS mi_puntaje, cal.comentario AS mi_comentario
        FROM pedidos p
        JOIN solicitud s ON s.id_solicitud = p.id_tecnico
        LEFT JOIN calificaciones cal ON cal.id_pedido = p.id_pedido AND cal.autor = "cliente"
        WHERE p.id_cliente = :id_cliente AND p.estado = "finalizado"
        ORDER BY p.fecha_creacion DESC
    ');
    $st->execute([':id_cliente' => $idCliente]);
    $pedidosFinalizados = $st->fetchAll(PDO::FETCH_ASSOC);

    return [$misPedidos, $fechasEtapas, $pedidosFinalizados];
}

/** Dibuja un parcial (cliente/views/_activos.php o _realizados.php) y devuelve el HTML. */
function htmlParcialPedidos(string $archivo, array $vars): string
{
    extract($vars);
    ob_start();
    include __DIR__ . '/views/' . $archivo;
    return ob_get_clean();
}
