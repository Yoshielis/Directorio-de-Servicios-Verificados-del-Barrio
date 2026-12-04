-- 20 miembros de prueba, sin rol admin.
-- 10 vecinos + 10 profesionales. Contraseña de desarrollo: Demo1234.
-- Los profesionales cubren niveles 0..4 y las 8 categorías, con servicios y portafolio.
-- Idempotente por email. No usar estos datos en producción.

-- Vecinos 1-10
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 01','test-vecino-01@demo.pa','6100-0001','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-01@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 02','test-vecino-02@demo.pa','6100-0002','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-02@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 03','test-vecino-03@demo.pa','6100-0003','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-03@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 04','test-vecino-04@demo.pa','6100-0004','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-04@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 05','test-vecino-05@demo.pa','6100-0005','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-05@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 06','test-vecino-06@demo.pa','6100-0006','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-06@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 07','test-vecino-07@demo.pa','6100-0007','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-07@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 08','test-vecino-08@demo.pa','6100-0008','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-08@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 09','test-vecino-09@demo.pa','6100-0009','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-09@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Vecino Prueba 10','test-vecino-10@demo.pa','6100-0010','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','vecino',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-vecino-10@demo.pa');

-- Profesionales 1-10
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 01','test-profesional-01@demo.pa','6200-0001','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-01@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 02','test-profesional-02@demo.pa','6200-0002','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-02@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 03','test-profesional-03@demo.pa','6200-0003','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-03@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 04','test-profesional-04@demo.pa','6200-0004','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-04@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 05','test-profesional-05@demo.pa','6200-0005','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-05@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 06','test-profesional-06@demo.pa','6200-0006','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-06@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 07','test-profesional-07@demo.pa','6200-0007','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-07@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 08','test-profesional-08@demo.pa','6200-0008','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-08@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 09','test-profesional-09@demo.pa','6200-0009','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-09@demo.pa');
INSERT INTO `usuarios` (`nombre`,`email`,`telefono`,`password_hash`,`rol`,`nivel`,`email_confirmado`,`token_confirmacion`,`acepta_terminos_en`,`mayor_de_edad`,`activo`,`creado_en`)
SELECT 'Profesional Prueba 10','test-profesional-10@demo.pa','6200-0010','$2y$10$K52gHO4gEg6900Ja4bWuNumhiRV7Q89l4JVTe38vIYOvhZIex4llW','profesional',0,1,NULL,CURRENT_TIMESTAMP,1,1,CURRENT_TIMESTAMP
WHERE NOT EXISTS (SELECT 1 FROM `usuarios` WHERE `email`='test-profesional-10@demo.pa');

-- Perfiles públicos para los profesionales de prueba.
INSERT INTO `profesionales` (`usuario_id`,`categoria_id`,`zona`,`descripcion`,`anios_experiencia`,`nivel`,`nivel_actualizado_en`,`acepta_solicitudes`,`estado`,`creado_en`)
SELECT u.`id`, 1 + MOD(u.`id`, 8), 'Arraiján y Ciudad de Panamá', 'Perfil profesional de prueba con servicios, portafolio y disponibilidad.', 1 + MOD(u.`id`, 15), MOD(u.`id`, 5), CURDATE(), 1, 'publicado', CURRENT_TIMESTAMP
FROM `usuarios` u
WHERE u.`email` LIKE 'test-profesional-%@demo.pa'
  AND NOT EXISTS (SELECT 1 FROM `profesionales` p WHERE p.`usuario_id` = u.`id`);

-- Un servicio por profesional de prueba.
INSERT INTO `servicios` (`profesional_id`,`titulo`,`descripcion`,`precio`,`activo`)
SELECT p.`id`, 'Servicio de prueba', 'Servicio de ejemplo para ver la interfaz con más vida.', 25.00 + MOD(p.`id`, 5) * 5, 1
FROM `profesionales` p
JOIN `usuarios` u ON u.`id` = p.`usuario_id`
WHERE u.`email` LIKE 'test-profesional-%@demo.pa'
  AND NOT EXISTS (
    SELECT 1 FROM `servicios` s WHERE s.`profesional_id` = p.`id` AND s.`titulo` = 'Servicio de prueba'
  );

-- Una entrada de portafolio por profesional de prueba. La imagen es opcional.
INSERT INTO `portafolio` (`profesional_id`,`titulo`,`descripcion`,`imagen`,`texto_alt`,`solicitud_id`,`visible`,`creado_en`)
SELECT p.`id`, 'Trabajo de ejemplo', 'Caso de prueba sin necesidad de imagen; se puede agregar JPG/PNG/WebP/GIF.', NULL, 'Trabajo de ejemplo', NULL, 1, CURRENT_TIMESTAMP
FROM `profesionales` p
JOIN `usuarios` u ON u.`id` = p.`usuario_id`
WHERE u.`email` LIKE 'test-profesional-%@demo.pa'
  AND NOT EXISTS (
    SELECT 1 FROM `portafolio` x WHERE x.`profesional_id` = p.`id` AND x.`titulo` = 'Trabajo de ejemplo'
  );
