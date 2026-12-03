# API Sanitaria

API REST de ejemplo para gestionar perfiles biométricos e historiales médicos. Está pensada para probarse con Postman; usa rutas API sin autenticación basada en sesiones. No utilizar con datos médicos reales.

## Requisitos

- PHP 8.3 o superior y Composer.
- SQLite (configuración predeterminada) o una base de datos compatible con Laravel.

## Instalación

```bash
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

La API estará disponible en `http://127.0.0.1:8000/api`. En PowerShell, `Copy-Item` es el equivalente de copiar el archivo de entorno. Para MySQL, actualiza `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` y `DB_PASSWORD` en `.env` antes de migrar.

## Datos de prueba

| Rol | Email | Contraseña |
| --- | --- | --- |
| Médico | `medico@salud.test` | `Medico123!` |
| Paciente | `lucia.garcia@salud.test` | `Paciente123!` |
| Paciente | `carlos.rodriguez@salud.test` | `Paciente123!` |

`php artisan db:seed` puede ejecutarse de nuevo: actualiza los usuarios de ejemplo y evita duplicar la consulta de muestra.

## Autenticación y respuestas

Las rutas privadas requieren el token devuelto por `POST /api/login`, enviado como `Authorization: Bearer <token>`. También se admiten las cabeceras `X-Api-Token` y el parámetro de consulta `api_token`. El token se genera aleatoriamente, se devuelve solo al iniciar sesión y se almacena como hash SHA-256.

Todas las respuestas de la API tienen la forma `success`, `message` y `data`. Los errores de validación devuelven `422` con los errores en `data`; la ausencia de token devuelve `401` y un rol no autorizado, `403`.

## Endpoints

| Método | Ruta | Acceso | Función |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Público | Registrar paciente (el rol enviado no se acepta) |
| `POST` | `/api/login` | Público | Iniciar sesión y obtener token |
| `GET` | `/api/patient/me` | Token | Consultar ficha e historial propios |
| `PATCH` | `/api/patient/me` | Token | Actualizar `peso` y/o `altura` propios |
| `GET` | `/api/doctor/patients/{patientId}` | Token + médico | Consultar ficha e historial |
| `POST` | `/api/doctor/patients/{patientId}/medical-records` | Token + médico | Añadir entrada al historial |
| `PATCH` | `/api/doctor/patients/{patientId}/allergies` | Token + médico | Actualizar alergias |

Las unidades biométricas son kilogramos para `peso` y centímetros para `altura`. `alergias` es un arreglo de cadenas. Para crear una entrada, envía `consultation_date` con formato `YYYY-MM-DD`, `diagnosis`, `treatment` y, opcionalmente, `notes`.

## Pruebas

```bash
php artisan test --compact
```

Las pruebas usan SQLite en memoria y no requieren modificar la base de desarrollo.

## Colección Postman

Importa [`postman/collection.json`](postman/collection.json) en Postman. La colección define `base_url` y `token`; la petición **Login paciente** o **Login médico** guarda automáticamente el token en la variable de colección. Ejecuta el login del rol que corresponda antes de sus operaciones privadas. La colección incluye registro, login, endpoints de paciente y endpoints de médico.
