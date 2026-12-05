-- Permite imágenes opcionales en reseñas.
-- El portafolio ya tenía `imagen` y `texto_alt`; no requiere cambios.
ALTER TABLE `resenas`
  ADD COLUMN `imagen` VARCHAR(500) DEFAULT NULL,
  ADD COLUMN `texto_alt` VARCHAR(160) DEFAULT NULL;
