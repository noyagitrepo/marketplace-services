<?php
/**
 * El cliente responde al técnico que tomó su pedido (estado "por_confirmar"):
 *  - aceptar:  el pedido pasa a "aceptado" y queda agendado con ese técnico.
 *  - rechazar: el pedido vuelve a "pendiente" para que lo tome otro técnico;
 *              el técnico rechazado no lo vuelve a ver.
 */
require_once __DIR__ . '/../includes/db.php';

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'cliente') {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idPedido  = filter_var($_POST['id_pedido'] ?? '', FILTER_VALIDATE_INT);
    $accion    = $_POST['accion'] ?? '';
    $idCliente = (int) $_SESSION['id_cliente'];

    if ($idPedido && in_array($accion, ['aceptar', 'rechazar'], true)) {
        try {
            $conexion->beginTransaction();

            // Bloqueamos el pedido mientras lo procesamos (evita doble clic o dos pestañas).
            $st = $conexion->prepare('
                SELECT p.id_pedido, p.id_tecnico, p.estado, p.titulo, p.fecha_visita, p.hora_visita,
                       s.nombre, s.apellido
                FROM pedidos p
                LEFT JOIN solicitud s ON s.id_solicitud = p.id_tecnico
                WHERE p.id_pedido = :id AND p.id_cliente = :c
                FOR UPDATE
            ');
            $st->execute([':id' => $idPedido, ':c' => $idCliente]);
            $pedido = $st->fetch(PDO::FETCH_ASSOC);

            if (!$pedido) {
                flash('danger', 'Pedido no encontrado', 'Ese pedido no existe.');
            } elseif ($pedido['estado'] !== 'por_confirmar' || empty($pedido['id_tecnico'])) {
                flash('warning', 'Este pedido ya no espera tu respuesta', 'Ya lo respondiste o cambió de estado.');
            } else {
                $idTecnico = (int) $pedido['id_tecnico'];
                $tecnico   = trim($pedido['nombre'] . ' ' . $pedido['apellido']);

                if ($accion === 'aceptar') {
                    $conexion->prepare('UPDATE pedidos SET estado = "aceptado" WHERE id_pedido = :p')
                             ->execute([':p' => $idPedido]);
                    registrarHistorial($conexion, $idPedido, 'aceptado', $idTecnico);

                    $cuando = '';
                    if (!empty($pedido['fecha_visita'])) {
                        $cuando = ' para el ' . date('d/m/Y', strtotime($pedido['fecha_visita']))
                                . ' a las ' . substr($pedido['hora_visita'], 0, 5) . ' hs';
                    }
                    crearNotificacion($conexion, 'tecnico', $idTecnico, 'success', '¡El cliente te aceptó!',
                        trim(($_SESSION['nombre'] ?? 'El cliente')) . ' confirmó que vas a atender «' . $pedido['titulo'] . '»' . $cuando
                        . '. Ya podés avisar cuando salgas hacia el lugar.',
                        BASE_URL . '/tecnico/trabajos.php', 'Ver trabajo');
                    flash('success', '¡Técnico confirmado!',
                        $tecnico . ' va a atender «' . $pedido['titulo'] . '»' . $cuando . '. Te vamos avisando cada etapa.');
                } else {
                    // Rechazo: el técnico queda afuera de este pedido y el pedido vuelve a estar disponible.
                    excluirTecnicoDePedido($conexion, $idPedido, $idTecnico);
                    $conexion->prepare('UPDATE pedidos SET id_tecnico = NULL, estado = "pendiente" WHERE id_pedido = :p')
                             ->execute([':p' => $idPedido]);
                    registrarHistorial($conexion, $idPedido, 'pendiente');

                    crearNotificacion($conexion, 'tecnico', $idTecnico, 'warning', 'El cliente no aceptó tu postulación',
                        'El cliente decidió no continuar con «' . $pedido['titulo'] . '». El pedido volvió a quedar disponible para otros.',
                        BASE_URL . '/tecnico/home.php', 'Ver pedidos');
                    flash('info', 'Técnico rechazado',
                        'Rechazaste a ' . $tecnico . '. «' . $pedido['titulo'] . '» volvió a quedar disponible para otros técnicos.');
                }
            }

            $conexion->commit();
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            flash('danger', 'Ocurrió un error', 'No pudimos procesar tu respuesta, intentá de nuevo.');
        }
    }
}

header('Location: ' . BASE_URL . '/cliente/pedido.php#activos');
exit();
