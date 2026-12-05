# API ServiBarrio v1

Base: `http://localhost/Directorio-de-Servicios-Verificados-del-Barrio/core/api/v1`
Formato: JSON (`Content-Type: application/json`)
Autenticación: `Authorization: Bearer <token>` (token de 12 h obtenido en `/auth`)

## Códigos de respuesta
| Código | Significado |
|---|---|
| 200 | Operación exitosa |
| 201 | Recurso creado |
| 400 | JSON mal formado |
| 401 | Falta token o es inválido/expirado |
| 403 | Autenticado sin permisos |
| 404 | Recurso inexistente |
| 405 | Método no permitido |
| 422 | Datos inválidos (incluye `detalle`) |

## POST /auth
Obtiene un token de acceso.

**Cuerpo:** `{ "email": "vecina@demo.pa", "password": "Demo1234" }`

**Respuesta 201**
```json
{ "token": "a1b2c3...48 caracteres", "expira_en_horas": 12 }