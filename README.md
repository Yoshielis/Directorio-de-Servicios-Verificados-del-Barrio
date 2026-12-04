# Directorio de Servicios Verificados del Barrio

Proyecto semestral de Ingeniería Web. Directorio de servicios de barrio para la comunidad de Arraiján y Ciudad de Panamá.

## Requisitos

- PHP 8.1 o superior.
- Extensiones PHP `pdo_mysql`, `mbstring`, `openssl`.
- MySQL 8.0 o MariaDB 10.4+.
- Apache con `mod_rewrite` y `AllowOverride All`.
- Navegador moderno.

No se necesita Node.js ni Composer. El frontend usa PHP + CSS + JavaScript sin build.

## Portabilidad en Windows, macOS, Linux y GitHub

- Usa rutas `__DIR__` en PHP y nombres de archivo en minúsculas donde corresponde; el índice es `index.php`, no `Index.php`.
- No usa rutas absolutas tipo `C:\xampp\...` ni `/home/...`.
- Guarda secretos en `config/config.php` o variables de entorno; `config/config.php` está en `.gitignore`.
- `config/config.example.php` no contiene secretos reales. Copia y ajusta.
- `.gitattributes` normaliza saltos de línea y marca binarios.
- La API no asume que la app esté en `/servibarrio`; `js/api.js` calcula la ruta desde `import.meta.url`.
- En Windows usa `Copy-Item`/`Remove-Item` en PowerShell o `cp`/`mv` en bash. No es necesario cambiar código PHP.

## Instalación

1. Clona el repositorio.
2. Copia la carpeta en una carpeta servida por Apache, por ejemplo `htdocs/Directorio-de-Servicios-Verificados-del-Barrio` en XAMPP.
3. Crea la base de datos, por ejemplo `servibarrio` con `utf8mb4`.
4. Copia la configuración:

```bash
cp config/config.example.php config/config.php
```

PowerShell:

```powershell
Copy-Item config/config.example.php config/config.php
```

5. Ajusta `config/config.php` o variables de entorno `SERVIBARRIO_DB_*`. **No subas `config/config.php`.**
6. Importa la base de datos. Ejemplo con una base ya creada:

```bash
mysql -u root -p servibarrio < sql/servibarrio.sql
```

Usa una base vacía para importar por primera vez. Las credenciales demo del SQL son solo para desarrollo; cámbialas o elimina esos usuarios en producción.
7. Opcional para ver la interfaz con más vida, importa `sql/seeds/20_test_members.sql` (20 miembros de prueba: 10 vecinos + 10 profesionales, sin admin; contraseña `Demo1234`; profesionales con servicio y portafolio). No usar en producción.
8. Abre `http://localhost/Directorio-de-Servicios-Verificados-del-Barrio/`.
9. Para la API, verifica que `AllowOverride All` esté activo en Apache. `api/.htaccess` contiene rewrite a `api/index.php`.

## Cuentas de demostración

Solo para desarrollo; no uses estas contraseñas en producción.

| Rol | Correo | Contraseña |
|---|---|---|
| Admin | `admin@demo.pa` | `Demo1234` |
| Profesional | `tecnico@demo.pa` | `Demo1234` |
| Vecino | `vecina@demo.pa` | `Demo1234` |

## Verificación rápida

Con la CLI de PHP disponible en `PATH`:

```bash
php -l src/Database.php
php -l src/Auth.php
php -l api/index.php
```

En XAMPP sobre Windows, si `php` no está en `PATH`, usa `C:\xampp\php\php.exe`. En otra consola, ajusta la ruta del binario. No es necesario cambiar código PHP.

## Pruebas de la API

Reemplaza `BASE` por `http://localhost/Directorio-de-Servicios-Verificados-del-Barrio`.

```bash
# Obtener token
curl -X POST "$BASE/api/v1/auth" \
  -H "Content-Type: application/json" \
  -d '{"email":"vecina@demo.pa","password":"Demo1234"}'

# Listar profesionales
curl "$BASE/api/v1/profesionales"

# Crear solicitud
curl -X POST "$BASE/api/v1/solicitudes" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"profesional_id":1,"descripcion":"Necesito reparar una fuga bajo el lavamanos."}'
```

PowerShell:

```powershell
$BASE = "http://localhost/Directorio-de-Servicios-Verificados-del-Barrio"
Invoke-RestMethod -Method Post -Uri "$BASE/api/v1/auth" -ContentType "application/json" -Body '{"email":"vecina@demo.pa","password":"Demo1234"}'
```

## Seguridad básica

- No subas `config/config.php`, `.env`, claves privadas, backups de base de datos ni logs.

## Imágenes y portafolio

- Los profesionales pueden abrir `portafolio.php` y agregar trabajos con imagen.
- Los vecinos pueden adjuntar una imagen opcional a su reseña en `solicitud_detalle.php`.
- Se aceptan JPG, PNG, WebP y GIF de hasta 5 MB. También se permite URL `https://...`.
- Los archivos se guardan en `uploads/portafolio` y `uploads/resenas`; no se versionan.
- En producción, da permiso de escritura a `uploads/` (o sirve esas carpetas con permisos adecuados).
- `resenas` usa `imagen` y `texto_alt`. Para bases existentes aplica `sql/migrations/2026_12_03_add_images.sql`. La tabla `portafolio` ya incluye `imagen` y `texto_alt`.
- Mantén `display_errors=Off` en producción.
- Cambia `app.debug` a `false`.
- En producción usa HTTPS; las cookies `secure` se activan si el servidor informa HTTPS o puerto 443.
- `login.php` evita redirecciones abiertas a dominios externos.
