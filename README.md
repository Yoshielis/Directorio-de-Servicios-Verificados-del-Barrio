# Directorio-de-Servicios-Verificados-del-Barrio
Proyecto semestral Ingeniería Web

Directorio de servicios de barrio para la comunidad de Arraiján y Ciudad de Panamá.
Proyecto semestral de Ingeniería Web — UTP.

## Requisitos
- PHP 8.1 o superior (extensiones pdo_mysql, mbstring, openssl)
- MySQL 8.0 o MariaDB 10.4+
- Apache con mod_rewrite (XAMPP sirve)
- Navegador moderno

## Instalación
1. Copia la carpeta en `htdocs/servibarrio`.
2. `cp config.example.php config.php` y ajusta credenciales.
3. Importa la base: `mysql -u root -p < sql/servibarrio.sql`
4. Abre `http://localhost/servibarrio/`.
5. Para la API, verifica que `AllowOverride All` esté activo en Apache.

## Cuentas de demostración
| Rol | Correo | Contraseña |
|---|---|---|
| Admin | admin@servibarrio.pa | Admin123! |
| Profesional | carlos@servibarrio.pa | Prof123! |
| Vecino | ana@servibarrio.pa | Vecino123! |

## Pruebas de la API
```bash
# Obtener token
curl -X POST http://localhost/servibarrio/api/v1/auth \
  -H "Content-Type: application/json" \
  -d '{"email":"ana@servibarrio.pa","password":"Vecino123!"}'

# Listar profesionales
curl http://localhost/servibarrio/api/v1/profesionales

# Crear solicitud
curl -X POST http://localhost/servibarrio/api/v1/solicitudes \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer <TOKEN>" \
  -d '{"profesional_id":1,"descripcion":"Necesito reparar una fuga bajo el lavamanos."}'
