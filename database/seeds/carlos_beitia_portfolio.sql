-- Pequeña adición de Carlos Beitia, profesional id=1 / usuario tecnico@demo.pa.
-- Imagen versionada en uploads/portafolio/59cbfb30d0018e1f58457ccfe0a84ba5.jpg.
INSERT INTO `portafolio` (`profesional_id`,`titulo`,`descripcion`,`imagen`,`texto_alt`,`solicitud_id`,`visible`,`creado_en`)
SELECT p.`id`, 'Habitación remodelada para niños', 'la familia tenía un cuarto de almacén que querían volver un cuarto para su próximo hijo', 'uploads/portafolio/59cbfb30d0018e1f58457ccfe0a84ba5.jpg', 'Habitación remodelada para niños', NULL, 1, CURRENT_TIMESTAMP
FROM `profesionales` p
JOIN `usuarios` u ON u.`id` = p.`usuario_id`
WHERE (u.`nombre` = 'Carlos Beitia' OR u.`email` = 'tecnico@demo.pa')
  AND NOT EXISTS (
    SELECT 1 FROM `portafolio` x
    WHERE x.`profesional_id` = p.`id` AND x.`titulo` = 'Habitación remodelada para niños'
  );
