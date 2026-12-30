<?php
require_once __DIR__ . '/../includes/db.php';
redirigirSiLogueado();

$errores = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $accion = $_POST['accion'] ?? '';

    if ($accion === 'cambiar_password_tecnico') {

        $nombre         = trim($_POST['nombre_tecnico'] ?? '');
        $dni            = trim($_POST['dni_tecnico'] ?? '');
        $passwordNueva  = $_POST['password_nueva_tecnico'] ?? '';
        $passwordNueva2 = $_POST['password_nueva2_tecnico'] ?? '';

        if (
            empty($nombre) || empty($dni) ||
            empty($passwordNueva) || empty($passwordNueva2)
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

            // Identificamos al técnico por nombre + DNI (sin pedir contraseña actual,
            // ya que este es el flujo de "olvidé mi contraseña")
            $statement = $conexion->prepare('
                SELECT * FROM solicitud
                WHERE nombre = :nombre AND DNI = :dni
                LIMIT 1
            ');

            $statement->execute([
                ':nombre' => $nombre,
                ':dni'    => $dni
            ]);

            $tecnico = $statement->fetch(PDO::FETCH_ASSOC);

            if ($tecnico) {

                $passwordNuevaHash = hash('sha512', $passwordNueva);

                $update = $conexion->prepare('
                    UPDATE solicitud
                    SET contraseña = :password
                    WHERE id_solicitud = :id_solicitud
                ');

                $ok = $update->execute([
                    ':password'     => $passwordNuevaHash,
                    ':id_solicitud' => $tecnico['id_solicitud']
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

include __DIR__ . '/views/password_tec.view.php';