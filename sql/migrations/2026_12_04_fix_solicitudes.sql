-- Corrige la tabla `solicitudes` para que coincida con el código:
-- - solicitud-crear.php inserta `direccion` y `fecha_servicio`.
-- - api/index.php permite el estado `rechazada`.
ALTER TABLE `solicitudes`
  ADD COLUMN `direccion` VARCHAR(200) DEFAULT NULL AFTER `descripcion`,
  ADD COLUMN `fecha_servicio` DATE DEFAULT NULL AFTER `direccion`,
  MODIFY COLUMN `estado` ENUM('pendiente','aceptada','rechazada','completada','cancelada')
    NOT NULL DEFAULT 'pendiente';
