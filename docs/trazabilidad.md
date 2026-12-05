| RF | Requisito | Caso de uso | Pantalla | Implementación | Prueba |
|----|-----------|-------------|----------|----------------|--------|
| RF1 | Registro e inicio de sesión con tres roles | CU-01 Autenticarse | login.php | Auth::login | P-01 |
| RF2 | Búsqueda de profesionales por oficio y zona | CU-02 Buscar | profesionales.php | api GET /profesionales | P-02 |
| RF3 | Verificación de expediente por el administrador | CU-03 Verificar | app/admin/ascensos.php | UPDATE profesionales.estado | P-03 |
| RF4 | Crear solicitud de servicio | CU-04 Solicitar | solicitud_nueva.php | SolicitudRepo::crear | P-04 |
| RF5 | Cambiar estado de la solicitud | CU-05 Atender | app/solicitudes/solicitud_detalle.php | SolicitudRepo::cambiarEstado | P-05 |
| RF6 | Dejar reseña moderada tras cierre | CU-06 Reseñar | resena.php | INSERT resenas | P-06 |
| RF7 | Consultar y gestionar perfiles vía API | CU-07 Consumir API | core/api/index.php | core/api/index.php | P-07 |
| RF8 | Restringir funciones por rol en el servidor | CU-08 Controlar acceso | todas | Auth::exigirRol | P-08 |