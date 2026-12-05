| ID | Caso | Pasos | Esperado | Obtenido | Evidencia |
|----|------|-------|----------|----------|-----------|
| P-01 | Login válido | Ir a login, usar vecina@demo.pa / Demo1234 | Redirige al panel de vecino | OK | captura_p01.png |
| P-02 | Búsqueda filtrada | Filtrar oficio Electricidad y zona Bethania | Solo perfiles verificados de esa zona | OK | captura_p02.png |
| P-03 | Verificación | Admin aprueba el perfil de Rafael | Estado pasa a verificado con fecha | OK | captura_p03.png |
| P-04 | Solicitud nueva | Vecina envía solicitud con descripción y fecha | Código SB-0004 y estado enviada | OK | captura_p04.png |
| P-05 | Transición inválida | Intentar cerrar una solicitud en estado enviada | Rechaza con mensaje de transición no permitida | OK | captura_p05.png |
| P-06 | Reseña sin cierre | Reseñar una solicitud no cerrada | Bloquea con 403 | OK | captura_p06.png |
| P-07 | API 404 | GET /core/api/profesionales/999 | 404 con mensaje de no encontrado | OK | captura_p07.png |
| P-08 | Acceso sin permiso | Vecino abre app/admin/ascensos.php | 403 en el servidor | OK | captura_p08.png |
| P-09 | Datos inválidos | POST sin zona | 422 con campo zona señalado | OK | captura_p09.png |
| P-10 | Móvil | Abrir el directorio en 375 px de ancho | Menú y tarjetas se adaptan | OK | captura_p10.png |