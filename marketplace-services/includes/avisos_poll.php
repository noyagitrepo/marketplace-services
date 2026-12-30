<?php
/**
 * Consulta en tiempo real: devuelve en JSON los avisos nuevos del usuario actual.
 * La llama el script del footer cada pocos segundos.
 */
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['tipo'])) {
    echo json_encode(['logueado' => false, 'avisos' => []]);
    exit();
}

// Liberamos la sesión enseguida para no frenar otras páginas abiertas del mismo usuario.
session_write_close();

$avisos = recolectarAvisos($conexion, false);

echo json_encode(['logueado' => true, 'avisos' => $avisos], JSON_UNESCAPED_UNICODE);
