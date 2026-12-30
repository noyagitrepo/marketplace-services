<?php
require_once __DIR__ . '/../includes/db.php';
redirigirSiLogueado();

$errores = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $accion = $_POST['accion'] ?? '';

    if ($accion === 'cambiar_password_cliente') {

        $correo         = filter_var(strtolower(trim($_POST['email_cliente'] ?? '')), FILTER_SANITIZE_EMAIL);
        $dni            = trim($_POST['dni_cliente'] ?? '');

        $passwordNueva  = $_POST['password_nueva_cliente'] ?? '';
        $passwordNueva2 = $_POST['password_nueva2_cliente'] ?? '';

        if (
            empty($correo) || empty($dni) || empty($passwordNueva) || empty($passwordNueva2)
        ) {
            $errores .= '<li>Complete todos los campos</li>';
        }

        if (!empty($dni) && (!ctype_digit($dni) || strlen($dni) > 8)) {
            $errores .= '<li>El DNI debe ser numérico y tener como máximo 8 dígitos</li>';
        }

        if ($passwordNueva !== $passwordNueva2) {
            $errores .= '<li>Las nuevas contraseñas no coinciden</li>';
        }

        if (empty($errores)) {

            // Ya no pedimos la contraseña actual: identificamos al cliente solo con correo + DNI
            $statement = $conexion->prepare('
                SELECT * FROM clientes
                WHERE correo = :correo AND DNI = :dni
                LIMIT 1
            ');

            $statement->execute([
                ':correo' => $correo,
                ':dni'    => $dni
            ]);

            $cliente = $statement->fetch(PDO::FETCH_ASSOC);

            if ($cliente) {

                $passwordNuevaHash = hash('sha512', $passwordNueva);

                $update = $conexion->prepare('
                    UPDATE clientes
                    SET contraseña = :password
                    WHERE id_cliente = :id_cliente
                ');

                $ok = $update->execute([
                    ':password'   => $passwordNuevaHash,
                    ':id_cliente' => $cliente['id_cliente']
                ]);

                if ($ok) {
                    header('Location: ' . BASE_URL . '/auth/login.php?password_changed=1');
                    exit();
                } else {
                    $errores .= '<li>No se pudo actualizar la contraseña</li>';
                }

            } else {
                $errores .= '<li>Los datos ingresados no son correctos</li>';
            }
        }
    }
}

include __DIR__ . '/views/password_use.view.php';