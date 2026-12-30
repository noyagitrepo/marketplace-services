<?php
require_once __DIR__ . '/../includes/db.php';
redirigirSiLogueado();

// Si venimos de un redirect por error, el mensaje quedó guardado en sesión.
// Lo tomamos para mostrarlo y lo borramos para que no reaparezca en el próximo refresh.
$errores = '';
if (!empty($_SESSION['login_error'])) {
    $errores = '<li>' . htmlspecialchars($_SESSION['login_error']) . '</li>';
    unset($_SESSION['login_error']);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $correo   = filter_var(strtolower(trim($_POST['email'] ?? '')), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $tipo     = $_POST['tipo_usuario'] ?? 'cliente'; // 'cliente' o 'tecnico'

    if (empty($correo) || empty($password)) {
        $_SESSION['login_error'] = 'Por favor ingrese todos los datos.';
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit();
    }

    try {
        $passwordHash = hash('sha512', $password);

        if ($tipo === 'tecnico') {
            $statement = $conexion->prepare('
                SELECT * FROM solicitud
                WHERE correo = :correo AND contraseña = :password
                LIMIT 1
            ');
        } else {
            $statement = $conexion->prepare('
                SELECT * FROM clientes
                WHERE correo = :correo AND contraseña = :password
                LIMIT 1
            ');
        }

        $statement->execute([
            ':correo'   => $correo,
            ':password' => $passwordHash
        ]);

        $usuario = $statement->fetch(PDO::FETCH_ASSOC);

        if ($usuario) {
            if ($tipo === 'tecnico') {
                $_SESSION['id_tecnico'] = $usuario['id_solicitud']; // ajustar nombre de columna si es distinto
                $_SESSION['nombre']     = $usuario['nombre'];
                $_SESSION['tipo']       = 'tecnico';
                header('Location: ' . BASE_URL . '/tecnico/home.php');
            } else {
                $_SESSION['id_cliente'] = $usuario['id_cliente'];
                $_SESSION['nombre']     = $usuario['nombre'];
                $_SESSION['tipo']       = 'cliente';
                header('Location: ' . BASE_URL . '/cliente/home.php');
            }
            exit();
        } else {
            $_SESSION['login_error'] = 'Correo o contraseña incorrectos.';
            header('Location: ' . BASE_URL . '/auth/login.php');
            exit();
        }

    } catch (PDOException $e) {
        $_SESSION['login_error'] = 'Error al validar los datos.';
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit();
    }
}

include __DIR__ . '/views/auth.view.php';
