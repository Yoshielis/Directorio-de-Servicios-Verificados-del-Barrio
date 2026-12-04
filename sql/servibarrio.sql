-- Esquema y datos demo de ServiBarrio.
-- Compatible con MySQL 8.0+ y MariaDB 10.4+.
--
-- El script es idempotente: elimina las tablas si ya existen y las vuelve
-- a crear. Las tablas se crean en orden de dependencias y las claves
-- foráneas se declaran dentro de cada CREATE TABLE.
--
-- Importar en un contenedor (la base debe existir). Sustituye CLAVE:
--   podman exec -i <contenedor> mariadb -u root -p'CLAVE' servibarrio < sql/servibarrio.sql
--   podman exec -i <contenedor> mysql  -u root -p'CLAVE' servibarrio < sql/servibarrio.sql
--
-- Crear la base antes de importar si hace falta:
--   podman exec -i <contenedor> mariadb -u root -p'CLAVE' -e \
--     "CREATE DATABASE IF NOT EXISTS servibarrio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `resenas`;
DROP TABLE IF EXISTS `reclamos`;
DROP TABLE IF EXISTS `movimientos_pago`;
DROP TABLE IF EXISTS `ordenes_pago`;
DROP TABLE IF EXISTS `portafolio`;
DROP TABLE IF EXISTS `ascensos`;
DROP TABLE IF EXISTS `cambios_contacto`;
DROP TABLE IF EXISTS `auditoria_cuenta`;
DROP TABLE IF EXISTS `api_tokens`;
DROP TABLE IF EXISTS `metodos_pago`;
DROP TABLE IF EXISTS `solicitudes`;
DROP TABLE IF EXISTS `servicios`;
DROP TABLE IF EXISTS `profesionales`;
DROP TABLE IF EXISTS `categorias`;
DROP TABLE IF EXISTS `usuarios`;

SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;

-- --------------------------------------------------------
-- usuarios
-- --------------------------------------------------------
CREATE TABLE `usuarios` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `telefono` VARCHAR(25) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `rol` ENUM('vecino','profesional','admin') NOT NULL DEFAULT 'vecino',
  `nivel` TINYINT NOT NULL DEFAULT 0,
  `email_confirmado` TINYINT NOT NULL DEFAULT 0,
  `token_confirmacion` CHAR(64) DEFAULT NULL,
  `acepta_terminos_en` DATETIME DEFAULT NULL,
  `mayor_de_edad` TINYINT NOT NULL DEFAULT 0,
  `activo` TINYINT NOT NULL DEFAULT 1,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_rol` (`rol`),
  KEY `idx_activo` (`activo`),
  KEY `idx_token` (`token_confirmacion`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- categorias
-- --------------------------------------------------------
CREATE TABLE `categorias` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(80) NOT NULL,
  `activa` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- profesionales
-- --------------------------------------------------------
CREATE TABLE `profesionales` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `categoria_id` INT NOT NULL,
  `zona` VARCHAR(120) NOT NULL,
  `descripcion` TEXT NOT NULL,
  `anios_experiencia` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `nivel` TINYINT NOT NULL DEFAULT 0,
  `nivel_actualizado_en` DATE DEFAULT NULL,
  `acepta_solicitudes` TINYINT NOT NULL DEFAULT 1,
  `estado` ENUM('publicado','suspendido','retirado') NOT NULL DEFAULT 'publicado',
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`),
  KEY `idx_prof_categoria` (`categoria_id`),
  KEY `idx_prof_zona` (`zona`),
  CONSTRAINT `profesionales_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `profesionales_ibfk_2` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- servicios
-- --------------------------------------------------------
CREATE TABLE `servicios` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `profesional_id` INT NOT NULL,
  `titulo` VARCHAR(120) NOT NULL,
  `descripcion` TEXT DEFAULT NULL,
  `precio` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `activo` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `profesional_id` (`profesional_id`),
  CONSTRAINT `servicios_ibfk_1` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- solicitudes
-- --------------------------------------------------------
CREATE TABLE `solicitudes` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `profesional_id` INT NOT NULL,
  `descripcion` TEXT NOT NULL,
  `metodo_pago` ENUM('efectivo','tarjeta','yappy','transferencia') NOT NULL DEFAULT 'efectivo',
  `monto_acordado` DECIMAL(10,2) DEFAULT NULL,
  `direccion` VARCHAR(255) DEFAULT NULL,
  `fecha_servicio` DATE DEFAULT NULL,
  `estado` ENUM('pendiente','aceptada','completada','cancelada') NOT NULL DEFAULT 'pendiente',
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `profesional_id` (`profesional_id`),
  KEY `idx_sol_estado` (`estado`),
  CONSTRAINT `solicitudes_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE,
  CONSTRAINT `solicitudes_ibfk_2` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- api_tokens
-- --------------------------------------------------------
CREATE TABLE `api_tokens` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expira_en` DATETIME NOT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `api_tokens_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- auditoria_cuenta
-- --------------------------------------------------------
CREATE TABLE `auditoria_cuenta` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `accion` VARCHAR(60) NOT NULL,
  `detalle` VARCHAR(255) DEFAULT NULL,
  `ip` VARCHAR(45) DEFAULT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `auditoria_cuenta_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- cambios_contacto
-- --------------------------------------------------------
CREATE TABLE `cambios_contacto` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `campo` ENUM('email','telefono') NOT NULL,
  `valor_nuevo` VARCHAR(150) NOT NULL,
  `codigo_hash` CHAR(64) NOT NULL,
  `expira_en` DATETIME NOT NULL,
  `usado` TINYINT NOT NULL DEFAULT 0,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `cambios_contacto_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- ascensos
-- --------------------------------------------------------
CREATE TABLE `ascensos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `profesional_id` INT NOT NULL,
  `nivel_solicitado` TINYINT NOT NULL,
  `justificacion` TEXT NOT NULL,
  `estado` ENUM('pendiente','aprobado','rechazado') NOT NULL DEFAULT 'pendiente',
  `revisado_por` INT DEFAULT NULL,
  `revisado_en` DATETIME DEFAULT NULL,
  `nota_admin` VARCHAR(255) DEFAULT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `profesional_id` (`profesional_id`),
  KEY `revisado_por` (`revisado_por`),
  CONSTRAINT `ascensos_ibfk_1` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ascensos_ibfk_2` FOREIGN KEY (`revisado_por`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- portafolio
-- --------------------------------------------------------
CREATE TABLE `portafolio` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `profesional_id` INT NOT NULL,
  `titulo` VARCHAR(120) NOT NULL,
  `descripcion` TEXT DEFAULT NULL,
  `imagen` VARCHAR(255) DEFAULT NULL,
  `texto_alt` VARCHAR(160) NOT NULL,
  `solicitud_id` INT DEFAULT NULL,
  `visible` TINYINT NOT NULL DEFAULT 1,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `profesional_id` (`profesional_id`),
  KEY `solicitud_id` (`solicitud_id`),
  CONSTRAINT `portafolio_ibfk_1` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE,
  CONSTRAINT `portafolio_ibfk_2` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- ordenes_pago
-- --------------------------------------------------------
CREATE TABLE `ordenes_pago` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `solicitud_id` INT NOT NULL,
  `referencia` CHAR(12) NOT NULL,
  `monto` DECIMAL(10,2) NOT NULL,
  `comision` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `moneda` CHAR(3) NOT NULL DEFAULT 'USD',
  `metodo` ENUM('efectivo','tarjeta','yappy','transferencia') NOT NULL,
  `estado` ENUM('pendiente','retenido','liberado','reembolsado','cancelado') NOT NULL DEFAULT 'pendiente',
  `pasarela` VARCHAR(30) DEFAULT NULL,
  `pasarela_id` VARCHAR(120) DEFAULT NULL,
  `retenido_en` DATETIME DEFAULT NULL,
  `liberado_en` DATETIME DEFAULT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `referencia` (`referencia`),
  KEY `solicitud_id` (`solicitud_id`),
  CONSTRAINT `ordenes_pago_ibfk_1` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- movimientos_pago
-- --------------------------------------------------------
CREATE TABLE `movimientos_pago` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `orden_id` INT NOT NULL,
  `tipo` ENUM('cargo','retencion','liberacion','reembolso','comision') NOT NULL,
  `monto` DECIMAL(10,2) NOT NULL,
  `nota` VARCHAR(255) DEFAULT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `orden_id` (`orden_id`),
  CONSTRAINT `movimientos_pago_ibfk_1` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_pago` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- metodos_pago
-- --------------------------------------------------------
CREATE TABLE `metodos_pago` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `tipo` ENUM('efectivo','tarjeta','yappy','transferencia') NOT NULL,
  `etiqueta` VARCHAR(60) DEFAULT NULL,
  `ultimos4` CHAR(4) DEFAULT NULL,
  `predeterminado` TINYINT NOT NULL DEFAULT 0,
  `activo` TINYINT NOT NULL DEFAULT 1,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `metodos_pago_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- reclamos
-- --------------------------------------------------------
CREATE TABLE `reclamos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `orden_id` INT NOT NULL,
  `usuario_id` INT NOT NULL,
  `motivo` TEXT NOT NULL,
  `estado` ENUM('abierto','en_revision','resuelto','rechazado') NOT NULL DEFAULT 'abierto',
  `resolucion` TEXT DEFAULT NULL,
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `fk_reclamos_orden` (`orden_id`),
  CONSTRAINT `fk_reclamos_orden` FOREIGN KEY (`orden_id`) REFERENCES `ordenes_pago` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reclamos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- resenas
-- --------------------------------------------------------
CREATE TABLE `resenas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `solicitud_id` INT NOT NULL,
  `profesional_id` INT NOT NULL,
  `calificacion` TINYINT NOT NULL,
  `comentario` TEXT DEFAULT NULL,
  `estado` ENUM('pendiente','publicada','oculta') NOT NULL DEFAULT 'pendiente',
  `creado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `imagen` VARCHAR(500) DEFAULT NULL,
  `texto_alt` VARCHAR(160) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `solicitud_id` (`solicitud_id`),
  KEY `idx_res_prof` (`profesional_id`,`estado`),
  CONSTRAINT `resenas_ibfk_1` FOREIGN KEY (`solicitud_id`) REFERENCES `solicitudes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `resenas_ibfk_2` FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Datos demo
-- --------------------------------------------------------

INSERT INTO `categorias` (`id`, `nombre`, `activa`) VALUES
(1, 'Electricidad', 1),
(2, 'Plomería', 1),
(3, 'Carpintería', 1),
(4, 'Pintura', 1),
(5, 'Aires acondicionados', 1),
(6, 'Clases particulares', 1),
(7, 'Jardinería', 1),
(8, 'Mudanzas', 1);

INSERT INTO `usuarios` (`id`, `nombre`, `email`, `telefono`, `password_hash`, `rol`, `nivel`, `email_confirmado`, `token_confirmacion`, `acepta_terminos_en`, `mayor_de_edad`, `activo`, `creado_en`) VALUES
(1, 'Josephine Martínez', 'vecina@demo.pa', '6000-1111', '$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW', 'vecino', 0, 1, NULL, '2026-11-29 19:34:39', 1, 1, '2026-11-29 19:34:39'),
(2, 'Carlos Beitia', 'tecnico@demo.pa', '6000-2222', '$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW', 'profesional', 0, 1, NULL, '2026-11-29 19:34:39', 1, 1, '2026-11-29 19:34:39'),
(3, 'Ana Ríos', 'estudiante@demo.pa', '6000-3333', '$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW', 'profesional', 0, 1, NULL, '2026-11-29 19:34:39', 1, 1, '2026-11-29 19:34:39'),
(4, 'Admin ServiBarrio', 'admin@demo.pa', '6000-0000', '$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW', 'admin', 0, 1, NULL, '2026-11-29 19:34:39', 1, 1, '2026-11-29 19:34:39'),
(5, 'Josephine', 'josemartsaa@gmail.com', '62325281', '$2y$10$iYvRk32OSBvL0BX/lSS0Fe.vWwAxViE2nHW0wfoEiEW2fzl/0J6..', 'vecino', 0, 1, 'b6421fc218ef29234b3932c060d9903f4def0db8fed10c9d06d21d46bcffdc6b', '2026-11-29 20:24:28', 1, 1, '2026-11-29 20:24:28');

INSERT INTO `profesionales` (`id`, `usuario_id`, `categoria_id`, `zona`, `descripcion`, `anios_experiencia`, `nivel`, `nivel_actualizado_en`, `acepta_solicitudes`, `estado`, `creado_en`) VALUES
(1, 2, 1, 'Arraiján, Veracruz y Burunga', 'Instalaciones eléctricas residenciales, tableros y tomacorrientes. Trabajo con material propio y garantía escrita de 30 días.', 12, 3, NULL, 1, 'publicado', '2026-11-29 19:34:39'),
(2, 3, 6, 'Ciudad de Panamá, vía virtual', 'Clases de matemáticas y programación básica para secundaria y universidad. Estudiante de Ingeniería de Sistemas, cuarto año.', 2, 2, NULL, 1, 'publicado', '2026-11-29 19:34:39');

INSERT INTO `servicios` (`id`, `profesional_id`, `titulo`, `descripcion`, `precio`, `activo`) VALUES
(1, 1, 'Instalación de tomacorrientes', 'Incluye hasta 4 puntos, cableado y prueba de carga.', 45.00, 1),
(2, 1, 'Revisión de tablero eléctrico', 'Diagnóstico, ajuste de breakers y reporte.', 35.00, 1),
(3, 2, 'Clase de matemáticas (1 hora)', 'Álgebra, funciones y preparación de exámenes.', 15.00, 1);

INSERT INTO `solicitudes` (`id`, `usuario_id`, `profesional_id`, `descripcion`, `metodo_pago`, `monto_acordado`, `estado`, `creado_en`) VALUES
(1, 1, 1, 'Necesito instalar dos tomacorrientes en la sala y uno en el cuarto principal.', 'tarjeta', 45.00, 'aceptada', '2026-11-29 19:34:39');

INSERT INTO `ordenes_pago` (`id`, `solicitud_id`, `referencia`, `monto`, `comision`, `moneda`, `metodo`, `estado`, `pasarela`, `pasarela_id`, `retenido_en`, `liberado_en`, `creado_en`) VALUES
(1, 1, 'AB12CD34EF56', 45.00, 2.25, 'USD', 'tarjeta', 'retenido', NULL, NULL, '2026-11-29 19:34:39', NULL, '2026-11-29 19:34:39');

INSERT INTO `movimientos_pago` (`id`, `orden_id`, `tipo`, `monto`, `nota`, `creado_en`) VALUES
(1, 1, 'cargo', 45.00, 'Orden creada', '2026-11-29 19:34:39'),
(2, 1, 'retencion', 45.00, 'Pago aprobado en modo prueba', '2026-11-29 19:34:39');

INSERT INTO `auditoria_cuenta` (`id`, `usuario_id`, `accion`, `detalle`, `ip`, `creado_en`) VALUES
(1, 5, 'inicio_sesion', NULL, '::1', '2026-11-29 20:29:49'),
(2, 5, 'inicio_sesion', NULL, '::1', '2026-11-30 19:46:06'),
(3, 4, 'inicio_sesion', NULL, '::1', '2026-11-30 22:15:40'),
(4, 4, 'inicio_sesion', NULL, '::1', '2026-11-30 22:16:07'),
(5, 1, 'inicio_sesion', NULL, '::1', '2026-11-30 23:24:15');
