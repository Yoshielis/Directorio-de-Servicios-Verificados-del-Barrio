# Errores encontrados en ServiBarrio

Documento de trabajo del proyecto semestral. Recoge los problemas detectados al
revisar el código y al **usar la aplicación como un usuario real** (registro,
login, solicitudes, pagos, reclamos, reseñas, panel de administración y API).

- Fecha de la revisión: diciembre de 2026 (última actualización: 5 de diciembre).
- Entorno de prueba: PHP 8.2.12 (XAMPP), MariaDB 10.4, servidor `php -S`,
  base de datos aislada `servibarrio_ff_check` creada desde `sql/servibarrio.sql`.
- La base de prueba y los archivos subidos durante las pruebas se eliminaron al
  terminar. No se tocaron bases de datos existentes del equipo.

Leyenda de estado: **Corregido** = ya está arreglado en el código.
**Pendiente** = detectado pero no implementado (requiere decisión o una función
nueva). **Observación** = no es un fallo, pero conviene saberlo.

---

## 1. Errores críticos corregidos

| # | Área | Problema | Cómo se detectó | Solución aplicada |
|---|------|----------|-----------------|-------------------|
| 1 | Solicitudes | `solicitud-crear.php` insertaba en las columnas `direccion` y `fecha_servicio`, que **no existían** en la tabla. Crear una solicitud desde la web fallaba siempre con "No se pudo registrar la solicitud". | Envío real del formulario de solicitud. | Se agregaron las columnas al esquema (`sql/servibarrio.sql`) y la migración `sql/migrations/2026_12_04_fix_solicitudes.sql`. |
| 2 | Pagos | `admin/reclamos.php` abría una transacción y dentro llamaba a `Pago::liberar()` / `Pago::reembolsar()`, que abren **otra** transacción. MySQL no permite transacciones anidadas: liberar o reembolsar desde un reclamo fallaba siempre. | Prueba de "Liberar pago" desde un reclamo. | Se quitó la transacción externa y se comprueba el valor de retorno de `Pago`. |
| 3 | Reseñas | Las reseñas quedaban en estado `pendiente` y **no existía ninguna pantalla para publicarlas**. El mensaje "se publica tras la revisión del administrador" era falso: nunca se publicaban. | Enviar una reseña y comprobar que no aparece en el perfil ni en el índice. | Se creó `admin/resenas.php` (publicar / ocultar), enlace en el menú y contador en el panel. |
| 4 | Pagos | No había ninguna forma de fijar `monto_acordado`, así que el botón "Pagar" nunca aparecía y todo el flujo de pago era inalcanzable. | Recorrido completo de una solicitud aceptada. | Al aceptar, el profesional indica el monto acordado; se guarda en la solicitud. |
| 5 | Mi cuenta | En el cambio de correo/teléfono, los errores del `Validador` **no se agregaban** a `$errores`. Se podía guardar un correo inválido (`no-es-correo`), un teléfono vacío o uno de 40 caracteres. | POST manual con correo inválido. | Se fusionan `$v->errores()` en `$errores` para correo y teléfono. |
| 6 | Seguridad | `cron/liberar_automatico.php` era accesible desde el navegador y **liberaba pagos sin autenticación**. | `GET /cron/liberar_automatico.php`. | El script ahora solo se ejecuta por CLI (`PHP_SAPI`) y además se bloquea la carpeta `cron/` con `.htaccess`. |
| 7 | Seguridad | `sql/servibarrio.sql` se podía descargar y contiene hashes de contraseñas; también eran públicos `docs/`, `src/` y `README.md`. | Descarga directa del `.sql`. | Se bloquearon `.sql`, `.md`, `.ini`, `.log`, `.sh`, `.bak` y las carpetas `sql/`, `docs/`, `src/`, `cron/` con `.htaccess`. |
| 8 | Pagos | La API permitía cancelar (`DELETE` / `PATCH estado=cancelada`) una solicitud con **pago retenido**, dejando el dinero atrapado. | Prueba de `DELETE /api/v1/solicitudes/5` sobre una orden retenida. | La API responde `409` si hay una orden retenida. |
| 9 | Pagos | Se podía liberar el pago teniendo un **reclamo abierto**, dejando el reclamo sin efecto. | Liberar con reclamo abierto desde el detalle y desde `pago_liberar.php`. | Ambas pantallas bloquean la liberación mientras haya reclamo `abierto`/`en_revision`. |

## 2. Errores de lógica y de datos corregidos

| # | Área | Problema | Solución aplicada |
|---|------|----------|-------------------|
| 10 | Estados | El `enum` de `solicitudes.estado` no incluía `rechazada`, pero la API y el rechazo del profesional usaban ese valor. | Se agregó al `enum`, a la bandeja (pestaña "Rechazadas") y el rechazo web guarda `rechazada` (antes lo mezclaba con `cancelada`). |
| 11 | Pagos | Reenviar el formulario de `pago_simulado.php` sobre una orden ya retenida la marcaba como **cancelada**. | Solo procesa órdenes en estado `pendiente`; el resto redirige. |
| 12 | Pagos | `Pago::iniciarCobro()` en efectivo dejaba la orden en `pendiente` para siempre: el trabajo nunca se podía completar. | La orden pasa a `retenido`, con movimiento de retención y comisión 0. |
| 13 | Pagos | Cancelar una solicitud con pago retenido dejaba el dinero atrapado. | Se bloquea la cancelación mientras la orden esté retenida. |
| 14 | Pagos | Un reembolso no cambiaba el estado de la solicitud: quedaba `aceptada` con el pago devuelto. | `Pago::reembolsar()` marca la solicitud como `cancelada`. |
| 15 | Reclamos | `reclamo_abrir.php` insertaba `orden_id = NULL` en una columna `NOT NULL`; además se podían abrir reclamos duplicados o sobre órdenes ya cerradas. | Se exige orden existente, orden `retenido` y que no haya otro reclamo abierto. |
| 16 | Cron | El cron liberaba pagos que tenían un reclamo abierto. | Se excluyen las órdenes con reclamo `abierto`/`en_revision`. |
| 17 | Registro | La confirmación por correo era inconsistente: el redirect incluía el token y confirmaba la cuenta automáticamente. | `confirmar.php` prioriza el modo "pendiente" y muestra el enlace de confirmación (entorno de prueba); el token ya no se consume solo. |
| 18 | Mi cuenta | El código de cambio de contacto no se enviaba ni se mostraba: el cambio era irrecuperable. | `Contacto::solicitarCambio()` devuelve el código y "Mi cuenta" lo muestra como código de prueba. |
| 19 | Ascensos | Con nivel 4 (máximo) el formulario de ascenso aparecía con el desplegable vacío. | Se oculta el formulario y se muestra un aviso de nivel máximo. |
| 20 | Registro | El perfil profesional se creaba con `categoria_id = 1` fijo; si esa categoría no existía, fallaba la clave foránea. | Se usa la primera categoría activa existente. |
| 21 | Perfil | El enlace "Editar mi perfil" del perfil público llevaba a "Mis servicios" en lugar de al editor de perfil. | Enlaza a `perfil_publicar.php`. |
| 22 | Panel admin | El menú de administración usaba enlaces relativos (`logout.php`, `usuarios.php`…) que se rompían al abrirlo desde la raíz o desde `admin/`. | Usa `Auth::baseUrl()` para construir las rutas. |

## 3. Errores de validación corregidos

Se detectó que el servidor no limitaba longitudes ni montos. En MariaDB no
estricto los datos se **truncaban en silencio** (nombre a 120, teléfono a 25,
`texto_alt` a 160, precio de 99 999 999 999 guardado como 99 999 999.99). En
MySQL 8 estricto esos casos producen error 500.

| # | Campo | Límite aplicado |
|---|-------|-----------------|
| 23 | Nombre (registro y mi cuenta) | 120 caracteres |
| 24 | Correo | 150 caracteres |
| 25 | Teléfono | 25 caracteres |
| 26 | Zona del profesional | 120 caracteres |
| 27 | Título de servicio y de portafolio | 120 caracteres |
| 28 | Texto alternativo de imágenes | 160 caracteres |
| 29 | Dirección de la solicitud | 200 caracteres |
| 30 | Monto acordado y precio de servicio | máximo 99 999 999.99 |
| 31 | Nombre de categoría (admin) | 80 caracteres |
| 32 | Nota de ascenso (admin) | recortada a 255 caracteres |

Se agregó `Validador::maximo()` y se aplicó en registro, mi cuenta, perfil
profesional, servicios, portafolio, solicitud, categorías y notas de admin.

## 4. Errores menores corregidos

| # | Área | Problema | Solución |
|---|------|----------|----------|
| 33 | Índice | `GROUP BY` incompleto: falla con `ONLY_FULL_GROUP_BY` (MySQL 8). | Se agrupan todas las columnas no agregadas. |
| 34 | Mis solicitudes | Se duplicaban filas si una solicitud tenía más de una orden de pago. | Se une solo la última orden (`MAX(id)`). |
| 35 | API | Login con `email`/`password` no escalares rompía PDO; el detalle mostraba perfiles no publicados y servicios inactivos; `profesional_id` no se validaba bien. | Validaciones y filtros añadidos. |
| 36 | API | No se respetaba `acepta_solicitudes` al crear una solicitud. | Se comprueba en API y en la web. |
| 37 | Enlaces | `terminos.php` y `privacidad.php` no existían y estaban enlazados desde el índice, el perfil y el registro. | Se crearon ambas páginas con el contenido de `docs/legal.md`. |
| 38 | JS | `js/buscar.js` accedía a `form.q` (falla) e inyectaba datos sin escapar (XSS). No está incluido en ninguna página. | Se corrigió y se escapó la salida. |
| 39 | CSS | No existía el estilo `.estado-rechazada`. | Agregado. |
| 40 | Ascensos (admin) | No hacía rollback ante excepción y auditaba después del commit. | Se agregó `try/catch` con rollback y la auditoría va antes del commit. |
| 41 | Privacidad | `perfil_publico.php` seleccionaba el correo del usuario sin mostrarlo. | Se quitó del `SELECT`. |

---

## 5. Ronda del 5 de diciembre (tareas asignadas a Kahil)

Estos puntos salieron del reparto de tareas del equipo y se implementaron y
probaron sobre la misma base aislada.

| # | Área | Problema | Solución aplicada |
|---|------|----------|-------------------|
| 42 | Ascensos | En la solicitud de ascenso **no se podía adjuntar nada**: el técnico solo escribía una justificación y el admin tenía que creerle. | Subida múltiple de documentos e imágenes (PDF, JPG, PNG, WebP), hasta 5 archivos por solicitud, con validación del contenido real (no de la extensión), nombre aleatorio en disco y descarga autenticada. |
| 43 | Ascensos (admin) | El panel mostraba una lista de tarjetas y aprobaba con un clic, sin ver documentos ni portafolio. | `admin/ascensos.php` ahora es una **tabla** con técnico, categoría/zona, nivel actual → solicitado, adjuntos y fecha, más un botón **Ver detalles**. La nueva `admin/ascenso_detalle.php` muestra la ficha completa del técnico, su justificación, los adjuntos y su portafolio, con enlaces al perfil público. |
| 44 | Ascensos | El rechazo no pedía motivo: el técnico veía «rechazado» sin saber por qué. | El motivo es **obligatorio al rechazar** (mínimo 10 caracteres, máximo 255) y se guarda en `ascensos.nota_admin`. El técnico ve el estado y el motivo en su historial. |
| 45 | Login | No se validaba el formato del correo, no había límite de intentos y una contraseña de más de 72 bytes se truncaba en silencio (bcrypt). | Correo validado y normalizado a minúsculas, bloqueo de 15 minutos tras 5 fallos por correo (tabla `intentos_login`), límite de 72 caracteres y mensaje genérico para no revelar qué falló. |
| 46 | Registro y cuenta | Se aceptaba cualquier dominio de correo. | Lista blanca con regex estricta: **Gmail** (`gmail.com`, `googlemail.com`), **Hotmail** (`hotmail.com`, `hotmail.es`), **Outlook** (`outlook.com`, `outlook.es`, `live.com`) y **@demo.pa**. La lista se muestra en el formulario y en Mi cuenta. |
| 47 | Teléfonos | Se guardaba cualquier texto como teléfono. | Se exigen 7 u 8 dígitos de Panamá (con `+507` y separadores opcionales) y se normaliza a `6123-4567` antes de guardar. |
| 48 | Fechas | La fecha del servicio solo se comparaba con `strtotime`, que acepta fechas inexistentes como `2026-02-31`, y no tenía tope superior. | `Validador::fecha()` comprueba que la fecha exista de verdad, que no sea anterior a hoy y que no supere un año. El formulario lleva `min` y `max`. |
| 49 | Longitudes | Varios campos no tenían tope y MariaDB los truncaba. | Límites en servidor y `maxlength` en el HTML: justificación 2000, descripción 1500, dirección 200, contraseña 72, nombre 120, correo 150, teléfono 25. |
| 50 | Adjuntos | El límite propio (10 MB) podía ser mayor que el del hosting y el error sería confuso. | `Adjunto::limiteEfectivo()` combina los 10 MB con `upload_max_filesize` y `post_max_size`; la interfaz muestra el límite real y los errores de PHP (`UPLOAD_ERR_INI_SIZE`) se traducen a un mensaje claro. |

### Fallos encontrados al abrir la app en el navegador (5 de diciembre)

Después de implementar lo anterior se abrió la aplicación en un navegador real, se
recorrieron las pantallas nuevas a 1280 px y a 390 px (móvil) y se atacaron los
casos límite. Esto es lo que apareció y ya quedó corregido:

| # | Área | Problema | Solución aplicada |
|---|------|----------|-------------------|
| 51 | Diseño móvil | En pantallas pequeñas `main` tenía `width: 100%` con margen lateral, así que **todas las páginas** se desbordaban 12 px y aparecía scroll horizontal. | En el breakpoint móvil el margen vuelve a ser `auto` y el ancho `auto`. Verificado: `scrollWidth` = `clientWidth` a 390 px. |
| 52 | Ascensos (admin) | Se podía **aprobar un ascenso a un nivel igual o menor** al actual (datos viejos o solicitudes duplicadas): subía el nivel sin cambio real. | El servidor rechaza la aprobación si `nivel_solicitado <= nivel_actual` y pide rechazarla con motivo. |
| 53 | Adjuntos | Si se enviaban varios archivos y **uno era inválido**, los anteriores ya se habían guardado: quedaban huérfanos en `uploads/ascensos` sin fila en la base. | `Adjunto::guardarVarios()` borra lo ya guardado y aborta; probado con 1 PDF válido + 1 ZIP (0 archivos en disco). |
| 54 | Adjuntos | Un envío mayor que `post_max_size` hacía que PHP descartara el formulario y el usuario viera «Sesión expirada». | Se detecta el cuerpo sin campos y se muestra «El envío es demasiado grande…». Probado con 42 MB. |
| 55 | Mi cuenta | Confirmar un cambio de correo **a una dirección que otra cuenta tomó mientras tanto** lanzaba un `PDOException` sin capturar (error 500). | Se comprueba antes de guardar, se captura el duplicado (error 1062) y se muestra un mensaje; el cambio imposible queda marcado como usado. |
| 56 | Ascensos (admin) | El botón «Ver perfil público» aparecía aunque el perfil no estuviera publicado y llevaba a un 404. | Solo se muestra si el perfil está publicado; si no, se explica el motivo. |
| 57 | Ascensos (UX) | Con una solicitud pendiente el formulario seguía visible y el envío fallaba al final; los adjuntos sin archivo mostraban «—» y los tamaños dentro de cajas punteadas. | Con solicitud pendiente se oculta el formulario y se muestra un aviso; los textos secundarios usan una clase tenue en lugar de la caja de estado vacío. |

Nota sobre el punto 42: el requisito era saber si se pueden subir archivos de más de
5 MB. El límite de la aplicación quedó en 10 MB y **se probó con un PDF de 6 MB
(se acepta) y otro de 12 MB (se rechaza)**. El límite real depende de la
configuración del servidor: aquí `upload_max_filesize` y `post_max_size` valen
40 MB, pero en un hosting compartido suelen ser 2 MB; la pantalla muestra el
valor efectivo en lugar de prometer uno falso.

---

## 6. Problemas pendientes (no corregidos)

Estos puntos **no están implementados** o requieren una decisión de producto.
No son errores de sintaxis: son funciones que faltan o riesgos a asumir.

### 5.1 Funcionalidad que falta

1. **Envío real de correo/SMS.** Los códigos de confirmación y de cambio de
   contacto se muestran en pantalla porque no hay servidor de correo. Para
   producción hay que integrar SMTP y dejar de mostrar los códigos.
2. **Recuperación de contraseña** ("olvidé mi contraseña"). No existe.
3. **Suspender o retirar un perfil profesional desde el panel.** El `enum`
   `profesionales.estado` admite `suspendido` y `retirado`, y la documentación
   legal lo exige, pero no hay pantalla para hacerlo.
4. **Verificación de documentos/expediente.** `docs/trazabilidad.md` menciona
   `admin/verificar.php` y pruebas de verificación, pero esa pantalla no existe.
   Hoy el nivel solo se cambia con una solicitud de ascenso.
5. **Moderación de imágenes de reseñas.** Se publican junto con la reseña; no
   hay revisión separada de la imagen.
6. **Notificaciones** al profesional cuando llega una solicitud y al vecino
   cuando la aceptan. No existen.
7. **Paginación.** El índice limita a 100, usuarios a 200 y reseñas a 100, pero
   no hay páginas siguientes.
8. **Historial de estados de la solicitud.** Solo se guarda el estado actual, no
   una traza de cambios.

### 5.2 Seguridad y robustez

9. **La web ya limita los intentos de login** (5 fallos en 15 minutos por correo,
   tabla `intentos_login`), pero **la API `/auth` sigue sin límite**. Además, el
   bloqueo por correo permite que alguien bloquee a un usuario conocido; lo ideal
   es combinarlo con IP y con un captcha.
10. **Tokens de API sin limpieza.** `api_tokens` crece indefinidamente; no se
    borran los expirados.
11. **Cambiar la contraseña no cierra las demás sesiones** del usuario.
12. **El cambio de correo se marca como confirmado sin verificar que el nuevo
    correo pertenezca al usuario** (consecuencia de no enviar correos).
13. **`ordenes_pago` no tiene una clave única por `solicitud_id`.** Dos envíos
    simultáneos del botón "Pagar" podrían crear dos órdenes; hoy se evita en el
    flujo normal, pero no a nivel de base de datos.
14. **`php_flag` en `.htaccess`** puede provocar error 500 en servidores con
    PHP-FPM. En Apache con mod_php funciona.
15. **Las protecciones de `.htaccess` requieren Apache con `AllowOverride`.**
    Con el servidor embebido de PHP no se aplican (el bloqueo del cron sí es a
    nivel PHP y funciona en cualquier servidor).
16. **Credenciales demo visibles en `login.php`.** Deben quitarse en producción.
17. **Sin HTTPS obligatorio.** Las cookies usan `secure` solo si el servidor
    informa HTTPS; no hay redirección forzada.
18. **Sin política de retención** de `auditoria_cuenta` ni de imágenes subidas.

### 5.3 UX / detalles

19. Los estados se muestran sin traducir en algunas tablas (`pendiente`,
    `aceptada`) y con traducción en otras.
20. `admin/usuarios.php` muestra el aviso "No puedes desactivar tu propia
    cuenta" con estilo de éxito (verde) en lugar de advertencia.
21. El panel suma como "retenido en pagos" también las órdenes en efectivo, que
    no son dinero retenido por la plataforma.
22. `pago=ok`, `pago=fallido` y `liberado=1` se envían por la URL pero no se
    muestran como mensaje en el detalle.
23. La banda de un profesional se llama "Mis solicitudes" en el menú, igual que
    la del vecino.
24. El formulario de solicitud no conserva el método de pago elegido tras un
    error de validación.
25. Los documentos `docs/pruebas.md` y `docs/trazabilidad.md` citan archivos y
    pantallas que no existen (`profesionales.php`, `solicitud_nueva.php`,
    `resena.php`, `admin/verificar.php`). Hay que actualizarlos.
26. `js/api.js` y `js/buscar.js` no se usan en ninguna página: o se integran o
    se eliminan.

---

## 7. Pruebas ejecutadas (todas correctas tras las correcciones)

### Navegación y cuentas
- Índice, búsqueda por texto/categoría/nivel, perfil público, 404 de perfil.
- Registro de vecino y de profesional, confirmación por enlace y login.
- Login de los tres roles, logout, sesión destruida, redirección `volver`
  legítima y rechazo de redirección externa (`https://evil.example`).
- Cookie de sesión con `HttpOnly` y `SameSite=Lax`.
- Acceso de vecino al panel de admin: 403.
- Acceso a una solicitud ajena: 403.
- Usuario desactivado: no puede iniciar sesión y su perfil deja de mostrarse.

### Solicitudes y pagos
- Crear solicitud con dirección y fecha; validación de fecha pasada y texto corto.
- Profesional acepta indicando monto; rechaza; bandeja por estados.
- Pago con tarjeta: cargo → retenido → liberar → completada.
- Pago rechazado: orden cancelada; reenvío no mueve dinero otra vez.
- Pago en efectivo: retenido con comisión 0.
- Cancelación bloqueada con pago retenido (web y API).
- Orden ajena: 404/403.
- Reclamo: abrir, duplicado bloqueado, sobre orden no retenida bloqueado,
  admin libera, admin reembolsa (solicitud queda cancelada).
- Liberar pago bloqueado con reclamo abierto.
- Cron por CLI sin errores; por navegador responde 403.

### Reseñas, imágenes y perfil
- Reseña con imagen y texto alternativo; queda pendiente.
- Admin publica y oculta; el perfil y el índice reflejan el cambio.
- Editar una reseña la devuelve a `pendiente`.
- Imagen inválida, imagen de más de 5 MB y texto alternativo largo: rechazados.
- Portafolio con imagen y con URL; se muestra en el perfil público.
- Perfil profesional: guardar/publicar, categoría inválida, años fuera de rango.
- Servicios: crear, precio inválido, desactivar y reactivar.

### Admin
- Panel, métricas, usuarios (buscar, desactivar), categorías (crear, duplicada),
  ascensos (aprobar, rechazar, duplicado pendiente), reclamos (revisión,
  liberar, reembolsar), reseñas (publicar/ocultar).

### Ronda del 5 de diciembre (Kahil)
- Registro con `ana@yahoo.com`: rechazado con la lista de dominios admitidos.
- Registro con teléfono `123`: rechazado; con `+507 6123 4567` se guardó como
  `6123-4567` y el correo se normalizó a minúsculas.
- Login con `no-es-correo`: mensaje de correo inválido, sin consultar la base.
- Cinco contraseñas incorrectas: el sexto intento (incluso con la contraseña
  correcta) queda bloqueado 15 minutos; los fallos quedan registrados.
- Login correcto con el correo en mayúsculas: entra y el bloqueo se limpia.
- Ascenso con PDF de 6 MB: aceptado y visible para el admin (supera los 5 MB).
- Ascenso con PDF de 12 MB: rechazado con el límite efectivo.
- Ascenso con `.txt`: rechazado por formato; justificación de 5 caracteres:
  rechazada por longitud.
- Panel de ascensos: tabla con botón «Ver detalles» y contador de adjuntos.
- Detalle de ascenso: ficha del técnico, justificación, adjuntos descargables,
  portafolio y enlace al perfil público.
- Descarga del adjunto como admin: 200 con `Content-Type: application/pdf`;
  sin sesión redirige al login; un técnico ajeno no puede descargarlo (404).
- Rechazo con motivo de 5 caracteres: bloqueado; con motivo válido se guarda y
  el técnico lo ve en su historial.
- Aprobación: cambia el nivel del profesional y deja la nota visible.
- Una solicitud ya revisada no muestra el formulario de decisión.
- Fecha del servicio `2026-02-31`: rechazada como fecha inválida.
- `php -l` sobre todos los `.php`: sin errores; log del servidor sin warnings.

### Pruebas en navegador (1280 px y 390 px)
- Login desde la interfaz, panel de ascensos y detalle renderizados sin errores de consola.
- A 390 px: `scrollWidth = clientWidth = 390` en inicio, ascensos y detalle (sin scroll horizontal).
- Correos: se aceptan Gmail/Hotmail/Outlook (+ variantes y `googlemail.com`) y `@demo.pa`;
  se rechazan `yahoo.com`, `gmail.co`, `gmail.com.evil.com`, subdominios y unicode.
- Teléfonos: `61234567`, `6123-4567`, `+507 6123 4567`, `(507) 6123-4567` y `3021234`
  se normalizan; `123`, `0123456`, `11234567`, `612345678` y texto se rechazan.
- Login: correo con espacios/mayúsculas entra; vacíos, 73 caracteres y bloqueo por
  variantes del mismo correo se comportan como se espera; los fallos de hace 16 min ya no bloquean.
- Adjuntos: exactamente 10 MB se rechaza por el byte extra (el límite es estricto),
  5 archivos válidos se aceptan, 6 se rechazan, PDF con cabecera falsa se guarda como
  `.pdf` inofensivo y un envío de 42 MB muestra el mensaje claro.
- Admin: ids `0`, `-1`, `abc`, `999999` dan 404; POST sin CSRF da 419; nota de 300
  caracteres se rechaza; decisión inválida se rechaza; técnico recibe 403 y no puede
  descargar adjuntos ajenos (404).
- Correo tomado por otra cuenta al confirmar: mensaje claro, sin error 500.

### API
- `POST /auth` correcto, credenciales malas (401), JSON inválido (400).
- Sin token (401), token con formato inválido (401), token expirado (401).
- Listar profesionales con filtros; detalle 404 si no está publicado.
- Crear solicitud (201) y validaciones (422).
- PATCH de estado, incluido `rechazada`; estado inválido (422).
- DELETE propio; DELETE/PATCH con pago retenido (409).

### Seguridad
- CSRF ausente responde 419.
- Nombre con `<script>` se muestra escapado (sin XSS).
- Búsqueda con comillas/`OR 1=1` no devuelve filas (consultas preparadas).
- Descarga de `.sql`, `docs/`, `src/`, `cron/` y `README.md`: bloqueada por
  `.htaccess` (probado en Apache; el servidor embebido lo ignora).
- `php -l` sobre todos los `.php`: sin errores.
- Log del servidor PHP durante toda la sesión: sin warnings, notices ni fatals.

---

## 8. Cómo aplicar los cambios en una base existente

```bash
mysql -u root -p servibarrio < sql/migrations/2026_12_03_add_images.sql
mysql -u root -p servibarrio < sql/migrations/2026_12_04_fix_solicitudes.sql
mysql -u root -p servibarrio < sql/migrations/2026_12_05_ascensos_archivos.sql
```

Para una base nueva basta con importar `sql/servibarrio.sql` (ya incluye todo).

El cron debe programarse por línea de comandos, no por URL:

```bash
php cron/liberar_automatico.php
```

## 9. Notas de despliegue

- Copiar `config/config.example.php` a `config/config.php` y ajustar credenciales.
- Mantener `display_errors=Off`, `app.debug=false` y HTTPS.
- Dar permisos de escritura a `uploads/` y `uploads/ascensos/` (los archivos no
  se ejecutan gracias al `.htaccess` de esa carpeta).
- Para aceptar adjuntos de hasta 10 MB, el servidor debe permitir al menos 12 MB:
  `upload_max_filesize = 12M` y `post_max_size = 12M` (en Apache con PHP-FPM se
  puede usar un `.user.ini`; con mod_php, `php_value` en `.htaccess`). La app
  muestra el límite efectivo, así que nunca promete más de lo que el servidor acepta.
- Verificar que Apache tenga `AllowOverride All` para que funcionen los
  `.htaccess` de protección.
- Cambiar o eliminar las cuentas demo antes de publicar.
