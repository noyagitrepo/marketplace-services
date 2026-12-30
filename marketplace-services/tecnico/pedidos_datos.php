<?php
/**
 * Datos de las listas del técnico ("Pedidos disponibles" y "Mis trabajos").
 * Los usan las páginas (home.php, trabajos.php) y el refresco en vivo (pedidos_fragmento.php).
 */
require_once __DIR__ . '/../includes/perfil.php';

// estrellasHtml() (puntaje 0-10 -> 5 estrellas) ya existe en includes/perfil.php.

/** "12 de Noviembre" a partir de una fecha de MySQL. */
function fechaCorta(?string $fecha): string
{
    static $meses = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    if (!$fecha) {
        return '';
    }
    $ts = strtotime($fecha);
    return (int) date('j', $ts) . ' de ' . $meses[(int) date('n', $ts)];
}

/** "hace 3 min" a partir de los segundos transcurridos (los calcula MySQL, así no depende de la zona horaria de PHP). */
function tiempoDesde(int $segundos): string
{
    if ($segundos < 60) {
        return 'hace instantes';
    }
    if ($segundos < 3600) {
        return 'hace ' . intdiv($segundos, 60) . ' min';
    }
    if ($segundos < 86400) {
        $h = intdiv($segundos, 3600);
        return 'hace ' . $h . ($h === 1 ? ' hora' : ' horas');
    }
    $d = intdiv($segundos, 86400);
    return 'hace ' . $d . ($d === 1 ? ' día' : ' días');
}

/** Cantidades para los contadores de las pestañas: pedidos disponibles y trabajos activos. */
function contarPedidosTecnico(PDO $conexion, int $idTecnico): array
{
    [$cond, $params] = condicionPedidosAbiertos($conexion, $idTecnico);
    $st = $conexion->prepare("SELECT COUNT(*) FROM pedidos p WHERE $cond");
    $st->execute($params);
    $disponibles = (int) $st->fetchColumn();

    $st = $conexion->prepare('
        SELECT COUNT(*) FROM pedidos
        WHERE id_tecnico = :t AND estado IN ("por_confirmar", "aceptado", "en_camino", "en_curso")
    ');
    $st->execute([':t' => $idTecnico]);

    return ['disponibles' => $disponibles, 'trabajos' => (int) $st->fetchColumn()];
}

/** Pedidos abiertos que este técnico puede tomar, con sus imágenes. Devuelve [$pedidosPendientes, $imagenesPorPedido]. */
function cargarPedidosDisponibles(PDO $conexion, int $idTecnico): array
{
    asegurarColumnasCliente($conexion); // clientes.foto (cuentas viejas)

    // Abiertos, de una especialidad que este técnico ofrece y que no ocultó. El primero que lo toma se lo queda.
    // El contacto del cliente (teléfono y correo) no se muestra acá: se habilita cuando el cliente lo acepta.
    [$condAbiertos, $paramsAbiertos] = condicionPedidosAbiertos($conexion, $idTecnico);
    $statement = $conexion->prepare("
        SELECT p.id_pedido, p.id_cliente, p.titulo, p.problema, p.especialidad, p.fecha_visita, p.hora_visita, p.direccion_visita, p.fecha_creacion,
               TIMESTAMPDIFF(SECOND, p.fecha_creacion, NOW()) AS segundos_desde,
               c.nombre, c.apellido, c.foto AS foto_cliente, c.rating_promedio AS rating_cliente, c.rating_cantidad AS cantidad_cliente
        FROM pedidos p
        JOIN clientes c ON c.id_cliente = p.id_cliente
        WHERE $condAbiertos
        ORDER BY p.fecha_creacion DESC
    ");
    $statement->execute($paramsAbiertos);
    $pedidosPendientes = $statement->fetchAll(PDO::FETCH_ASSOC);

    // Imágenes adjuntas a esos pedidos, agrupadas por id_pedido.
    $imagenesPorPedido = [];
    if (!empty($pedidosPendientes)) {
        $ids          = array_column($pedidosPendientes, 'id_pedido');
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $stmtImg = $conexion->prepare("SELECT id_pedido, ruta FROM pedido_imagenes WHERE id_pedido IN ($placeholders)");
        $stmtImg->execute($ids);

        foreach ($stmtImg->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $imagenesPorPedido[$row['id_pedido']][] = $row['ruta'];
        }
    }

    return [$pedidosPendientes, $imagenesPorPedido];
}

/** Trabajos del técnico. Devuelve [$trabajosPorConfirmar, $trabajosEnCurso, $fechasEtapas, $trabajosFinalizados]. */
function cargarTrabajosTecnico(PDO $conexion, int $idTecnico): array
{
    asegurarColumnasCliente($conexion); // clientes.foto (cuentas viejas)

    // Pedidos que este técnico tomó y esperan la respuesta del cliente.
    // Todavía no ve sus datos de contacto: se habilitan cuando el cliente acepta.
    $stmt = $conexion->prepare('
        SELECT p.id_pedido, p.id_cliente, p.estado, p.titulo, p.problema, p.especialidad, p.fecha_visita, p.hora_visita, p.direccion_visita,
               c.nombre, c.apellido, c.foto AS foto_cliente, c.rating_promedio AS rating_cliente, c.rating_cantidad AS cantidad_cliente
        FROM pedidos p
        JOIN clientes c ON c.id_cliente = p.id_cliente
        WHERE p.id_tecnico = :id_tecnico AND p.estado = "por_confirmar"
        ORDER BY p.fecha_creacion DESC
    ');
    $stmt->execute([':id_tecnico' => $idTecnico]);
    $trabajosPorConfirmar = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Trabajos que el cliente ya aceptó y todavía no finalizaron (agendado, en camino, trabajando).
    $stmt = $conexion->prepare('
        SELECT p.id_pedido, p.id_cliente, p.estado, p.titulo, p.problema, p.especialidad, p.fecha_visita, p.hora_visita, p.direccion_visita,
               c.nombre, c.apellido, c.correo, c.telefono, c.foto AS foto_cliente, c.rating_promedio AS rating_cliente, c.rating_cantidad AS cantidad_cliente
        FROM pedidos p
        JOIN clientes c ON c.id_cliente = p.id_cliente
        WHERE p.id_tecnico = :id_tecnico AND p.estado IN ("aceptado", "en_camino", "en_curso")
        ORDER BY p.fecha_visita, p.hora_visita
    ');
    $stmt->execute([':id_tecnico' => $idTecnico]);
    $trabajosEnCurso = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $fechasEtapas = fechasEtapasPedidos($conexion, array_merge(
        array_column($trabajosPorConfirmar, 'id_pedido'),
        array_column($trabajosEnCurso, 'id_pedido')
    ));

    // Trabajos ya finalizados, con la calificación que el técnico ya haya dado (si la dio).
    $stmt = $conexion->prepare('
        SELECT p.id_pedido, p.id_cliente, p.titulo, p.especialidad, p.fecha_creacion,
               c.nombre, c.apellido, c.foto AS foto_cliente, c.rating_promedio AS rating_cliente, c.rating_cantidad AS cantidad_cliente,
               cal.puntaje AS mi_puntaje, cal.comentario AS mi_comentario
        FROM pedidos p
        JOIN clientes c ON c.id_cliente = p.id_cliente
        LEFT JOIN calificaciones cal ON cal.id_pedido = p.id_pedido AND cal.autor = "tecnico"
        WHERE p.id_tecnico = :id_tecnico AND p.estado = "finalizado"
        ORDER BY p.fecha_creacion DESC
    ');
    $stmt->execute([':id_tecnico' => $idTecnico]);
    $trabajosFinalizados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    return [$trabajosPorConfirmar, $trabajosEnCurso, $fechasEtapas, $trabajosFinalizados];
}

/** Dibuja un parcial (tecnico/views/_disponibles.php o _trabajos.php) y devuelve el HTML. */
function htmlParcialTecnico(string $archivo, array $vars): string
{
    extract($vars);
    ob_start();
    include __DIR__ . '/views/' . $archivo;
    return ob_get_clean();
}
