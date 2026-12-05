-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-12-2026 a las 05:41:54
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `servibarrio`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `api_tokens`
--

CREATE TABLE `api_tokens` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expira_en` datetime NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ascensos`
--

CREATE TABLE `ascensos` (
  `id` int(11) NOT NULL,
  `profesional_id` int(11) NOT NULL,
  `nivel_solicitado` tinyint(4) NOT NULL,
  `justificacion` text NOT NULL,
  `estado` enum('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
  `revisado_por` int(11) DEFAULT NULL,
  `revisado_en` datetime DEFAULT NULL,
  `nota_admin` varchar(255) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ascensos_archivos`
--

CREATE TABLE `ascensos_archivos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ascenso_id` int(11) NOT NULL,
  `nombre_original` varchar(160) NOT NULL,
  `ruta` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `tamano` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ascenso_id` (`ascenso_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `intentos_login`
--

CREATE TABLE `intentos_login` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `exito` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `email_creado` (`email`,`creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `auditoria_cuenta`
--

CREATE TABLE `auditoria_cuenta` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `accion` varchar(60) NOT NULL,
  `detalle` varchar(255) DEFAULT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `auditoria_cuenta`
--

INSERT INTO `auditoria_cuenta` (`id`, `usuario_id`, `accion`, `detalle`, `ip`, `creado_en`) VALUES
(1, 5, 'inicio_sesion', NULL, '::1', '2026-11-29 20:29:49'),
(2, 5, 'inicio_sesion', NULL, '::1', '2026-11-30 19:46:06'),
(3, 4, 'inicio_sesion', NULL, '::1', '2026-11-30 22:15:40'),
(4, 4, 'inicio_sesion', NULL, '::1', '2026-11-30 22:16:07'),
(5, 1, 'inicio_sesion', NULL, '::1', '2026-11-30 23:24:15');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cambios_contacto`
--

CREATE TABLE `cambios_contacto` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `campo` enum('email','telefono') NOT NULL,
  `valor_nuevo` varchar(150) NOT NULL,
  `codigo_hash` char(64) NOT NULL,
  `expira_en` datetime NOT NULL,
  `usado` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias`
--

CREATE TABLE `categorias` (
  `id` int(11) NOT NULL,
  `nombre` varchar(80) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `categorias`
--

INSERT INTO `categorias` (`id`, `nombre`, `activa`) VALUES
(1, 'Electricidad', 1),
(2, 'Plomería', 1),
(3, 'Carpintería', 1),
(4, 'Pintura', 1),
(5, 'Aires acondicionados', 1),
(6, 'Clases particulares', 1),
(7, 'Jardinería', 1),
(8, 'Mudanzas', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `metodos_pago`
--

CREATE TABLE `metodos_pago` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `tipo` enum('efectivo','tarjeta','yappy','transferencia') NOT NULL,
  `etiqueta` varchar(60) DEFAULT NULL,
  `ultimos4` char(4) DEFAULT NULL,
  `predeterminado` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_pago`
--

CREATE TABLE `movimientos_pago` (
  `id` int(11) NOT NULL,
  `orden_id` int(11) NOT NULL,
  `tipo` enum('cargo','retencion','liberacion','reembolso','comision') NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `nota` varchar(255) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `movimientos_pago`
--

INSERT INTO `movimientos_pago` (`id`, `orden_id`, `tipo`, `monto`, `nota`, `creado_en`) VALUES
(1, 1, 'cargo', 45.00, 'Orden creada', '2026-11-29 19:34:39'),
(2, 1, 'retencion', 45.00, 'Pago aprobado en modo prueba', '2026-11-29 19:34:39');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ordenes_pago`
--

CREATE TABLE `ordenes_pago` (
  `id` int(11) NOT NULL,
  `solicitud_id` int(11) NOT NULL,
  `referencia` char(12) NOT NULL,
  `monto` decimal(10,2) NOT NULL,
  `comision` decimal(10,2) NOT NULL DEFAULT 0.00,
  `moneda` char(3) NOT NULL DEFAULT 'USD',
  `metodo` enum('efectivo','tarjeta','yappy','transferencia') NOT NULL,
  `estado` enum('pendiente','retenido','liberado','reembolsado','cancelado') NOT NULL DEFAULT 'pendiente',
  `pasarela` varchar(30) DEFAULT NULL,
  `pasarela_id` varchar(120) DEFAULT NULL,
  `retenido_en` datetime DEFAULT NULL,
  `liberado_en` datetime DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ordenes_pago`
--

INSERT INTO `ordenes_pago` (`id`, `solicitud_id`, `referencia`, `monto`, `comision`, `moneda`, `metodo`, `estado`, `pasarela`, `pasarela_id`, `retenido_en`, `liberado_en`, `creado_en`) VALUES
(1, 1, 'AB12CD34EF56', 45.00, 2.25, 'USD', 'tarjeta', 'retenido', NULL, NULL, '2026-11-29 19:34:39', NULL, '2026-11-29 19:34:39');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `portafolio`
--

CREATE TABLE `portafolio` (
  `id` int(11) NOT NULL,
  `profesional_id` int(11) NOT NULL,
  `titulo` varchar(120) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `texto_alt` varchar(160) NOT NULL,
  `solicitud_id` int(11) DEFAULT NULL,
  `visible` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `profesionales`
--

CREATE TABLE `profesionales` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `categoria_id` int(11) NOT NULL,
  `zona` varchar(120) NOT NULL,
  `descripcion` text NOT NULL,
  `anios_experiencia` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `nivel` tinyint(4) NOT NULL DEFAULT 0,
  `nivel_actualizado_en` date DEFAULT NULL,
  `acepta_solicitudes` tinyint(1) NOT NULL DEFAULT 1,
  `estado` enum('publicado','suspendido','retirado') NOT NULL DEFAULT 'publicado',
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ;

--
-- Volcado de datos para la tabla `profesionales`
--

INSERT INTO `profesionales` (`id`, `usuario_id`, `categoria_id`, `zona`, `descripcion`, `anios_experiencia`, `nivel`, `nivel_actualizado_en`, `acepta_solicitudes`, `estado`, `creado_en`) VALUES
(1, 2, 1, 'Arraiján, Veracruz y Burunga', 'Instalaciones eléctricas residenciales, tableros y tomacorrientes. Trabajo con material propio y garantía escrita de 30 días.', 12, 3, NULL, 1, 'publicado', '2026-11-29 19:34:39'),
(2, 3, 6, 'Ciudad de Panamá, vía virtual', 'Clases de matemáticas y programación básica para secundaria y universidad. Estudiante de Ingeniería de Sistemas, cuarto año.', 2, 2, NULL, 1, 'publicado', '2026-11-29 19:34:39');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reclamos`
--

CREATE TABLE `reclamos` (
  `id` int(11) NOT NULL,
  `orden_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `motivo` text NOT NULL,
  `estado` enum('abierto','en_revision','resuelto','rechazado') NOT NULL DEFAULT 'abierto',
  `resolucion` text DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `resenas`
--

CREATE TABLE `resenas` (
  `id` int(11) NOT NULL,
  `solicitud_id` int(11) NOT NULL,
  `profesional_id` int(11) NOT NULL,
  `calificacion` tinyint(4) NOT NULL,
  `comentario` text DEFAULT NULL,
  `estado` enum('pendiente','publicada','oculta') NOT NULL DEFAULT 'pendiente',
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `imagen` varchar(500) DEFAULT NULL,
  `texto_alt` varchar(160) DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `servicios`
--

CREATE TABLE `servicios` (
  `id` int(11) NOT NULL,
  `profesional_id` int(11) NOT NULL,
  `titulo` varchar(120) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `precio` decimal(10,2) NOT NULL DEFAULT 0.00,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `servicios`
--

INSERT INTO `servicios` (`id`, `profesional_id`, `titulo`, `descripcion`, `precio`, `activo`) VALUES
(1, 1, 'Instalación de tomacorrientes', 'Incluye hasta 4 puntos, cableado y prueba de carga.', 45.00, 1),
(2, 1, 'Revisión de tablero eléctrico', 'Diagnóstico, ajuste de breakers y reporte.', 35.00, 1),
(3, 2, 'Clase de matemáticas (1 hora)', 'Álgebra, funciones y preparación de exámenes.', 15.00, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes`
--

CREATE TABLE `solicitudes` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `profesional_id` int(11) NOT NULL,
  `descripcion` text NOT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `fecha_servicio` date DEFAULT NULL,
  `metodo_pago` enum('efectivo','tarjeta','yappy','transferencia') NOT NULL DEFAULT 'efectivo',
  `monto_acordado` decimal(10,2) DEFAULT NULL,
  `estado` enum('pendiente','aceptada','rechazada','completada','cancelada') NOT NULL DEFAULT 'pendiente',
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `solicitudes`
--

INSERT INTO `solicitudes` (`id`, `usuario_id`, `profesional_id`, `descripcion`, `metodo_pago`, `monto_acordado`, `estado`, `creado_en`) VALUES
(1, 1, 1, 'Necesito instalar dos tomacorrientes en la sala y uno en el cuarto principal.', 'tarjeta', 45.00, 'aceptada', '2026-11-29 19:34:39');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `nombre` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telefono` varchar(25) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('vecino','profesional','admin') NOT NULL DEFAULT 'vecino',
  `nivel` tinyint(1) NOT NULL DEFAULT 0,
  `email_confirmado` tinyint(1) NOT NULL DEFAULT 0,
  `token_confirmacion` char(64) DEFAULT NULL,
  `acepta_terminos_en` datetime DEFAULT NULL,
  `mayor_de_edad` tinyint(1) NOT NULL DEFAULT 0,
  `activo` tinyint(1) NOT NULL DEFAULT 1,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `telefono`, `password_hash`, `rol`, `nivel`, `email_confirmado`, `token_confirmacion`, `acepta_terminos_en`, `mayor_de_edad`, `activo`, `creado_en`) VALUES
(1, 'Josephine Martínez', 'vecina@demo.pa', '6000-1111', '$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW', 'vecino', 0, 1, NULL, '2026-11-29 19:34:39', 1, 1, '2026-11-29 19:34:39'),
(2, 'Carlos Beitia', 'tecnico@demo.pa', '6000-2222', '$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW', 'profesional', 0, 1, NULL, '2026-11-29 19:34:39', 1, 1, '2026-11-29 19:34:39'),
(3, 'Ana Ríos', 'estudiante@demo.pa', '6000-3333', '$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW', 'profesional', 0, 1, NULL, '2026-11-29 19:34:39', 1, 1, '2026-11-29 19:34:39'),
(4, 'Admin ServiBarrio', 'admin@demo.pa', '6000-0000', '$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW', 'admin', 0, 1, NULL, '2026-11-29 19:34:39', 1, 1, '2026-11-29 19:34:39'),
(5, 'Josephine', 'josemartsaa@gmail.com', '62325281', '$2y$10$iYvRk32OSBvL0BX/lSS0Fe.vWwAxViE2nHW0wfoEiEW2fzl/0J6..', 'vecino', 0, 1, 'b6421fc218ef29234b3932c060d9903f4def0db8fed10c9d06d21d46bcffdc6b', '2026-11-29 20:24:28', 1, 1, '2026-11-29 20:24:28');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `api_tokens`
--
ALTER TABLE `api_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token_hash` (`token_hash`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `ascensos`
--
ALTER TABLE `ascensos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `profesional_id` (`profesional_id`),
  ADD KEY `revisado_por` (`revisado_por`);

--
-- Llave foranea de los adjuntos (se agrega cuando ascensos ya tiene PK)
--
ALTER TABLE `ascensos_archivos`
  ADD CONSTRAINT `ascensos_archivos_ibfk_1` FOREIGN KEY (`ascenso_id`) REFERENCES `ascensos` (`id`) ON DELETE CASCADE;

--
-- Indices de la tabla `auditoria_cuenta`
--
ALTER TABLE `auditoria_cuenta`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `cambios_contacto`
--
ALTER TABLE `cambios_contacto`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `categorias`
--
ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nombre` (`nombre`);

--
-- Indices de la tabla `metodos_pago`
--
ALTER TABLE `metodos_pago`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `movimientos_pago`
--
ALTER TABLE `movimientos_pago`
  ADD PRIMARY KEY (`id`),
  ADD KEY `orden_id` (`orden_id`);

--
-- Indices de la tabla `ordenes_pago`
--
ALTER TABLE `ordenes_pago`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `referencia` (`referencia`),
  ADD KEY `solicitud_id` (`solicitud_id`);

--
-- Indices de la tabla `portafolio`
--
ALTER TABLE `portafolio`
  ADD PRIMARY KEY (`id`),
  ADD KEY `profesional_id` (`profesional_id`),
  ADD KEY `solicitud_id` (`solicitud_id`);

--
-- Indices de la tabla `profesionales`
--
ALTER TABLE `profesionales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario_id` (`usuario_id`),
  ADD KEY `idx_prof_categoria` (`categoria_id`),
  ADD KEY `idx_prof_zona` (`zona`);

--
-- Indices de la tabla `reclamos`
--
ALTER TABLE `reclamos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `fk_reclamos_orden` (`orden_id`);

--
-- Indices de la tabla `resenas`
--
ALTER TABLE `resenas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `solicitud_id` (`solicitud_id`),
  ADD KEY `idx_res_prof` (`profesional_id`,`estado`);

--
-- Indices de la tabla `servicios`
--
ALTER TABLE `servicios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `profesional_id` (`profesional_id`);

--
-- Indices de la tabla `solicitudes`
--
ALTER TABLE `solicitudes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usuario_id` (`usuario_id`),
  ADD KEY `profesional_id` (`profesional_id`),
  ADD KEY `idx_sol_estado` (`estado`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_rol` (`rol`),
  ADD KEY `idx_activo` (`activo`),
  ADD KEY `idx_token` (`token_confirmacion`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `api_tokens`
--
ALTER TABLE `api_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ascensos`
--
ALTER TABLE `ascensos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `auditoria_cuenta`
--
ALTER TABLE `auditoria_cuenta`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT de la tabla `cambios_contacto`
--
ALTER TABLE `cambios_contacto`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `categorias`
--
ALTER TABLE `categorias`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT de la tabla `metodos_pago`
--
ALTER TABLE `metodos_pago`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `movimientos_pago`
--
ALTER TABLE `movimientos_pago`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `ordenes_pago`
--
ALTER TABLE `ordenes_pago`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `portafolio`
--
ALTER TABLE `portafolio`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `profesionales`
--
ALTER TABLE `profesionales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reclamos`
--
ALTER TABLE `reclamos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `resenas`
--
ALTER TABLE `resenas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `servicios`
--
ALTER TABLE `servicios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `solicitudes`
--
ALTER TABLE `solicitudes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `api_tokens`
--
ALTER TABLE `api_tokens`
  ADD CONSTRAINT `api_tokens_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ascensos`
--
ALTER TABLE `ascensos`
  ADD CONSTRAINT `ascensos_ibfk_1` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ascensos_ibfk_2` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `auditoria_cuenta`
--
ALTER TABLE `auditoria_cuenta`
  ADD CONSTRAINT `auditoria_cuenta_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `cambios_contacto`
--
ALTER TABLE `cambios_contacto`
  ADD CONSTRAINT `cambios_contacto_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `metodos_pago`
--
ALTER TABLE `metodos_pago`
  ADD CONSTRAINT `metodos_pago_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `movimientos_pago`
--
ALTER TABLE `movimientos_pago`
  ADD CONSTRAINT `movimientos_pago_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_pago` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `ordenes_pago`
--
ALTER TABLE `ordenes_pago`
  ADD CONSTRAINT `ordenes_pago_ibfk_1` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `portafolio`
--
ALTER TABLE `portafolio`
  ADD CONSTRAINT `portafolio_ibfk_1` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `portafolio_ibfk_2` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`) ON DELETE SET NULL;

--
-- Filtros para la tabla `profesionales`
--
ALTER TABLE `profesionales`
  ADD CONSTRAINT `profesionales_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `profesionales_ibfk_2` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`);

--
-- Filtros para la tabla `reclamos`
--
ALTER TABLE `reclamos`
  ADD CONSTRAINT `fk_reclamos_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_pago` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reclamos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `resenas`
--
ALTER TABLE `resenas`
  ADD CONSTRAINT `resenas_ibfk_1` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `resenas_ibfk_2` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `servicios`
--
ALTER TABLE `servicios`
  ADD CONSTRAINT `servicios_ibfk_1` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `solicitudes`
--
ALTER TABLE `solicitudes`
  ADD CONSTRAINT `solicitudes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `solicitudes_ibfk_2` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
