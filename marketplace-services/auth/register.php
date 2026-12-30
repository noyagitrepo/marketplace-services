<?php
require_once __DIR__ . '/../includes/db.php';
redirigirSiLogueado();

$errores = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $accion = $_POST['accion'] ?? '';

    if ($accion === 'registro_cliente') {

        $nombre    = trim($_POST['nombre_cliente'] ?? '');
        $apellido  = trim($_POST['apellido_cliente'] ?? '');
        $correo    = filter_var(strtolower(trim($_POST['email_cliente'] ?? '')), FILTER_SANITIZE_EMAIL);
        $dni       = trim($_POST['dni_cliente'] ?? '');
        $direccion = trim($_POST['direccion_cliente'] ?? '');
        $telefono  = trim($_POST['telefono_cliente'] ?? ''); // opcional
        $password  = $_POST['password_cliente'] ?? '';
        $password2 = $_POST['password2_cliente'] ?? '';

        if (
            empty($nombre) || empty($apellido) || empty($correo) ||
            empty($dni) || empty($direccion) ||
            empty($password) || empty($password2)
        ) {
            $errores .= '<li>Complete todos los campos</li>';
        }

        if ($password !== $password2) {
            $errores .= '<li>Las contraseñas no coinciden</li>';
        }

        if (!empty($dni) && (!ctype_digit($dni) || strlen($dni) > 8)) {
            $errores .= '<li>El DNI debe ser numérico y tener como máximo 8 dígitos</li>';
        }

        if ($telefono !== '' && !preg_match('/^[0-9 +()\-]{6,20}$/', $telefono)) {
            $errores .= '<li>El teléfono solo puede tener números, espacios, +, ( ) y guiones (entre 6 y 20 caracteres). Ej: 11 6877 0912</li>';
        }

        if (empty($errores)) {

            try {
                $passwordHash = hash('sha512', $password);

                $statement = $conexion->prepare('
                    INSERT INTO clientes
                        (nombre, apellido, contraseña, correo, telefono, DNI, direccion)
                    VALUES
                        (:nombre, :apellido, :password, :correo, :telefono, :dni, :direccion)
                ');
                $ok = $statement->execute([
                    ':nombre'          => $nombre,
                    ':apellido'        => $apellido,
                    ':password'        => $passwordHash,
                    ':correo'          => $correo,
                    ':telefono'        => $telefono !== '' ? $telefono : null,
                    ':dni'             => $dni,
                    ':direccion'       => $direccion
                ]);

                if ($ok) {
                    header('Location: ' . BASE_URL . '/auth/login.php?registered=1');
                    exit();
                } else {
                    $errores .= '<li>No se pudo registrar el usuario</li>';
                }

            } catch (PDOException $e) {
                die("ERROR SQL: " . $e->getMessage());
            }
        }
    }

    if ($accion === 'registro_tecnico') {

        $nombre     = trim($_POST['nombre'] ?? '');
        $apellido   = trim($_POST['apellido'] ?? '');
        $dni        = trim($_POST['dni'] ?? '');
        $correo     = filter_var(strtolower(trim($_POST['email'] ?? '')), FILTER_SANITIZE_EMAIL);
        $password   = $_POST['password'] ?? '';

        // Zonas de trabajo: solo se permiten partidos de la Zona Sur del
        // Gran Buenos Aires, elegidos por checkbox (uno o más).
        $zonasPermitidas = [
            'Avellaneda', 'Lanús', 'Lomas de Zamora', 'Quilmes',
            'Almirante Brown', 'Berazategui', 'Florencio Varela',
            'Esteban Echeverría', 'Ezeiza', 'San Vicente', 'Presidente Perón',
        ];
        $zonasSeleccionadas = $_POST['zonas'] ?? [];
        if (!is_array($zonasSeleccionadas)) {
            $zonasSeleccionadas = [];
        }
        $zonasSeleccionadas = array_values(array_intersect($zonasPermitidas, $zonasSeleccionadas));
        $zonasTrabajo       = implode(', ', $zonasSeleccionadas);

        // Especialidades: uno o más oficios (checkbox).
        $especialidadesPermitidas = ['Electricista', 'Gasista', 'Plomero', 'Pintor', 'Cerrajero'];
        $espSeleccionadas = $_POST['especialidades'] ?? [];
        if (!is_array($espSeleccionadas)) {
            $espSeleccionadas = [];
        }
        $espSeleccionadas = array_values(array_intersect($especialidadesPermitidas, $espSeleccionadas));
        $especialidadesTrabajo = implode(', ', $espSeleccionadas);

        if (
            empty($nombre) || empty($apellido) || empty($dni) ||
            empty($zonasSeleccionadas) || empty($espSeleccionadas) || empty($correo) || empty($password)
        ) {
            $errores .= '<li>Complete todos los campos, incluyendo al menos una zona de trabajo y una especialidad</li>';
        }

        if (empty($_FILES['archivo']) || $_FILES['archivo']['error'] !== UPLOAD_ERR_OK) {
            $errores .= '<li>Debe adjuntar su CV</li>';
        }

        if (empty($_FILES['foto_carnet']) || $_FILES['foto_carnet']['error'] !== UPLOAD_ERR_OK) {
            $errores .= '<li>Debe adjuntar su foto carnet 4x4</li>';
        }

        if (!empty($dni) && (!ctype_digit($dni) || strlen($dni) > 8)) {
            $errores .= '<li>El DNI debe ser numérico y tener como máximo 8 dígitos</li>';
        }

        $extension = '';
        if (empty($errores)) {
            $permitidos = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];
            $extension  = strtolower(pathinfo($_FILES['archivo']['name'], PATHINFO_EXTENSION));

            if (!in_array($extension, $permitidos)) {
                $errores .= '<li>El CV debe ser PDF, DOC, DOCX, JPG o PNG</li>';
            } elseif ($_FILES['archivo']['size'] > 5 * 1024 * 1024) {
                $errores .= '<li>El CV no debe superar los 5MB</li>';
            }
        }

        $extensionCarnet = '';
        if (empty($errores)) {
            $permitidosCarnet = ['jpg', 'jpeg', 'png'];
            $extensionCarnet  = strtolower(pathinfo($_FILES['foto_carnet']['name'], PATHINFO_EXTENSION));

            if (!in_array($extensionCarnet, $permitidosCarnet)) {
                $errores .= '<li>La foto carnet debe ser JPG o PNG</li>';
            } elseif ($_FILES['foto_carnet']['size'] > 3 * 1024 * 1024) {
                $errores .= '<li>La foto carnet no debe superar los 3MB</li>';
            }
        }

        if (empty($errores)) {

            try {
                // Armamos un nombre de archivo legible: prefijo_apellido_dni
                // (sin espacios, tildes ni caracteres raros, para que sea un nombre de archivo válido)
                $apellidoLimpio = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $apellido);
                $apellidoLimpio = preg_replace('/[^A-Za-z0-9]+/', '', $apellidoLimpio);
                $apellidoLimpio = strtolower($apellidoLimpio);

                $dniLimpio = preg_replace('/[^0-9]+/', '', $dni);

                if (empty($apellidoLimpio)) {
                    $apellidoLimpio = 'tecnico';
                }
                if (empty($dniLimpio)) {
                    $dniLimpio = 'sindni';
                }

                // --- CV ---
                $carpetaCv = __DIR__ . '/../uploads/cv/';
                if (!is_dir($carpetaCv)) {
                    mkdir($carpetaCv, 0755, true);
                }

                $nombreBaseCv = 'cv_' . $apellidoLimpio . '_' . $dniLimpio;
                $nombreCv     = $nombreBaseCv . '.' . $extension;
                $rutaCv       = $carpetaCv . $nombreCv;

                $contador = 1;
                while (file_exists($rutaCv)) {
                    $nombreCv = $nombreBaseCv . '_' . $contador . '.' . $extension;
                    $rutaCv   = $carpetaCv . $nombreCv;
                    $contador++;
                }

                if (!move_uploaded_file($_FILES['archivo']['tmp_name'], $rutaCv)) {
                    throw new Exception('No se pudo guardar el CV adjunto');
                }

                // --- Foto carnet 4x4 ---
                $carpetaCarnet = __DIR__ . '/../uploads/carnet/';
                if (!is_dir($carpetaCarnet)) {
                    mkdir($carpetaCarnet, 0755, true);
                }

                $nombreBaseCarnet = 'carnet_' . $apellidoLimpio . '_' . $dniLimpio;
                $nombreCarnet     = $nombreBaseCarnet . '.' . $extensionCarnet;
                $rutaCarnet       = $carpetaCarnet . $nombreCarnet;

                $contador = 1;
                while (file_exists($rutaCarnet)) {
                    $nombreCarnet = $nombreBaseCarnet . '_' . $contador . '.' . $extensionCarnet;
                    $rutaCarnet   = $carpetaCarnet . $nombreCarnet;
                    $contador++;
                }

                if (!move_uploaded_file($_FILES['foto_carnet']['tmp_name'], $rutaCarnet)) {
                    throw new Exception('No se pudo guardar la foto carnet');
                }

                $passwordHash = hash('sha512', $password);

                $statement = $conexion->prepare('
                    INSERT INTO solicitud
                        (nombre, apellido, DNI, zonas_trabajo, especialidades, correo, contraseña, cv, foto_carnet)
                    VALUES
                        (:nombre, :apellido, :dni, :zonas_trabajo, :especialidades, :correo, :password, :cv, :foto_carnet)
                ');

                $ok = $statement->execute([
                    ':nombre'        => $nombre,
                    ':apellido'      => $apellido,
                    ':dni'           => $dni,
                    ':zonas_trabajo' => $zonasTrabajo,
                    ':especialidades' => $especialidadesTrabajo,
                    ':correo'        => $correo,
                    ':password'      => $passwordHash,
                    ':cv'            => $nombreCv,
                    ':foto_carnet'   => $nombreCarnet,
                ]);

                if ($ok) {
                    header('Location: ' . BASE_URL . '/auth/login.php?registered=1');
                    exit();
                } else {
                    $errores .= '<li>No se pudo registrar la solicitud</li>';
                }

            } catch (Exception $e) {
                $errores .= '<li>Error al procesar la solicitud: ' . htmlspecialchars($e->getMessage()) . '</li>';
            }
        }
    }
}

// Zonas de trabajo disponibles (Zona Sur GBA), usadas también en la vista.
$zonasSur = [
    'Avellaneda', 'Lanús', 'Lomas de Zamora', 'Quilmes',
    'Almirante Brown', 'Berazategui', 'Florencio Varela',
    'Esteban Echeverría', 'Ezeiza', 'San Vicente', 'Presidente Perón',
];

// Especialidades disponibles para los técnicos, usadas también en la vista.
$especialidadesTec = ['Electricista', 'Gasista', 'Plomero', 'Pintor', 'Cerrajero'];

include __DIR__ . '/views/auth.view.php';