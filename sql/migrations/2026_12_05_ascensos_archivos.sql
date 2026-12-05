-- Migración: adjuntos de ascenso y control de intentos de login
-- Fecha: 2026-12-05
-- Aplicar solo si la base ya existe: mysql -u root servibarrio < este_archivo.sql

CREATE TABLE IF NOT EXISTS `ascensos_archivos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ascenso_id` int(11) NOT NULL,
  `nombre_original` varchar(160) NOT NULL,
  `ruta` varchar(255) NOT NULL,
  `mime` varchar(100) NOT NULL,
  `tamano` int(11) NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ascenso_id` (`ascenso_id`),
  CONSTRAINT `ascensos_archivos_ibfk_1` FOREIGN KEY (`ascenso_id`) REFERENCES `ascensos` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `intentos_login` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `exito` tinyint(1) NOT NULL DEFAULT 0,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `email_creado` (`email`,`creado_en`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
