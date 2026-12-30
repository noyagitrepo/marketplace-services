<?php
require_once __DIR__ . '/includes/config.php';

if (empty($_SESSION['tipo'])) {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

if ($_SESSION['tipo'] === 'tecnico') {
    header('Location: ' . BASE_URL . '/tecnico/home.php');
} else {
    header('Location: ' . BASE_URL . '/cliente/home.php');
}
exit();
