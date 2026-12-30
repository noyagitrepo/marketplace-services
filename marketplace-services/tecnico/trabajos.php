<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/ratings.php';
require_once __DIR__ . '/pedidos_datos.php';

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'tecnico') {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

$activo = 'trabajos';

$errores = '';
$exito   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'calificar') {

    $idPedido   = filter_var($_POST['id_pedido'] ?? '', FILTER_VALIDATE_INT);
    $puntaje    = filter_var($_POST['puntaje'] ?? '', FILTER_VALIDATE_INT);
    $comentario = trim($_POST['comentario'] ?? '');

    if (!$idPedido || $puntaje === false || $puntaje < 1 || $puntaje > 10) {
        $errores .= '<li>Elegí un puntaje entre 1 y 10</li>';
    }

    if (empty($errores)) {
        // Solo se puede calificar un pedido propio que ya esté finalizado.
        $stmt = $conexion->prepare('
            SELECT id_pedido, id_cliente
            FROM pedidos
            WHERE id_pedido = :id_pedido AND id_tecnico = :id_tecnico AND estado = "finalizado"
        ');
        $stmt->execute([
            ':id_pedido'  => $idPedido,
            ':id_tecnico' => $_SESSION['id_tecnico'],
        ]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pedido) {
            $errores .= '<li>Ese pedido no está disponible para calificar</li>';
        } else {
            try {
                $ins = $conexion->prepare('
                    INSERT INTO calificaciones (id_pedido, autor, puntaje, comentario)
                    VALUES (:id_pedido, "tecnico", :puntaje, :comentario)
                ');
                $ins->execute([
                    ':id_pedido'  => $idPedido,
                    ':puntaje'    => $puntaje,
                    ':comentario' => $comentario !== '' ? $comentario : null,
                ]);

                actualizarRatingCliente($conexion, (int) $pedido['id_cliente']);

                flash('success', 'Calificación enviada', 'Gracias por calificar al cliente.');
                header('Location: ' . BASE_URL . '/tecnico/trabajos.php');
                exit();
            } catch (PDOException $e) {
                $errores .= '<li>Ya calificaste este pedido</li>';
            }
        }
    }
}

// Rating propio del técnico.
$stmtRating = $conexion->prepare('SELECT rating_promedio, rating_cantidad FROM solicitud WHERE id_solicitud = :id');
$stmtRating->execute([':id' => $_SESSION['id_tecnico']]);
$miRating = $stmtRating->fetch(PDO::FETCH_ASSOC);

// Contadores de las pestañas.
$cuentas = contarPedidosTecnico($conexion, (int) $_SESSION['id_tecnico']);

// Trabajos por confirmar, en curso y finalizados. El HTML se arma con el mismo parcial
// que usa el refresco en vivo (pedidos_fragmento.php).
[$trabajosPorConfirmar, $trabajosEnCurso, $fechasEtapas, $trabajosFinalizados] = cargarTrabajosTecnico($conexion, (int) $_SESSION['id_tecnico']);
$htmlTrabajos = htmlParcialTecnico('_trabajos.php', compact('trabajosPorConfirmar', 'trabajosEnCurso', 'fechasEtapas', 'trabajosFinalizados'));

include __DIR__ . '/views/trabajos.view.php';
