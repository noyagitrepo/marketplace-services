<?php
/**
 * Funciones para recalcular el rating (0 a 10) que se muestra en el
 * perfil de un cliente o un técnico, en base a las calificaciones
 * que recibió en sus pedidos.
 */

function actualizarRatingTecnico(PDO $conexion, int $idTecnico): void
{
    $stmt = $conexion->prepare('
        SELECT AVG(cal.puntaje) AS promedio, COUNT(*) AS cantidad
        FROM calificaciones cal
        JOIN pedidos p ON p.id_pedido = cal.id_pedido
        WHERE p.id_tecnico = :id_tecnico AND cal.autor = "cliente"
    ');
    $stmt->execute([':id_tecnico' => $idTecnico]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);

    $update = $conexion->prepare('
        UPDATE solicitud
        SET rating_promedio = :promedio, rating_cantidad = :cantidad
        WHERE id_solicitud = :id_tecnico
    ');
    $update->execute([
        ':promedio'   => $r['promedio'] !== null ? round((float) $r['promedio'], 1) : null,
        ':cantidad'   => (int) $r['cantidad'],
        ':id_tecnico' => $idTecnico,
    ]);
}

function actualizarRatingCliente(PDO $conexion, int $idCliente): void
{
    $stmt = $conexion->prepare('
        SELECT AVG(cal.puntaje) AS promedio, COUNT(*) AS cantidad
        FROM calificaciones cal
        JOIN pedidos p ON p.id_pedido = cal.id_pedido
        WHERE p.id_cliente = :id_cliente AND cal.autor = "tecnico"
    ');
    $stmt->execute([':id_cliente' => $idCliente]);
    $r = $stmt->fetch(PDO::FETCH_ASSOC);

    $update = $conexion->prepare('
        UPDATE clientes
        SET rating_promedio = :promedio, rating_cantidad = :cantidad
        WHERE id_cliente = :id_cliente
    ');
    $update->execute([
        ':promedio'   => $r['promedio'] !== null ? round((float) $r['promedio'], 1) : null,
        ':cantidad'   => (int) $r['cantidad'],
        ':id_cliente' => $idCliente,
    ]);
}
