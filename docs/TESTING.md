# Guía de ejecución de pruebas — SIENNA Work Backend

## 1. Objetivo

Documentar los requisitos, comandos, ubicaciones y procedimientos necesarios para ejecutar y reproducir las pruebas automatizadas del backend de SIENNA Work.

## 2. Herramientas utilizadas

- PHP 8.4
- Laravel
- Composer
- Pest
- PHPUnit
- MySQL
- GitHub Actions

## 3. Precondiciones

- Contar con las dependencias del proyecto instaladas.
- Configurar las variables de entorno correspondientes.
- Disponer de una base de datos exclusiva para pruebas.
- Verificar la configuración de `phpunit.xml` antes de ejecutar la suite.
- No utilizar una base de datos de producción para las pruebas automatizadas.

## 4. Ubicación de las pruebas

| Ubicación | Descripción |
|---|---|
| `tests/Unit/` | Pruebas unitarias. |
| `tests/Feature/` | Pruebas funcionales, integración, seguridad y flujos de negocio. |
| `tests/Pest.php` | Configuración de Pest. |
| `tests/TestCase.php` | Clase base de pruebas. |
| `phpunit.xml` | Configuración de las suites y entorno de pruebas. |
| `.github/workflows/backend-ci.yml` | Automatización mediante GitHub Actions. |

## 5. Comandos de ejecución

Ejecutar la suite completa:

`php artisan test`

Ejecutar pruebas unitarias:

`php artisan test --testsuite=Unit`

Ejecutar pruebas Feature:

`php artisan test --testsuite=Feature`

Generar un reporte JUnit:

`php artisan test --log-junit testing-results.xml`

Consultar las rutas de la API:

`php artisan route:list --path=api/v1`

## 6. Ejecución por módulo

| Módulo | Comando |
|---|---|
| Autenticación | `php artisan test --filter=AuthTest` |
| Autenticación multifactor | `php artisan test --filter=MfaTest` |
| Recuperación de contraseña | `php artisan test --filter=PasswordResetTest` |
| Roles y permisos | `php artisan test --filter=RoleAccessTest` |
| Catálogo | `php artisan test --filter=CatalogTest` |
| Inventario | `php artisan test --filter=InventoryTest` |
| Favoritos | `php artisan test --filter=FavoriteTest` |
| Carrito | `php artisan test --filter=CartTest` |
| Imágenes | `php artisan test --filter=ProductMediaTest` |
| Manejo de errores | `php artisan test --filter=ApiErrorTest` |
| Checkout Shopify | `php artisan test --filter=ShopifyCheckoutTest` |
| Webhooks Shopify | `php artisan test --filter=ShopifyWebhookTest` |
| Pedidos y reservas | `php artisan test --filter=OrderTest` |
| Pagos | `php artisan test --filter=OrderPaymentTest` |
| Recolección de pedidos | `php artisan test --filter=StaffOrderTest` |
| Administración y sesiones | `php artisan test --filter=AdminSessionTest` |
| Flujos completos de API | `php artisan test --filter=EndToEndTest` |

## 7. Ejemplos de casos de prueba

| Caso | Método y ruta | Resultado esperado | Archivo |
|---|---|---|---|
| Acceso administrativo sin autenticación | GET /api/v1/admin/users | HTTP 401 | RoleAccessTest.php |
| Acceso administrativo con rol cliente | GET /api/v1/admin/users | HTTP 403 | RoleAccessTest.php |
| Consulta del catálogo | GET /api/v1/products | HTTP 200 | CatalogTest.php |
| Agregar artículo al carrito | POST /api/v1/cart/items | HTTP 201 | CartTest.php |
| Preparar un pedido | POST /api/v1/orders/prepare | Creación del pedido y reserva de inventario | OrderTest.php |
| Cierre de sesión | POST /api/v1/auth/logout | Revocación del token de acceso | AuthTest.php |

## 8. Procedimiento de verificación

1. Preparar el entorno de pruebas.
2. Seleccionar el módulo o suite que se desea verificar.
3. Ejecutar el comando correspondiente.
4. Comprobar los resultados y aserciones.
5. Registrar el resultado obtenido en el documento de pruebas.
6. En caso de detectar un defecto, documentarlo y realizar una nueva ejecución después de aplicar la corrección.
7. Ejecutar la suite completa para verificar que los cambios no introduzcan regresiones.

## 9. Criterios de aceptación

- Las pruebas deben finalizar satisfactoriamente.
- Las respuestas HTTP deben corresponder con el comportamiento esperado.
- Los cambios en la base de datos deben respetar las reglas de negocio.
- Los usuarios no autorizados no deben acceder a recursos restringidos.
- Las operaciones repetidas no deben generar inconsistencias cuando se requiere idempotencia.

## 10. Integración continua

GitHub Actions ejecuta automáticamente las pruebas del backend de acuerdo con los eventos configurados en `.github/workflows/backend-ci.yml`.

Los resultados pueden consultarse desde la sección Actions del repositorio y mediante los reportes JUnit generados durante la ejecución.

## 11. Documentación y evidencias

- Documento de casos de prueba: URL_DEL_EXCEL
- Evidencias de ejecución: URL_DE_EVIDENCIAS
- Manual de usuario: URL_DEL_MANUAL

## 12. Limitaciones

Las pruebas automatizadas del backend validan los componentes de Laravel, las rutas de la API, las reglas de negocio y la persistencia de datos.

Algunos servicios externos se simulan para garantizar ejecuciones controladas y reproducibles.

Los flujos completos a nivel de API no acreditan por sí mismos la integración real con Angular, los pagos reales mediante Shopify ni el despliegue del backend en producción.