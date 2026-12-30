<?php
// Los pedidos realizados ahora son una pestaña de cliente/pedido.php.
require_once __DIR__ . '/../includes/config.php';
header('Location: ' . BASE_URL . '/cliente/pedido.php#realizados');
exit();
