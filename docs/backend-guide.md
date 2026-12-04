# SIENNA — Manual técnico del backend

## 1. Descripción

SIENNA_BACK proporciona la API REST de SiennaWork, una plataforma de comercio electrónico de ropa que permite realizar compras en línea con recolección en una sucursal.

El backend administra usuarios, productos, variantes, inventario, preferencias, favoritos, outfits, carritos, pedidos, reservas y pagos.

Shopify se utiliza como plataforma externa de checkout y procesamiento de pagos.

## 2. Tecnologías

| Tecnología | Propósito |
|---|---|
| PHP 8.4 | Lenguaje utilizado en desarrollo. |
| Laravel 13 | Framework del backend. |
| MySQL | Base de datos relacional. |
| Composer | Administración de dependencias. |
| Laravel Sanctum | Autenticación mediante tokens. |
| Google2FA | Generación y verificación de códigos TOTP. |
| Pest | Pruebas automatizadas. |
| Shopify Admin API | Consulta e integración del catálogo comercial. |
| Shopify Storefront API | Generación de checkout. |
| Git y GitHub | Control de versiones y colaboración. |
| GitHub Actions | Integración continua. |

## 3. Requisitos previos

- PHP 8.4 compatible con las dependencias instaladas.
- Composer.
- MySQL.
- Git.
- Extensiones PHP requeridas por Composer, incluyendo PDO MySQL, OpenSSL, cURL y Mbstring.
- Credenciales autorizadas de Shopify para las operaciones que requieren integración externa.

## 4. Instalación local

### 4.1. Clonar el repositorio

```bash
git clone https://github.com/SIENNA-WEB/SIENNA_BACK.git
cd SIENNA_BACK
composer install
composer check-platform-reqs
```

Se requiere acceso autorizado al repositorio.

### 4.2. Configurar el entorno

En Windows PowerShell:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

En Linux o macOS:

```bash
cp .env.example .env
php artisan key:generate
```

El archivo `.env` debe permanecer fuera del control de versiones.

### 4.3. Configurar MySQL

Crear una base de datos local:

```sql
CREATE DATABASE sienawork
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Configurar las variables correspondientes en `.env`:

```dotenv
APP_NAME=SiennaWork
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sienawork
DB_USERNAME=root
DB_PASSWORD=

FRONTEND_URL=http://localhost:4200
```

Los valores de usuario y contraseña deben ajustarse al entorno local.

### 4.4. Migraciones y datos de prueba

```bash
php artisan config:clear
php artisan migrate
php artisan db:seed
php artisan storage:link
```

El DatabaseSeeder únicamente permite generar datos de prueba en los entornos local y testing.

No ejecutar `migrate:fresh` sobre bases de datos con información que deba conservarse.

Los datos ficticios no representan necesariamente el catálogo comercial definitivo de Shopify.

## 5. Ejecución

Abrir tres terminales independientes.

### Terminal 1 — API

```bash
php artisan serve
```

### Terminal 2 — Scheduler

```bash
php artisan schedule:work
```

### Terminal 3 — Queue Worker

```bash
php artisan queue:work --tries=3 --timeout=60
```

El scheduler permite ejecutar tareas programadas, incluyendo la liberación de reservas expiradas y el procesamiento de webhooks pendientes.

El Queue Worker procesa las notificaciones en segundo plano.

### Verificación

```bash
curl http://127.0.0.1:8000/api/health
```

Respuesta esperada:

```json
{
    "status": "ok"
}
```

El health check comprueba la disponibilidad HTTP, pero no garantiza el funcionamiento de todos los servicios externos.

## 6. Arquitectura

```mermaid
flowchart LR
    A[Angular] -->|HTTP / JSON| B[Laravel API]
    B --> C[Middleware y Controllers]
    C --> D[Services]
    C --> E[Eloquent Models]
    D --> E
    E --> F[(MySQL)]
    D -->|GraphQL| G[Shopify]
    G -->|Webhooks HTTPS| B
    H[Scheduler] --> D
    I[Queue Worker] --> J[Notificaciones]
```

Consultar [Arquitectura y seguridad](architecture-security.md) para conocer los patrones y responsabilidades de los componentes.

## 7. Modelo de datos

### Usuarios y seguridad

| Tabla | Responsabilidad |
|---|---|
| users | Cuentas de usuario. |
| roles | Roles y permisos. |
| personal_access_tokens | Tokens de autenticación. |
| password_reset_tokens | Recuperación de contraseña. |
| sessions | Sesiones de Laravel. |
| mfa_credentials | Credenciales de autenticación multifactor. |

### Catálogo e inventario

| Tabla | Responsabilidad |
|---|---|
| categories | Categorías y subcategorías. |
| tags | Etiquetas de productos. |
| product_tag | Relación entre productos y etiquetas. |
| products | Información general de productos. |
| variants | Tallas, colores, SKU, precios e identificadores Shopify. |
| product_images | Imágenes de productos y variantes. |
| inventories | Existencias y cantidades reservadas. |
| inventory_movements | Historial de movimientos de inventario. |

### Personalización

| Tabla | Responsabilidad |
|---|---|
| preferences | Preferencias del cliente. |
| favorites | Productos favoritos. |
| recent_views | Historial de productos consultados. |
| outfits | Conjuntos guardados por el usuario. |
| outfit_items | Productos asociados a conjuntos. |

### Compra y pagos

| Tabla | Responsabilidad |
|---|---|
| carts | Carritos de clientes. |
| cart_items | Variantes y cantidades del carrito. |
| purchase_attempts | Intentos de compra. |
| reservations | Reservas temporales de inventario. |
| orders | Pedidos. |
| order_items | Artículos y precios registrados en el pedido. |
| order_status_histories | Historial de cambios de estado. |
| payments | Registros de pagos. |
| shopify_webhooks | Recepción y procesamiento de eventos Shopify. |

### Infraestructura

| Tabla | Responsabilidad |
|---|---|
| cache | Caché de aplicación. |
| cache_locks | Bloqueos de caché. |
| jobs | Trabajos pendientes. |
| job_batches | Agrupaciones de trabajos. |
| failed_jobs | Trabajos fallidos. |
| migrations | Control de migraciones ejecutadas. |

Las migraciones ubicadas en `database/migrations/` constituyen la referencia técnica del esquema implementado.

## 8. Documentación de la API

URL base local:

```text
http://localhost:8000/api/v1
```

Para consultar el listado actualizado:

```bash
php artisan route:list --path=api
```

Las rutas protegidas requieren:

```http
Accept: application/json
Authorization: Bearer TOKEN_DE_USUARIO
```

### 8.1. Rutas públicas

| Método | Endpoint |
|---|---|
| GET | /health |
| GET | /categories |
| GET | /products |
| GET | /products/{id} |
| GET | /variants/{id}/availability |
| POST | /auth/register |
| POST | /auth/login |
| POST | /auth/forgot-password |
| POST | /auth/reset-password |
| POST | /auth/mfa/verify |
| POST | /auth/otp/send |
| POST | /auth/otp/verify |

Las operaciones OTP permanecen deshabilitadas y responden con un error controlado ante solicitudes válidas.

### 8.2. Usuarios autenticados

| Método | Endpoint |
|---|---|
| GET | /auth/me |
| GET | /user |
| POST | /auth/logout |
| POST | /auth/mfa/setup |
| POST | /auth/mfa/confirm |
| GET | /auth/sessions |
| DELETE | /auth/sessions/{id} |
| DELETE | /auth/sessions/others |

### 8.3. Cliente

| Método | Endpoint |
|---|---|
| PATCH | /auth/me |
| GET, PUT | /me/preferences |
| GET, POST | /me/outfits |
| GET, PATCH, DELETE | /me/outfits/{id} |
| GET, POST | /favorites |
| DELETE | /favorites/{id} |
| GET | /cart |
| POST | /cart/items |
| PATCH, DELETE | /cart/items/{id} |
| POST | /orders/prepare |
| POST | /orders/{ref}/checkout |
| GET | /orders/{ref}/status |
| GET | /my/orders |
| GET | /my/orders/{id} |

En las operaciones PATCH y DELETE de artículos del carrito, el identificador corresponde a la variante.

### 8.4. Personal de tienda

| Método | Endpoint |
|---|---|
| GET | /staff/orders |
| PATCH | /staff/orders/{id}/ready |
| PATCH | /staff/orders/{id}/delivered |

### 8.5. Administrador

| Método | Endpoint |
|---|---|
| GET, POST | /admin/products |
| GET, PATCH, DELETE | /admin/products/{id} |
| GET, POST | /admin/categories |
| PATCH, DELETE | /admin/categories/{id} |
| GET, POST | /admin/variants |
| PATCH, DELETE | /admin/variants/{id} |
| GET | /admin/inventory |
| PATCH | /admin/inventory/{variantId} |
| GET | /admin/inventory/{variantId}/movements |
| GET, POST | /admin/users |
| GET, PATCH | /admin/users/{id} |
| PATCH | /admin/users/{id}/role |
| PATCH | /admin/users/{id}/status |
| GET | /admin/payments |
| GET | /admin/payments/{id} |
| GET, POST | /admin/products/{productId}/images |
| PATCH, DELETE | /admin/products/{productId}/images/{imageId} |
| POST | /admin/products/{productId}/images/{imageId}/replace |

### 8.6. Webhooks externos

Esta ruta no utiliza el prefijo `/api/v1`.

```http
POST /api/webhooks/shopify/orders
```

La autenticidad de los eventos se comprueba mediante la firma HMAC de Shopify.

### 8.7. Colección Postman

Consultar la [colección de Postman](SIENA%20API%20v1.postman_collection.json).

La colección corresponde a una evidencia previa del desarrollo y debe actualizarse cuando se incorporen nuevos endpoints. El listado generado por Laravel constituye la referencia de rutas actualmente registradas.

## 9. Integración con Shopify

### 9.1. Variables de entorno

```dotenv
SHOPIFY_SHOP_DOMAIN=
SHOPIFY_API_VERSION=2026-10
SHOPIFY_CLIENT_ID=
SHOPIFY_CLIENT_SECRET=
SHOPIFY_STOREFRONT_ACCESS_TOKEN=
```

Los valores reales deben obtenerse mediante un medio autorizado y seguro.

### 9.2. Mapeo de variantes

Cada variante comercial se identifica mediante un SKU y un identificador global de Shopify.

```bash
php artisan shopify:sync-variants
```

Para aplicar el mapeo:

```bash
php artisan shopify:sync-variants --apply
```

La operación debe revisarse previamente para identificar SKU faltantes, duplicados y diferencias de precios o existencias.

### 9.3. Importación del catálogo

Consultar las opciones disponibles:

```bash
php artisan help shopify:catalog-dry-run
php artisan help shopify:import-catalog
```

Realizar una revisión previa:

```bash
php artisan shopify:catalog-dry-run
php artisan shopify:import-catalog
```

La importación con `--apply` debe ejecutarse únicamente después de revisar los resultados y contar con un respaldo.

### 9.4. Flujo de compra

1. El cliente agrega variantes al carrito.
2. Laravel valida cantidades, precios y disponibilidad.
3. Se genera un pedido pendiente de pago.
4. Se reservan temporalmente las existencias.
5. Laravel solicita un checkout mediante Shopify Storefront API.
6. El frontend redirige al cliente a la URL de checkout.
7. Shopify envía un webhook al backend.
8. Laravel verifica y registra el evento.
9. El procesamiento transaccional confirma el pago y actualiza el inventario.
10. El personal de tienda prepara y entrega el pedido.

La redirección del cliente después del checkout no constituye evidencia suficiente de un pago exitoso.

### 9.5. Estados de pedido

| Estado | Descripción |
|---|---|
| pendiente_pago | Pedido creado sin pago confirmado. |
| pagado | Pago confirmado. |
| para_retiro | Pedido preparado para recolección. |
| entregado | Pedido entregado al cliente. |
| cancelado | Pedido cancelado o expirado. |

### 9.6. Procesamiento y conciliación

```bash
php artisan reservations:expire
php artisan shopify:process-webhooks
php artisan shopify:reconcile-orders
```

La conciliación implementada permite detectar diferencias para pedidos con identificadores externos registrados. No constituye un mecanismo completo de recuperación automática de webhooks perdidos.

Consultar [Conciliación de Shopify](shopify-reconciliation.md) y [Sincronización de inventario](inventory-sync.md).

## 10. Seguridad

- Autenticación mediante Sanctum.
- Autorización mediante roles y Policies.
- Validación de solicitudes.
- Protección de recursos privados.
- Hashing de contraseñas.
- Autenticación multifactor mediante TOTP.
- Administración y revocación de sesiones.
- Verificación HMAC de webhooks.
- Restricciones de frecuencia.
- Variables de entorno para secretos.

La recuperación mediante OTP y la pregunta de seguridad permanecen pendientes de integración o aprobación externa.

## 11. Monitoreo

```dotenv
LOG_CHANNEL=daily
LOG_LEVEL=info
LOG_DAILY_DAYS=14
```

Los registros se almacenan en `storage/logs/`.

Las solicitudes cuentan con un identificador de trazabilidad mediante el encabezado `X-Request-ID`.

Se registran eventos de solicitudes, excepciones y confirmación de pagos.

Los logs deben protegerse contra acceso público y revisarse para evitar exposición de información sensible.

## 12. Pruebas automatizadas

Crear una base de datos exclusiva para pruebas:

```sql
CREATE DATABASE sienna_testing
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

Verificar la configuración de `phpunit.xml` antes de ejecutar pruebas.

```bash
php artisan config:clear
php artisan test
```

Para generar evidencia:

```bash
php artisan test --log-junit docs/testing-sprint-2.xml
```

Las pruebas deben utilizar exclusivamente datos ficticios y una base de datos aislada.

Las evidencias históricas del Sprint 1 se encuentran en:

- [Resultados Sprint 1](testing-sprint-1.txt).
- [Reporte JUnit Sprint 1](testing-sprint-1.xml).

La aprobación de las pruebas existentes no implica cobertura completa de las funcionalidades incorporadas posteriormente.

## 13. Despliegue

El entorno de staging deberá disponer de:

- Servidor compatible con PHP y MySQL.
- Certificado HTTPS.
- Variables de entorno privadas.
- `APP_DEBUG=false`.
- CORS restringido al frontend autorizado.
- Almacenamiento persistente para imágenes.
- Scheduler y Queue Worker activos.
- Endpoint público para webhooks de Shopify.

Las migraciones en staging se ejecutarán después de comprobar la configuración y los respaldos:

```bash
php artisan migrate --force
```

No ejecutar los seeders ficticios en producción.

El despliegue y las pruebas integrales de staging permanecen pendientes de validación.

## 14. Limitaciones conocidas

- Recuperación OTP deshabilitada.
- Pregunta de recuperación pendiente de aprobación docente.
- Pruebas integrales de pagos y webhooks pendientes.
- Conciliación automática limitada.
- Validación completa de MFA y recuperación de contraseña pendiente.
- Configuración de correo real pendiente de comprobar.
- Despliegue HTTPS pendiente de validación.
- Personalización de artículos del pedido pendiente.
- Cobertura de pruebas de las funcionalidades recientes pendiente.

## 15. Documentación complementaria

- [Arquitectura y seguridad](architecture-security.md).
- [Sincronización de inventario](inventory-sync.md).
- [Administración de imágenes](product-media.md).
- [Recuperación mediante OTP](otp-recovery.md).
- [Pregunta de recuperación](recovery-question.md).
- [Conciliación de Shopify](shopify-reconciliation.md).
- [Colección Postman](SIENA%20API%20v1.postman_collection.json).

La documentación académica ampliada se encuentra en el README principal y en el repositorio SIENNA_FRONT.