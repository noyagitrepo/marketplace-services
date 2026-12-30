<?php
/**
 * Avisos emergentes (modal de Bootstrap).
 *
 * - flash(): deja un mensaje guardado en la sesión para mostrarlo en la
 *   próxima página que se cargue (sirve antes de un redirect).
 * - recolectarAvisos(): junta esos mensajes y, si es un cliente, también
 *   los avisos pendientes de sus pedidos (un técnico lo tomó, en camino,
 *   trabajando, finalizado).
 *   Los avisos de pedidos se marcan como vistos al mostrarse.
 *
 * El footer se encarga de dibujar el modal.
 */

function flash(string $tipo, string $titulo, string $mensaje): void
{
    $_SESSION['avisos'][] = ['tipo' => $tipo, 'titulo' => $titulo, 'mensaje' => $mensaje];
}

/**
 * Crea la tabla de notificaciones (mensajes para un cliente o un técnico) si no existe.
 * Se llama al conectar (includes/db.php), nunca dentro de una transacción,
 * porque CREATE TABLE confirma la transacción en curso.
 */
function asegurarTablaNotificaciones(PDO $conexion): void
{
    if (!empty($_SESSION['_tabla_notificaciones'])) {
        return;
    }
    $conexion->exec("
        CREATE TABLE IF NOT EXISTS notificaciones (
            id_notificacion INT AUTO_INCREMENT PRIMARY KEY,
            tipo_usuario ENUM('cliente','tecnico') NOT NULL,
            id_usuario INT NOT NULL,
            tipo VARCHAR(10) NOT NULL DEFAULT 'info',
            titulo VARCHAR(150) NOT NULL,
            mensaje TEXT NOT NULL,
            url VARCHAR(255) DEFAULT NULL,
            boton VARCHAR(40) DEFAULT NULL,
            leida TINYINT(1) NOT NULL DEFAULT 0,
            fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_destino (tipo_usuario, id_usuario, leida)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $_SESSION['_tabla_notificaciones'] = true;
}

/** Deja una notificación para un cliente o un técnico; le llega en tiempo real. */
function crearNotificacion(PDO $conexion, string $tipoUsuario, int $idUsuario, string $tipo, string $titulo, string $mensaje, ?string $url = null, ?string $boton = null): void
{
    try {
        $conexion->prepare('
            INSERT INTO notificaciones (tipo_usuario, id_usuario, tipo, titulo, mensaje, url, boton)
            VALUES (:tu, :id, :tipo, :titulo, :mensaje, :url, :boton)
        ')->execute([
            ':tu' => $tipoUsuario, ':id' => $idUsuario, ':tipo' => $tipo,
            ':titulo' => $titulo, ':mensaje' => $mensaje, ':url' => $url, ':boton' => $boton,
        ]);
    } catch (PDOException $e) {
        // Una notificación que falla nunca debe romper la acción principal.
    }
}

/** Notificaciones sin leer del usuario actual; las marca como leídas. */
function recolectarNotificaciones(PDO $conexion): array
{
    $tipoUsuario = $_SESSION['tipo'] ?? '';
    $idUsuario   = $tipoUsuario === 'tecnico' ? (int) ($_SESSION['id_tecnico'] ?? 0) : (int) ($_SESSION['id_cliente'] ?? 0);
    if (!in_array($tipoUsuario, ['cliente', 'tecnico'], true) || $idUsuario === 0) {
        return [];
    }
    try {
        $st = $conexion->prepare('
            SELECT id_notificacion, tipo, titulo, mensaje, url, boton
            FROM notificaciones
            WHERE tipo_usuario = :tu AND id_usuario = :id AND leida = 0
            ORDER BY id_notificacion
        ');
        $st->execute([':tu' => $tipoUsuario, ':id' => $idUsuario]);
        $filas = $st->fetchAll(PDO::FETCH_ASSOC);
        if (empty($filas)) {
            return [];
        }
        $ids    = array_map('intval', array_column($filas, 'id_notificacion'));
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $conexion->prepare("UPDATE notificaciones SET leida = 1 WHERE id_notificacion IN ($marcas)")->execute($ids);
    } catch (PDOException $e) {
        return [];
    }
    return array_map(function ($f) {
        $a = ['tipo' => $f['tipo'], 'titulo' => $f['titulo'], 'mensaje' => $f['mensaje']];
        if (!empty($f['url'])) {
            $a['url']   = $f['url'];
            $a['boton'] = $f['boton'] ?: 'Ver';
        }
        return $a;
    }, $filas);
}

/**
 * Junta los avisos pendientes. Con $incluirFlash = false (consulta en tiempo real)
 * no toca los mensajes guardados en sesión, que son para la próxima página.
 */
function recolectarAvisos(?PDO $conexion, bool $incluirFlash = true): array
{
    $avisos = [];
    if ($incluirFlash) {
        $avisos = $_SESSION['avisos'] ?? [];
        unset($_SESSION['avisos']);
    }

    if ($conexion === null) {
        return $avisos;
    }

    $avisos = array_merge($avisos, recolectarNotificaciones($conexion));

    if (($_SESSION['tipo'] ?? '') !== 'cliente' || empty($_SESSION['id_cliente'])) {
        return $avisos;
    }

    try {
        $st = $conexion->prepare('
            SELECT p.id_pedido, p.titulo, p.estado, p.especialidad, p.fecha_visita, p.hora_visita,
                   s.nombre, s.apellido
            FROM pedidos p
            LEFT JOIN solicitud s ON s.id_solicitud = p.id_tecnico
            WHERE p.id_cliente = :id AND p.aviso_cliente = 1
            ORDER BY p.id_pedido
        ');
        $st->execute([':id' => $_SESSION['id_cliente']]);
        $pedidos = $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Si todavía no se corrió la migración, no rompemos la página.
        return $avisos;
    }

    foreach ($pedidos as $p) {
        $tecnico = trim(($p['nombre'] ?? '') . ' ' . ($p['apellido'] ?? ''));
        $titulo  = '«' . $p['titulo'] . '»';

        $urlPedidos = BASE_URL . '/cliente/pedido.php#activos';

        if ($p['estado'] === 'por_confirmar') {
            $avisos[] = [
                'tipo'    => 'info',
                'titulo'  => '¡Un técnico tomó tu pedido!',
                'mensaje' => "$tecnico quiere atender tu pedido $titulo. Revisá su perfil y aceptalo o rechazalo.",
                'url'     => $urlPedidos,
                'boton'   => 'Ver pedido',
            ];
        } elseif ($p['estado'] === 'en_camino') {
            $avisos[] = [
                'tipo'    => 'info',
                'titulo'  => 'Tu técnico está en camino',
                'mensaje' => "$tecnico salió hacia el lugar del servicio de tu pedido $titulo.",
            ];
        } elseif ($p['estado'] === 'en_curso') {
            $avisos[] = [
                'tipo'    => 'info',
                'titulo'  => 'Empezó el trabajo',
                'mensaje' => "$tecnico empezó a trabajar en tu pedido $titulo.",
            ];
        } elseif ($p['estado'] === 'finalizado') {
            $avisos[] = [
                'tipo'    => 'success',
                'titulo'  => 'Trabajo finalizado',
                'mensaje' => "$tecnico marcó como finalizado tu pedido $titulo. Ya podés calificarlo en \"Pedidos realizados\".",
                'url'     => BASE_URL . '/cliente/pedido.php#realizados',
                'boton'   => 'Calificar',
            ];
        } elseif ($p['estado'] === 'rechazado') {
            // Solo pedidos viejos: el flujo nuevo ya no rechaza pedidos completos.
            $avisos[] = [
                'tipo'    => 'danger',
                'titulo'  => 'Pedido rechazado',
                'mensaje' => "Tu pedido $titulo no pudo ser tomado. Podés enviarlo de nuevo.",
            ];
        }
    }

    if (!empty($pedidos)) {
        $ids = array_map('intval', array_column($pedidos, 'id_pedido'));
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $conexion->prepare("UPDATE pedidos SET aviso_cliente = 0 WHERE id_pedido IN ($marcas)")->execute($ids);
    }

    return $avisos;
}

/** Dibuja el modal con los avisos (si hay). Se llama desde el footer. */
function renderAvisos(?PDO $conexion): void
{
    $avisos = recolectarAvisos($conexion);
    if (empty($avisos)) {
        return;
    }

    // Los avisos se muestran como carteles chicos que desaparecen solos (ver footer.view.php),
    // en vez de una ventana en medio de la pantalla.
    ?>
    <script>
        (function () {
            const avisos = <?php echo json_encode(array_values($avisos), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
            avisos.forEach(function (a) { if (window.mostrarAviso) { window.mostrarAviso(a); } });
            if (window.sonarAvisos) { window.sonarAvisos(avisos); }
        })();
    </script>
    <?php
}
