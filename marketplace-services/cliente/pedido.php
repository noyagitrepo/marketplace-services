<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/ratings.php';
require_once __DIR__ . '/pedidos_datos.php';

if (empty($_SESSION['tipo']) || $_SESSION['tipo'] !== 'cliente') {
    header('Location: ' . BASE_URL . '/auth/login.php');
    exit();
}

$activo = 'pedir';

$errores = '';
$exito   = '';
$tabInicial = 'pedir'; // pestaña que se abre si la URL no trae #activos / #realizados

// Especialidades disponibles para clasificar el pedido
$especialidades = ['Electricista', 'Gasista', 'Plomero', 'Pintor', 'Cerrajero', 'Otro'];

// Horarios fijos en los que se puede agendar una visita.
$horasDisponibles = [
    '09:00', '09:30', '10:00', '10:30', '11:00', '11:30', '12:00', '12:30',
    '14:00', '14:30', '15:00', '15:30', '16:00', '16:30', '17:00', '17:30', '18:00', '18:30',
];

// Dirección registrada del cliente, para ofrecerla como "mi hogar".
$stmtCliente = $conexion->prepare('SELECT direccion FROM clientes WHERE id_cliente = :id');
$stmtCliente->execute([':id' => $_SESSION['id_cliente']]);
$direccionCliente = $stmtCliente->fetchColumn();

// Solo necesitamos las especialidades de los tecncinos
$tecnicos = $conexion->query('SELECT id_solicitud, especialidades FROM solicitud')->fetchAll(PDO::FETCH_ASSOC);

// Especialidad preseleccionada: viene del link de "Pedir otro servicio" (GET)
// o se conserva si el formulario se envió con errores (POST).
$preEspecialidad = trim($_POST['especialidad'] ?? $_GET['especialidad'] ?? '');
if (!in_array($preEspecialidad, $especialidades, true)) {
    $preEspecialidad = '';
}

// Calificar a un técnico desde la pestaña "Realizados".
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'calificar') {
    $tabInicial = 'realizados';

    $idPedidoCal = filter_var($_POST['id_pedido'] ?? '', FILTER_VALIDATE_INT);
    $puntaje     = filter_var($_POST['puntaje'] ?? '', FILTER_VALIDATE_INT);
    $comentario  = trim($_POST['comentario'] ?? '');

    if (!$idPedidoCal || $puntaje === false || $puntaje < 1 || $puntaje > 10) {
        $errores .= '<li>Elegí un puntaje entre 1 y 10</li>';
    }

    if (empty($errores)) {
        // Solo se puede calificar un pedido propio que ya esté finalizado.
        $stmt = $conexion->prepare('
            SELECT id_pedido, id_tecnico FROM pedidos
            WHERE id_pedido = :id_pedido AND id_cliente = :id_cliente AND estado = "finalizado"
        ');
        $stmt->execute([':id_pedido' => $idPedidoCal, ':id_cliente' => $_SESSION['id_cliente']]);
        $pedidoCal = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pedidoCal) {
            $errores .= '<li>Ese pedido no está disponible para calificar</li>';
        } else {
            try {
                $ins = $conexion->prepare('
                    INSERT INTO calificaciones (id_pedido, autor, puntaje, comentario)
                    VALUES (:id_pedido, "cliente", :puntaje, :comentario)
                ');
                $ins->execute([
                    ':id_pedido'  => $idPedidoCal,
                    ':puntaje'    => $puntaje,
                    ':comentario' => $comentario !== '' ? $comentario : null,
                ]);
                actualizarRatingTecnico($conexion, (int) $pedidoCal['id_tecnico']);

                flash('success', '¡Gracias por tu calificación!', 'Tu opinión ayuda a otros clientes a elegir mejor.');
                header('Location: ' . BASE_URL . '/cliente/pedido.php#realizados');
                exit();
            } catch (PDOException $e) {
                $errores .= '<li>Ya calificaste este pedido</li>';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') !== 'calificar') {

    $especialidad = trim($_POST['especialidad'] ?? '');
    $titulo       = trim($_POST['titulo'] ?? '');
    $problema     = trim($_POST['problema'] ?? '');
    $fechaVisita  = trim($_POST['fecha_visita'] ?? '');
    $horaVisita   = trim($_POST['hora_visita'] ?? '');
    $tipoDireccion = $_POST['tipo_direccion'] ?? 'hogar';
    $direccionOtra = trim($_POST['direccion_otra'] ?? '');

    if (empty($especialidad) || !in_array($especialidad, $especialidades, true)) {
        $errores .= '<li>Elegí la especialidad del problema</li>';
    }
    if (empty($titulo)) {
        $errores .= '<li>El título es obligatorio</li>';
    }
    if (empty($problema)) {
        $errores .= '<li>Contanos el problema, ese campo es obligatorio</li>';
    }
    $fechaOk = DateTime::createFromFormat('Y-m-d', $fechaVisita);
    if (
        empty($fechaVisita) || !$fechaOk || $fechaOk->format('Y-m-d') !== $fechaVisita
        || $fechaVisita < date('Y-m-d') || $fechaVisita > date('Y-m-d', strtotime('+1 year'))
    ) {
        $errores .= '<li>Elegí un día válido (desde hoy hasta dentro de un año, con año de 4 dígitos)</li>';
    }
    if (empty($horaVisita) || !in_array($horaVisita, $horasDisponibles, true)) {
        $errores .= '<li>Elegí un horario válido</li>';
    }

    // El pedido le llega a todos los técnicos que ofrecen la especialidad
    // ("Otro" le llega a todos). Tiene que haber al menos uno.
    $cantidadTecnicos = 0;
    if (in_array($especialidad, $especialidades, true)) {
        foreach ($tecnicos as $t) {
            if (tecnicoOfrece($t['especialidades'], $especialidad)) {
                $cantidadTecnicos++;
            }
        }
        if ($cantidadTecnicos === 0) {
            $errores .= '<li>Por ahora no hay técnicos disponibles para esa especialidad</li>';
        }
    }

    // Dirección: "mi hogar" usa la dirección registrada del cliente;
    // "otra" pide una dirección puntual para este pedido.
    if ($tipoDireccion === 'otra') {
        if (empty($direccionOtra)) {
            $errores .= '<li>Ingresá la dirección donde va a ir el técnico</li>';
        }
        $direccionVisita = $direccionOtra;
    } else {
        $direccionVisita = $direccionCliente;
        if (empty($direccionVisita)) {
            $errores .= '<li>No encontramos tu dirección registrada; ingresá una dirección</li>';
        }
    }

    // Las imágenes son opcionales: solo se validan las que realmente se suban.
    $imagenesValidas = [];
    if (!empty($_FILES['imagenes']) && is_array($_FILES['imagenes']['name'])) {
        $permitidos = ['jpg', 'jpeg', 'png', 'webp'];
        $cantidad   = count($_FILES['imagenes']['name']);

        for ($i = 0; $i < $cantidad; $i++) {
            if ($_FILES['imagenes']['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($_FILES['imagenes']['error'][$i] !== UPLOAD_ERR_OK) {
                $errores .= '<li>Hubo un problema al subir una de las imágenes</li>';
                continue;
            }

            $extension = strtolower(pathinfo($_FILES['imagenes']['name'][$i], PATHINFO_EXTENSION));
            if (!in_array($extension, $permitidos, true)) {
                $errores .= '<li>Las imágenes deben ser JPG, PNG o WEBP</li>';
                continue;
            }
            if ($_FILES['imagenes']['size'][$i] > 5 * 1024 * 1024) {
                $errores .= '<li>Cada imagen debe pesar como máximo 5MB</li>';
                continue;
            }

            $imagenesValidas[] = [
                'tmp_name'  => $_FILES['imagenes']['tmp_name'][$i],
                'extension' => $extension,
            ];
        }
    }

    if (empty($errores)) {
        try {
            $conexion->beginTransaction();

            // El pedido nace "pendiente", sin técnico: lo toma el primero que lo elija.
            $statement = $conexion->prepare('
                INSERT INTO pedidos (id_cliente, especialidad, titulo, problema, fecha_visita, hora_visita, direccion_visita)
                VALUES (:id_cliente, :especialidad, :titulo, :problema, :fecha, :hora, :direccion)
            ');
            $statement->execute([
                ':id_cliente'   => $_SESSION['id_cliente'],
                ':especialidad' => $especialidad,
                ':titulo'       => $titulo,
                ':problema'     => $problema,
                ':fecha'        => $fechaVisita,
                ':hora'         => $horaVisita,
                ':direccion'    => $direccionVisita,
            ]);

            $idPedido = (int) $conexion->lastInsertId();
            registrarHistorial($conexion, $idPedido, 'pendiente');

            if (!empty($imagenesValidas)) {
                $carpetaDestino = __DIR__ . '/../uploads/pedidos/';
                if (!is_dir($carpetaDestino)) {
                    mkdir($carpetaDestino, 0755, true);
                }

                $stmtImg = $conexion->prepare('
                    INSERT INTO pedido_imagenes (id_pedido, ruta) VALUES (:id_pedido, :ruta)
                ');

                foreach ($imagenesValidas as $img) {
                    $nombreArchivo = 'pedido_' . $idPedido . '_' . uniqid() . '.' . $img['extension'];
                    $rutaDestino   = $carpetaDestino . $nombreArchivo;

                    if (move_uploaded_file($img['tmp_name'], $rutaDestino)) {
                        $stmtImg->execute([
                            ':id_pedido' => $idPedido,
                            ':ruta'      => $nombreArchivo,
                        ]);
                    }
                }
            }

            // Aviso en tiempo real a los técnicos que ofrecen esta especialidad.
            foreach ($tecnicos as $t) {
                if (tecnicoOfrece($t['especialidades'], $especialidad)) {
                    crearNotificacion($conexion, 'tecnico', (int) $t['id_solicitud'], 'info', 'Nuevo pedido de ' . $especialidad,
                        '«' . $titulo . '» está disponible para que lo tomes.', BASE_URL . '/tecnico/home.php', 'Ver pedido');
                }
            }

            $conexion->commit();
            $pedidoCreado = true;

        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $errores .= '<li>No se pudo enviar el pedido, intentá de nuevo</li>';
        }

        // Aviso emergente + redirect: así al refrescar no se reenvía el formulario.
        if (!empty($pedidoCreado)) {
            flash('success', '¡Pedido enviado!', 'Tu pedido «' . $titulo . '» les llegó a ' . $cantidadTecnicos
                . ($cantidadTecnicos === 1 ? ' técnico' : ' técnicos') . ' de ' . $especialidad
                . '. El primero que lo tome te va a avisar y vos decidís si lo aceptás o lo rechazás.');
            header('Location: ' . BASE_URL . '/cliente/pedido.php#activos');
            exit();
        }
    }
}

// Datos de las pestañas "Pedidos activos" y "Realizados".
[$misPedidos, $fechasEtapas, $pedidosFinalizados] = cargarPedidosCliente($conexion, (int) $_SESSION['id_cliente']);

$stmtRating = $conexion->prepare('SELECT rating_promedio, rating_cantidad FROM clientes WHERE id_cliente = :id');
$stmtRating->execute([':id' => $_SESSION['id_cliente']]);
$miRating = $stmtRating->fetch(PDO::FETCH_ASSOC);

$htmlActivos    = htmlParcialPedidos('_activos.php', compact('misPedidos', 'fechasEtapas'));
$htmlRealizados = htmlParcialPedidos('_realizados.php', compact('pedidosFinalizados'));

include __DIR__ . '/views/pedido.view.php';
