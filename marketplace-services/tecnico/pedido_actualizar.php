<?php
/**
 * Acciones del técnico sobre un pedido:
 *  - tomar:   se queda con un pedido abierto (el primero que lo toma gana).
 *             El pedido pasa a "por_confirmar" hasta que el cliente responda.
 *  - ocultar: "no me interesa"; el pedido deja de aparecerle a este técnico.
 *  - avanzar: informa la siguiente etapa de un trabajo ya aceptado por el cliente
 *             (aceptado -> en_camino -> en_curso -> finalizado).
 */
require_once __DIR__ . '/../includes/db.php';

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'tecnico') {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

// A qué página volver según la acción realizada.
$destino = BASE_URL . '/tecnico/home.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $idPedido  = filter_var($_POST['id_pedido'] ?? '', FILTER_VALIDATE_INT);
    $accion    = $_POST['accion'] ?? '';
    $idTecnico = (int) $_SESSION['id_tecnico'];

    if ($idPedido && in_array($accion, ['tomar', 'ocultar', 'avanzar'], true)) {
        try {
            $conexion->beginTransaction();

            // Bloqueamos el pedido mientras lo procesamos: si dos técnicos lo toman
            // al mismo tiempo, solo uno se lo queda.
            $st = $conexion->prepare('
                SELECT id_pedido, id_tecnico, estado, titulo
                FROM pedidos
                WHERE id_pedido = :id
                FOR UPDATE
            ');
            $st->execute([':id' => $idPedido]);
            $pedido = $st->fetch(PDO::FETCH_ASSOC);

            if (!$pedido) {
                flash('danger', 'Pedido no encontrado', 'Ese pedido ya no existe.');

            } elseif ($accion === 'tomar' || $accion === 'ocultar') {
                // ¿Sigue abierto y es de una especialidad de este técnico?
                [$cond, $params] = condicionPedidosAbiertos($conexion, $idTecnico);
                $stAb = $conexion->prepare("SELECT 1 FROM pedidos p WHERE p.id_pedido = :ab_pedido AND $cond");
                $stAb->execute($params + [':ab_pedido' => $idPedido]);
                $disponible = (bool) $stAb->fetchColumn();

                if (!$disponible) {
                    flash('warning', 'Este pedido ya no está disponible',
                        'Otro técnico ya lo tomó o el pedido cambió.');
                } elseif ($accion === 'tomar') {
                    $conexion->prepare('
                        UPDATE pedidos SET id_tecnico = :t, estado = "por_confirmar", aviso_cliente = 1
                        WHERE id_pedido = :p
                    ')->execute([':t' => $idTecnico, ':p' => $idPedido]);
                    registrarHistorial($conexion, $idPedido, 'por_confirmar', $idTecnico);

                    flash('success', '¡Pedido tomado!',
                        'Tomaste «' . $pedido['titulo'] . '». Ahora el cliente tiene que confirmarte; '
                        . 'lo ves en "Mis trabajos". Cuando acepte, vas a poder ir informando cada etapa.');
                    $destino = BASE_URL . '/tecnico/trabajos.php';
                } else {
                    excluirTecnicoDePedido($conexion, $idPedido, $idTecnico);
                    flash('info', 'Pedido oculto', 'No te va a aparecer más «' . $pedido['titulo'] . '».');
                }

            } else { // avanzar
                $destino = BASE_URL . '/tecnico/trabajos.php';
                $esMio   = $pedido['id_tecnico'] !== null && (int) $pedido['id_tecnico'] === $idTecnico;
                $avance  = $esMio ? avanceTecnico($pedido['estado']) : null;

                // "desde" evita saltear etapas si se hace doble clic o hay dos pestañas abiertas.
                if ($avance === null || ($_POST['desde'] ?? '') !== $pedido['estado']) {
                    flash('warning', 'No se pudo actualizar',
                        'Ese trabajo no está en una etapa que puedas avanzar (o ya la actualizaste).');
                } else {
                    $nuevo = $avance['siguiente'];
                    $conexion->prepare('UPDATE pedidos SET estado = :e, aviso_cliente = 1 WHERE id_pedido = :p')
                             ->execute([':e' => $nuevo, ':p' => $idPedido]);
                    registrarHistorial($conexion, $idPedido, $nuevo, $idTecnico);

                    $mensajes = [
                        'en_camino'  => ['Informaste que vas en camino', 'Le avisamos al cliente que saliste hacia «' . $pedido['titulo'] . '».'],
                        'en_curso'   => ['Trabajo en curso', 'Le avisamos al cliente que empezaste «' . $pedido['titulo'] . '».'],
                        'finalizado' => ['Trabajo finalizado', '«' . $pedido['titulo'] . '» quedó finalizado. Ya podés calificar al cliente.'],
                    ];
                    flash($nuevo === 'finalizado' ? 'success' : 'info', $mensajes[$nuevo][0], $mensajes[$nuevo][1]);
                }
            }

            $conexion->commit();
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            flash('danger', 'Ocurrió un error', 'No pudimos procesar la acción, intentá de nuevo.');
        }
    }
}

header('Location: ' . $destino);
exit();
