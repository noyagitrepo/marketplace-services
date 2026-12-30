<?php
/**
 * Etapas de un pedido y funciones compartidas entre cliente y técnico.
 *
 * Flujo:
 *   pendiente -> por_confirmar -> aceptado -> en_camino -> en_curso -> finalizado
 *
 *  - pendiente:     el cliente envió el pedido; lo ve cualquier técnico de la especialidad.
 *  - por_confirmar: un técnico lo tomó (el primero). El cliente acepta o rechaza.
 *                   Si rechaza, el pedido vuelve a "pendiente" sin ese técnico.
 *  - aceptado:      el cliente aceptó al técnico.
 *  - en_camino / en_curso: las informa el técnico, de a una por vez.
 *  - finalizado:    lo marca el técnico al terminar.
 *
 * Para agregar o renombrar una etapa se toca etapasPedido() y avanceTecnico()
 * (y el ENUM de la columna pedidos.estado).
 */

/** Etapas en orden, con cómo se muestran. */
function etapasPedido(): array
{
    return [
        'pendiente'     => ['corta' => 'Enviado',     'badge' => 'Buscando técnico', 'icono' => 'fa-paper-plane',    'clase' => 'text-bg-warning'],
        'por_confirmar' => ['corta' => 'Tomado',      'badge' => 'Por confirmar',    'icono' => 'fa-user-check',     'clase' => 'text-bg-info'],
        'aceptado'      => ['corta' => 'Confirmado',  'badge' => 'Confirmado',       'icono' => 'fa-calendar-check', 'clase' => 'text-bg-success'],
        'en_camino'     => ['corta' => 'En camino',   'badge' => 'En camino',        'icono' => 'fa-truck-fast',     'clase' => 'text-bg-primary'],
        'en_curso'      => ['corta' => 'Trabajando',  'badge' => 'Trabajando',       'icono' => 'fa-screwdriver-wrench', 'clase' => 'text-bg-primary'],
        'finalizado'    => ['corta' => 'Finalizado',  'badge' => 'Finalizado',       'icono' => 'fa-circle-check',   'clase' => 'text-bg-secondary'],
    ];
}

/** Datos de presentación de un estado (incluye "rechazado", que viene de pedidos viejos). */
function infoEstadoPedido(string $estado): array
{
    $etapas = etapasPedido();
    if (isset($etapas[$estado])) {
        return $etapas[$estado];
    }
    if ($estado === 'cancelado') {
        return ['corta' => 'Cancelado', 'badge' => 'Cancelado', 'icono' => 'fa-ban', 'clase' => 'text-bg-danger'];
    }
    if ($estado === 'rechazado') {
        return ['corta' => 'Rechazado', 'badge' => 'Rechazado', 'icono' => 'fa-circle-xmark', 'clase' => 'text-bg-danger'];
    }
    return ['corta' => $estado, 'badge' => $estado, 'icono' => 'fa-circle', 'clase' => 'text-bg-secondary'];
}

/**
 * Qué puede informar el técnico desde cada etapa (una por vez, sin saltear).
 * Devuelve null si desde ese estado el técnico no tiene nada para avanzar.
 */
function avanceTecnico(string $estado): ?array
{
    $mapa = [
        'aceptado'  => ['siguiente' => 'en_camino',  'boton' => 'Avisar que salí hacia el lugar', 'icono' => 'fa-truck-fast',         'clase' => 'btn-primary'],
        'en_camino' => ['siguiente' => 'en_curso',   'boton' => 'Avisar que empecé el trabajo',   'icono' => 'fa-screwdriver-wrench', 'clase' => 'btn-primary'],
        'en_curso'  => ['siguiente' => 'finalizado', 'boton' => 'Finalizar trabajo',              'icono' => 'fa-circle-check',       'clase' => 'btn-success'],
    ];
    return $mapa[$estado] ?? null;
}

/** Anota en el historial que el pedido pasó a una etapa. */
function registrarHistorial(PDO $conexion, int $idPedido, string $estado, ?int $idTecnico = null): void
{
    $conexion->prepare('INSERT INTO pedido_historial (id_pedido, estado, id_tecnico) VALUES (:p, :e, :t)')
             ->execute([':p' => $idPedido, ':e' => $estado, ':t' => $idTecnico]);
}

/**
 * Fecha en que cada pedido llegó a cada etapa: [id_pedido => [estado => 'Y-m-d H:i:s']].
 * Si una etapa se repite (el cliente rechazó y el pedido volvió a empezar),
 * "pendiente" conserva la primera fecha y las demás la última.
 */
function fechasEtapasPedidos(PDO $conexion, array $ids): array
{
    if (empty($ids)) {
        return [];
    }
    $ids    = array_map('intval', $ids);
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    $st     = $conexion->prepare("SELECT id_pedido, estado, fecha FROM pedido_historial WHERE id_pedido IN ($marcas) ORDER BY id_historial");
    $st->execute($ids);

    $fechas = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if ($r['estado'] === 'pendiente' && isset($fechas[$r['id_pedido']]['pendiente'])) {
            continue;
        }
        $fechas[$r['id_pedido']][$r['estado']] = $r['fecha'];
    }
    return $fechas;
}

/** Dibuja la barra de etapas de un pedido. */
function renderEtapas(string $estadoActual, array $fechas = []): void
{
    $etapas = etapasPedido();
    $claves = array_keys($etapas);
    $idx    = array_search($estadoActual, $claves, true);
    if ($idx === false) {
        return;
    }
    $terminado = $estadoActual === 'finalizado';

    echo '<ol class="etapas" aria-label="Etapas del pedido">';
    foreach ($claves as $i => $clave) {
        if ($terminado || $i < $idx) {
            $clase = 'etapa-hecha';
            $icono = 'fa-check';
        } elseif ($i === $idx) {
            $clase = 'etapa-actual';
            $icono = $etapas[$clave]['icono'];
        } else {
            $clase = '';
            $icono = '';
        }
        $fecha = ($i <= $idx && !empty($fechas[$clave])) ? date('d/m H:i', strtotime($fechas[$clave])) : '';

        echo '<li class="etapa ' . $clase . '"' . ($i === $idx ? ' aria-current="step"' : '') . '>';
        echo '<span class="etapa-punto">' . ($icono !== '' ? '<i class="fa-solid ' . $icono . '"></i>' : '') . '</span>';
        echo '<span class="etapa-nombre">' . htmlspecialchars($etapas[$clave]['corta']) . '</span>';
        echo '<span class="etapa-fecha">' . htmlspecialchars($fecha) . '</span>';
        echo '</li>';
    }
    echo '</ol>';
}

/* ------------------------------------------------------------------ */
/* Qué pedidos ve cada técnico                                         */
/* ------------------------------------------------------------------ */

/**
 * ¿Este técnico ofrece la especialidad? "Otro" sirve para cualquiera, y un
 * técnico sin especialidades cargadas (cuentas anteriores) cuenta para todas.
 */
function tecnicoOfrece(?string $especialidadesTecnico, string $especialidad): bool
{
    if ($especialidad === 'Otro' || trim((string) $especialidadesTecnico) === '') {
        return true;
    }
    return in_array($especialidad, array_map('trim', explode(',', $especialidadesTecnico)), true);
}

/**
 * Condición SQL (alias "p" para pedidos) de los pedidos abiertos que un técnico
 * puede tomar: sin técnico, pendientes, de una especialidad que ofrece y que
 * no ocultó ni fue rechazado por el cliente. Devuelve [sql, parámetros].
 */
function condicionPedidosAbiertos(PDO $conexion, int $idTecnico): array
{
    $st = $conexion->prepare('SELECT especialidades FROM solicitud WHERE id_solicitud = :id');
    $st->execute([':id' => $idTecnico]);
    $lista = array_values(array_filter(array_map('trim', explode(',', (string) $st->fetchColumn())), 'strlen'));

    $sql = 'p.estado = "pendiente" AND p.id_tecnico IS NULL
            AND NOT EXISTS (
                SELECT 1 FROM pedido_destinatarios dx
                WHERE dx.id_pedido = p.id_pedido AND dx.id_tecnico = :ab_tec AND dx.estado = "rechazado"
            )';
    $params = [':ab_tec' => $idTecnico];

    if (!empty($lista)) {
        $marcas = [];
        foreach ($lista as $i => $esp) {
            $marcas[]                = ':ab_esp' . $i;
            $params[':ab_esp' . $i]  = $esp;
        }
        $sql .= ' AND (p.especialidad = "Otro" OR p.especialidad IN (' . implode(',', $marcas) . '))';
    }

    return [$sql, $params];
}

/** Aparta a un técnico de un pedido: no lo vuelve a ver ni lo puede tomar. */
function excluirTecnicoDePedido(PDO $conexion, int $idPedido, int $idTecnico): void
{
    $conexion->prepare('
        INSERT INTO pedido_destinatarios (id_pedido, id_tecnico, estado) VALUES (:p, :t, "rechazado")
        ON DUPLICATE KEY UPDATE estado = "rechazado"
    ')->execute([':p' => $idPedido, ':t' => $idTecnico]);
}

/** Agrega el estado "cancelado" al ENUM de pedidos.estado si todavía no existe. */
function asegurarEstadoCancelado(PDO $conexion): void
{
    $col = $conexion->query("SHOW COLUMNS FROM pedidos LIKE 'estado'")->fetch(PDO::FETCH_ASSOC);
    if ($col && strpos($col['Type'], "'cancelado'") === false) {
        $conexion->exec("ALTER TABLE pedidos MODIFY estado ENUM('pendiente','por_confirmar','aceptado','en_camino','en_curso','finalizado','rechazado','cancelado') NOT NULL DEFAULT 'pendiente'");
    }
}
