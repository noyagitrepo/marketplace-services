<?php
/**
 * Refresco en vivo de las pestañas del cliente: devuelve en JSON el HTML de
 * "Pedidos activos" y "Realizados" (con un hash para detectar cambios).
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/pedidos_datos.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'cliente') {
    echo json_encode(['logueado' => false]);
    exit();
}

$idCliente = (int) $_SESSION['id_cliente'];
session_write_close(); // no bloquear otras páginas abiertas del mismo usuario

[$misPedidos, $fechasEtapas, $pedidosFinalizados] = cargarPedidosCliente($conexion, $idCliente);

$htmlActivos     = htmlParcialPedidos('_activos.php', compact('misPedidos', 'fechasEtapas'));
$htmlRealizados  = htmlParcialPedidos('_realizados.php', compact('pedidosFinalizados'));

echo json_encode([
    'logueado'   => true,
    'activos'    => ['html' => $htmlActivos,    'count' => count($misPedidos),         'hash' => md5($htmlActivos)],
    'realizados' => ['html' => $htmlRealizados, 'count' => count($pedidosFinalizados), 'hash' => md5($htmlRealizados)],
], JSON_UNESCAPED_UNICODE);
