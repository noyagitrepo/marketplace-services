-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 15-10-2026 a las 02:06:33
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `marketplace`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `calificaciones`
--

CREATE TABLE `calificaciones` (
  `id_calificacion` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `autor` enum('cliente','tecnico') NOT NULL,
  `puntaje` tinyint(3) UNSIGNED NOT NULL,
  `comentario` text DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Volcado de datos para la tabla `calificaciones`
--

INSERT INTO `calificaciones` (`id_calificacion`, `id_pedido`, `autor`, `puntaje`, `comentario`, `fecha`) VALUES
(1, 1, 'cliente', 10, 'Muy prolijo y puntual, solucionó el problema enseguida.', '2026-10-08 12:10:00'),
(2, 1, 'tecnico', 9, 'Cliente amable, la casa estaba lista para trabajar.', '2026-10-08 12:20:00'),
(3, 3, 'cliente', 9, 'Rápida y muy profesional, explicó todo lo que hizo.', '2026-10-09 13:30:00'),
(4, 3, 'tecnico', 10, NULL, '2026-10-09 13:40:00'),
(5, 5, 'cliente', 8, 'Buen trabajo, llegó un poco tarde.', '2026-10-10 15:45:00'),
(6, 5, 'tecnico', 8, 'Todo bien.', '2026-10-10 15:50:00'),
(7, 7, 'cliente', 10, 'Quedó impecable, dejó todo limpio.', '2026-10-11 16:00:00'),
(8, 7, 'tecnico', 10, 'Excelente clienta, muy ordenada.', '2026-10-11 16:10:00'),
(9, 9, 'cliente', 7, 'Resolvió el cambio, pero tardó más de lo previsto.', '2026-10-12 19:30:00'),
(10, 9, 'tecnico', 9, 'Muy buena comunicación.', '2026-10-12 19:40:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id_cliente` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `apellido` varchar(255) NOT NULL,
  `contraseña` varchar(255) NOT NULL,
  `correo` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `DNI` int(9) NOT NULL,
  `direccion` varchar(255) NOT NULL,
  `rating_promedio` decimal(3,1) DEFAULT NULL,
  `rating_cantidad` int(11) NOT NULL DEFAULT 0,
  `foto` varchar(255) DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL,
  `sobre_mi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id_cliente`, `nombre`, `apellido`, `contraseña`, `correo`, `telefono`, `DNI`, `direccion`, `rating_promedio`, `rating_cantidad`, `foto`, `banner`, `sobre_mi`) VALUES
(1, 'Sofía', 'Ramírez', '76e9c189176e55a8792b367c55e320a20fd12478178523b554dabe4696a8dedefe0a1c0c54287990d9ca4d4cb2f83101522bad8fcae0879bc65354200ac0c78a', 'sofia.ramirez@example.com', '1155501001', 40111001, 'Av. Hipólito Yrigoyen 3200, Lanús', '9.0', 1, NULL, NULL, NULL),
(2, 'Martín', 'Gómez', '76e9c189176e55a8792b367c55e320a20fd12478178523b554dabe4696a8dedefe0a1c0c54287990d9ca4d4cb2f83101522bad8fcae0879bc65354200ac0c78a', 'martin.gomez@example.com', '1155501002', 40111002, 'Valentín Alsina 1450, Lanús', '10.0', 1, NULL, NULL, NULL),
(3, 'Lucía', 'Fernández', '76e9c189176e55a8792b367c55e320a20fd12478178523b554dabe4696a8dedefe0a1c0c54287990d9ca4d4cb2f83101522bad8fcae0879bc65354200ac0c78a', 'lucia.fernandez@example.com', '1155501003', 40111003, 'Italia 780, Avellaneda', '10.0', 1, NULL, NULL, NULL),
(4, 'Diego', 'Herrera', '76e9c189176e55a8792b367c55e320a20fd12478178523b554dabe4696a8dedefe0a1c0c54287990d9ca4d4cb2f83101522bad8fcae0879bc65354200ac0c78a', 'diego.herrera@example.com', '1155501004', 40111004, 'Laprida 2210, Lomas de Zamora', '9.0', 1, NULL, NULL, NULL),
(5, 'Camila', 'Torres', '76e9c189176e55a8792b367c55e320a20fd12478178523b554dabe4696a8dedefe0a1c0c54287990d9ca4d4cb2f83101522bad8fcae0879bc65354200ac0c78a', 'camila.torres@example.com', '1155501005', 40111005, 'Mitre 950, Banfield', '8.0', 1, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `id_pedido` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_tecnico` int(11) DEFAULT NULL,
  `especialidad` varchar(100) NOT NULL,
  `fecha_visita` date DEFAULT NULL,
  `hora_visita` time DEFAULT NULL,
  `direccion_visita` varchar(255) DEFAULT NULL,
  `titulo` varchar(150) NOT NULL,
  `problema` text NOT NULL,
  `estado` enum('pendiente','por_confirmar','aceptado','en_camino','en_curso','finalizado','rechazado','cancelado') NOT NULL DEFAULT 'pendiente',
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `aviso_cliente` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`id_pedido`, `id_cliente`, `id_tecnico`, `especialidad`, `fecha_visita`, `hora_visita`, `direccion_visita`, `titulo`, `problema`, `estado`, `fecha_creacion`, `aviso_cliente`) VALUES
(1, 1, 1, 'Electricista', '2026-10-08', '10:00:00', 'Av. Hipólito Yrigoyen 3200, Lanús', 'Se corta la luz en la cocina', 'Salta la térmica cada vez que enciendo el horno eléctrico.', 'finalizado', '2026-10-05 09:15:00', 0),
(2, 2, 1, 'Electricista', '2026-10-20', '15:00:00', 'Valentín Alsina 1450, Lanús', 'Instalar tres tomacorrientes', 'Necesito sumar tres tomas en el living para el escritorio.', 'aceptado', '2026-10-12 18:30:00', 0),
(3, 3, 2, 'Gasista', '2026-10-09', '11:30:00', 'Italia 780, Avellaneda', 'Pérdida de gas en la cocina', 'Se siente olor a gas cerca de la hornalla, ya cerré la llave de paso.', 'finalizado', '2026-10-06 08:40:00', 0),
(4, 4, 2, 'Gasista', '2026-10-22', '09:00:00', 'Laprida 2210, Lomas de Zamora', 'Instalar calefón nuevo', 'Compré un calefón y necesito que lo conecten y verifiquen la ventilación.', 'por_confirmar', '2026-10-13 20:10:00', 0),
(5, 5, 3, 'Plomero', '2026-10-10', '14:00:00', 'Mitre 950, Banfield', 'Canilla del baño pierde agua', 'La canilla gotea todo el día y ya cambié la gomería sin éxito.', 'finalizado', '2026-10-07 12:20:00', 0),
(6, 1, 3, 'Plomero', '2026-10-15', '16:30:00', 'Av. Hipólito Yrigoyen 3200, Lanús', 'Destapar cañería de la cocina', 'La pileta de la cocina desagota muy lento y hay mal olor.', 'en_camino', '2026-10-11 10:05:00', 0),
(7, 2, 4, 'Pintor', '2026-10-11', '09:30:00', 'Valentín Alsina 1450, Lanús', 'Pintar dormitorio', 'Quiero pintar las paredes del dormitorio de color gris claro, unos 14 m².', 'finalizado', '2026-10-04 17:00:00', 0),
(8, 3, 4, 'Pintor', '2026-10-14', '13:00:00', 'Italia 780, Avellaneda', 'Retocar humedad en el techo', 'Hay una mancha de humedad en el techo del baño que hay que tratar y pintar.', 'en_curso', '2026-10-10 19:45:00', 0),
(9, 4, 5, 'Cerrajero', '2026-10-12', '18:00:00', 'Laprida 2210, Lomas de Zamora', 'Cambiar cerradura de la puerta', 'Me mudé y quiero cambiar el bombín de la puerta de entrada.', 'finalizado', '2026-10-08 11:30:00', 0),
(10, 5, 5, 'Cerrajero', '2026-10-21', '10:30:00', 'Mitre 950, Banfield', 'Puerta del balcón trabada', 'La cerradura de la puerta del balcón no gira y la llave quedó dura.', 'aceptado', '2026-10-13 09:50:00', 0);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedido_destinatarios`
--

CREATE TABLE `pedido_destinatarios` (
  `id_pedido` int(11) NOT NULL,
  `id_tecnico` int(11) NOT NULL,
  `estado` enum('pendiente','rechazado') NOT NULL DEFAULT 'pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedido_historial`
--

CREATE TABLE `pedido_historial` (
  `id_historial` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `estado` varchar(20) NOT NULL,
  `id_tecnico` int(11) DEFAULT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pedido_historial`
--

INSERT INTO `pedido_historial` (`id_historial`, `id_pedido`, `estado`, `id_tecnico`, `fecha`) VALUES
(1, 1, 'pendiente', NULL, '2026-10-05 09:15:00'),
(2, 1, 'por_confirmar', 1, '2026-10-05 09:35:00'),
(3, 1, 'aceptado', 1, '2026-10-05 09:55:00'),
(4, 1, 'en_camino', 1, '2026-10-05 10:15:00'),
(5, 1, 'en_curso', 1, '2026-10-05 10:35:00'),
(6, 1, 'finalizado', 1, '2026-10-05 10:55:00'),
(7, 2, 'pendiente', NULL, '2026-10-12 18:30:00'),
(8, 2, 'por_confirmar', 1, '2026-10-12 18:50:00'),
(9, 2, 'aceptado', 1, '2026-10-12 19:10:00'),
(10, 3, 'pendiente', NULL, '2026-10-06 08:40:00'),
(11, 3, 'por_confirmar', 2, '2026-10-06 09:00:00'),
(12, 3, 'aceptado', 2, '2026-10-06 09:20:00'),
(13, 3, 'en_camino', 2, '2026-10-06 09:40:00'),
(14, 3, 'en_curso', 2, '2026-10-06 10:00:00'),
(15, 3, 'finalizado', 2, '2026-10-06 10:20:00'),
(16, 4, 'pendiente', NULL, '2026-10-13 20:10:00'),
(17, 4, 'por_confirmar', 2, '2026-10-13 20:30:00'),
(18, 5, 'pendiente', NULL, '2026-10-07 12:20:00'),
(19, 5, 'por_confirmar', 3, '2026-10-07 12:40:00'),
(20, 5, 'aceptado', 3, '2026-10-07 13:00:00'),
(21, 5, 'en_camino', 3, '2026-10-07 13:20:00'),
(22, 5, 'en_curso', 3, '2026-10-07 13:40:00'),
(23, 5, 'finalizado', 3, '2026-10-07 14:00:00'),
(24, 6, 'pendiente', NULL, '2026-10-11 10:05:00'),
(25, 6, 'por_confirmar', 3, '2026-10-11 10:25:00'),
(26, 6, 'aceptado', 3, '2026-10-11 10:45:00'),
(27, 6, 'en_camino', 3, '2026-10-11 11:05:00'),
(28, 7, 'pendiente', NULL, '2026-10-04 17:00:00'),
(29, 7, 'por_confirmar', 4, '2026-10-04 17:20:00'),
(30, 7, 'aceptado', 4, '2026-10-04 17:40:00'),
(31, 7, 'en_camino', 4, '2026-10-04 18:00:00'),
(32, 7, 'en_curso', 4, '2026-10-04 18:20:00'),
(33, 7, 'finalizado', 4, '2026-10-04 18:40:00'),
(34, 8, 'pendiente', NULL, '2026-10-10 19:45:00'),
(35, 8, 'por_confirmar', 4, '2026-10-10 20:05:00'),
(36, 8, 'aceptado', 4, '2026-10-10 20:25:00'),
(37, 8, 'en_camino', 4, '2026-10-10 20:45:00'),
(38, 8, 'en_curso', 4, '2026-10-10 21:05:00'),
(39, 9, 'pendiente', NULL, '2026-10-08 11:30:00'),
(40, 9, 'por_confirmar', 5, '2026-10-08 11:50:00'),
(41, 9, 'aceptado', 5, '2026-10-08 12:10:00'),
(42, 9, 'en_camino', 5, '2026-10-08 12:30:00'),
(43, 9, 'en_curso', 5, '2026-10-08 12:50:00'),
(44, 9, 'finalizado', 5, '2026-10-08 13:10:00'),
(45, 10, 'pendiente', NULL, '2026-10-13 09:50:00'),
(46, 10, 'por_confirmar', 5, '2026-10-13 10:10:00'),
(47, 10, 'aceptado', 5, '2026-10-13 10:30:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedido_imagenes`
--

CREATE TABLE `pedido_imagenes` (
  `id_imagen` int(11) NOT NULL,
  `id_pedido` int(11) NOT NULL,
  `ruta` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `pedido_imagenes`
--


-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitud`
--

CREATE TABLE `solicitud` (
  `id_solicitud` int(11) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `apellido` varchar(255) NOT NULL,
  `DNI` int(9) NOT NULL,
  `zonas_trabajo` varchar(255) NOT NULL,
  `especialidades` varchar(255) DEFAULT NULL,
  `correo` varchar(150) NOT NULL,
  `contraseña` varchar(255) NOT NULL,
  `cv` varchar(255) NOT NULL,
  `foto_carnet` varchar(255) DEFAULT NULL,
  `rating_promedio` decimal(3,1) DEFAULT NULL,
  `rating_cantidad` int(11) NOT NULL DEFAULT 0,
  `fecha_nacimiento` date DEFAULT NULL,
  `educacion` varchar(255) DEFAULT NULL,
  `sobre_mi` text DEFAULT NULL,
  `banner` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `solicitud`
--

INSERT INTO `solicitud` (`id_solicitud`, `nombre`, `apellido`, `DNI`, `zonas_trabajo`, `especialidades`, `correo`, `contraseña`, `cv`, `foto_carnet`, `rating_promedio`, `rating_cantidad`, `fecha_nacimiento`, `educacion`, `sobre_mi`, `banner`) VALUES
(1, 'Carlos', 'Méndez', 30111001, 'Lanús, Avellaneda, Lomas de Zamora', 'Electricista', 'carlos.mendez@example.com', '54dfc9cfcc0f876c880aaf159bf68b4111b7936e16724a11425cd1d97b685c19a2430aef83e3fbd002d699cbc1b133b7f787acc265b967f92c1b324fbc90d8a0', '', NULL, '10.0', 1, NULL, NULL, NULL, NULL),
(2, 'Ana', 'Pereyra', 30111002, 'Lanús, Banfield, Lomas de Zamora', 'Gasista', 'ana.pereyra@example.com', '54dfc9cfcc0f876c880aaf159bf68b4111b7936e16724a11425cd1d97b685c19a2430aef83e3fbd002d699cbc1b133b7f787acc265b967f92c1b324fbc90d8a0', '', NULL, '9.0', 1, NULL, NULL, NULL, NULL),
(3, 'Jorge', 'Suárez', 30111003, 'Avellaneda, Lanús, Quilmes', 'Plomero', 'jorge.suarez@example.com', '54dfc9cfcc0f876c880aaf159bf68b4111b7936e16724a11425cd1d97b685c19a2430aef83e3fbd002d699cbc1b133b7f787acc265b967f92c1b324fbc90d8a0', '', NULL, '8.0', 1, NULL, NULL, NULL, NULL),
(4, 'Marcela', 'Díaz', 30111004, 'Lomas de Zamora, Banfield, Temperley', 'Pintor', 'marcela.diaz@example.com', '54dfc9cfcc0f876c880aaf159bf68b4111b7936e16724a11425cd1d97b685c19a2430aef83e3fbd002d699cbc1b133b7f787acc265b967f92c1b324fbc90d8a0', '', NULL, '10.0', 1, NULL, NULL, NULL, NULL),
(5, 'Ricardo', 'Molina', 30111005, 'Lanús, Avellaneda, Quilmes', 'Cerrajero', 'ricardo.molina@example.com', '54dfc9cfcc0f876c880aaf159bf68b4111b7936e16724a11425cd1d97b685c19a2430aef83e3fbd002d699cbc1b133b7f787acc265b967f92c1b324fbc90d8a0', '', NULL, '7.0', 1, NULL, NULL, NULL, NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `calificaciones`
--
ALTER TABLE `calificaciones`
  ADD PRIMARY KEY (`id_calificacion`),
  ADD UNIQUE KEY `uq_pedido_autor` (`id_pedido`,`autor`);

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `DNI` (`DNI`);

--
-- Indices de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id_pedido`),
  ADD KEY `fk_pedidos_cliente` (`id_cliente`),
  ADD KEY `fk_pedidos_tecnico` (`id_tecnico`);

--
-- Indices de la tabla `pedido_destinatarios`
--
ALTER TABLE `pedido_destinatarios`
  ADD PRIMARY KEY (`id_pedido`,`id_tecnico`),
  ADD KEY `fk_dest_tecnico` (`id_tecnico`);

--
-- Indices de la tabla `pedido_historial`
--
ALTER TABLE `pedido_historial`
  ADD PRIMARY KEY (`id_historial`),
  ADD KEY `fk_historial_pedido` (`id_pedido`);

--
-- Indices de la tabla `pedido_imagenes`
--
ALTER TABLE `pedido_imagenes`
  ADD PRIMARY KEY (`id_imagen`),
  ADD KEY `fk_imagenes_pedido` (`id_pedido`);

--
-- Indices de la tabla `solicitud`
--
ALTER TABLE `solicitud`
  ADD PRIMARY KEY (`id_solicitud`),
  ADD UNIQUE KEY `DNI` (`DNI`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `calificaciones`
--
ALTER TABLE `calificaciones`
  MODIFY `id_calificacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id_pedido` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `pedido_historial`
--
ALTER TABLE `pedido_historial`
  MODIFY `id_historial` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT de la tabla `pedido_imagenes`
--
ALTER TABLE `pedido_imagenes`
  MODIFY `id_imagen` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `solicitud`
--
ALTER TABLE `solicitud`
  MODIFY `id_solicitud` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `calificaciones`
--
ALTER TABLE `calificaciones`
  ADD CONSTRAINT `fk_calificaciones_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `fk_pedidos_cliente` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pedidos_tecnico` FOREIGN KEY (`id_tecnico`) REFERENCES `solicitud` (`id_solicitud`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pedido_destinatarios`
--
ALTER TABLE `pedido_destinatarios`
  ADD CONSTRAINT `fk_dest_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_dest_tecnico` FOREIGN KEY (`id_tecnico`) REFERENCES `solicitud` (`id_solicitud`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pedido_historial`
--
ALTER TABLE `pedido_historial`
  ADD CONSTRAINT `fk_historial_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`) ON DELETE CASCADE;

--
-- Filtros para la tabla `pedido_imagenes`
--
ALTER TABLE `pedido_imagenes`
  ADD CONSTRAINT `fk_imagenes_pedido` FOREIGN KEY (`id_pedido`) REFERENCES `pedidos` (`id_pedido`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;


-- Notificaciones en tiempo real (también se crea sola al conectar)
CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id_notificacion` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `tipo_usuario` enum('cliente','tecnico') NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `tipo` varchar(10) NOT NULL DEFAULT 'info',
  `titulo` varchar(150) NOT NULL,
  `mensaje` text NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `boton` varchar(40) DEFAULT NULL,
  `leida` tinyint(1) NOT NULL DEFAULT 0,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  KEY `idx_destino` (`tipo_usuario`,`id_usuario`,`leida`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
