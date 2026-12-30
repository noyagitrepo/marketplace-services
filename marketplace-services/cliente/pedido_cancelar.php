<?php
/**
 * El cliente cancela uno de sus pedidos mientras todavía no esté en camino
 * (pendiente, por confirmar o aceptado). Después puede enviar otro pedido.
 */
require_once __DIR__ . '/../includes/db.php';

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'cliente') {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPedido  = filter_var($_POST['id_pedido'] ?? '', FILTER_VALIDATE_INT);
    $idCliente = (int) $_SESSION['id_cliente'];

    if ($idPedido) {
        try {
            asegurarEstadoCancelado($conexion);
            $conexion->beginTransaction();

            $st = $conexion->prepare('
                SELECT id_pedido, id_tecnico, estado, titulo
                FROM pedidos
                WHERE id_pedido = :id AND id_cliente = :c
                FOR UPDATE
            ');
            $st->execute([':id' => $idPedido, ':c' => $idCliente]);
            $pedido = $st->fetch(PDO::FETCH_ASSOC);

            if (!$pedido) {
                flash('danger', 'Pedido no encontrado', 'Ese pedido no existe.');
            } elseif (!in_array($pedido['estado'], ['pendiente', 'por_confirmar', 'aceptado'], true)) {
                flash('warning', 'No se puede cancelar', 'Este pedido ya está en camino o finalizó, así que no se puede cancelar.');
            } else {
                $conexion->prepare('UPDATE pedidos SET estado = "cancelado" WHERE id_pedido = :p')
                         ->execute([':p' => $idPedido]);
                registrarHistorial($conexion, $idPedido, 'cancelado', $pedido['id_tecnico'] ? (int) $pedido['id_tecnico'] : null);
                if (!empty($pedido['id_tecnico'])) {
                    crearNotificacion($conexion, 'tecnico', (int) $pedido['id_tecnico'], 'danger', 'Pedido cancelado',
                        'El cliente canceló «' . $pedido['titulo'] . '».', BASE_URL . '/tecnico/trabajos.php', 'Ver trabajos');
                }
                flash('success', 'Pedido cancelado', '«' . $pedido['titulo'] . '» se canceló. Ya podés enviar otro pedido.');
            }

            $conexion->commit();
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            flash('danger', 'Ocurrió un error', 'No pudimos cancelar el pedido, intentá de nuevo.');
        }
    }
}

header('Location: ' . BASE_URL . '/cliente/pedido.php#activos');
exit();
