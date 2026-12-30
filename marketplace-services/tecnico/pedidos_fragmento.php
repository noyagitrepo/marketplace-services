<?php
/**
 * Refresco en vivo de las listas del técnico: devuelve en JSON el HTML de
 * "Pedidos disponibles" (?vista=disponibles) o de "Mis trabajos" (?vista=trabajos),
 * con un hash para detectar cambios.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/pedidos_datos.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'tecnico') {
    echo json_encode(['logueado' => false]);
    exit();
}

$idTecnico = (int) $_SESSION['id_tecnico'];
$vista     = $_GET['vista'] ?? '';
asegurarColumnasCliente($conexion); // antes de soltar la sesión (guarda una marca en ella)
session_write_close(); // no bloquear otras páginas abiertas del mismo usuario

if ($vista === 'disponibles') {
    [$pedidosPendientes, $imagenesPorPedido] = cargarPedidosDisponibles($conexion, $idTecnico);
    $html  = htmlParcialTecnico('_disponibles.php', compact('pedidosPendientes', 'imagenesPorPedido'));
    $count = count($pedidosPendientes);
} elseif ($vista === 'trabajos') {
    [$trabajosPorConfirmar, $trabajosEnCurso, $fechasEtapas, $trabajosFinalizados] = cargarTrabajosTecnico($conexion, $idTecnico);
    $html  = htmlParcialTecnico('_trabajos.php', compact('trabajosPorConfirmar', 'trabajosEnCurso', 'fechasEtapas', 'trabajosFinalizados'));
    $count = count($trabajosPorConfirmar) + count($trabajosEnCurso);
} else {
    http_response_code(400);
    echo json_encode(['logueado' => true, 'error' => 'vista inválida']);
    exit();
}

echo json_encode([
    'logueado' => true,
    'html'     => $html,
    'count'    => $count,
    'hash'     => md5($html),
    'cuentas'  => contarPedidosTecnico($conexion, $idTecnico), // contadores de las dos pestañas
], JSON_UNESCAPED_UNICODE);
