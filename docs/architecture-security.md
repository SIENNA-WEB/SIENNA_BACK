# S2-23 — Arquitectura, patrones de diseño y seguridad

## 1. Arquitectura del sistema

SIENNA utiliza una arquitectura cliente-servidor, separando la interfaz de usuario, la lógica de negocio y la persistencia de datos.

| Componente | Tecnología | Responsabilidad |
|---|---|---|
| Frontend | Angular | Interfaz de usuario y consumo de la API REST. |
| Backend | Laravel | Procesamiento de solicitudes, validaciones y lógica de negocio. |
| Base de datos | MySQL | Persistencia de información. |
| Plataforma comercial | Shopify | Checkout y procesamiento externo de pagos. |

La comunicación entre Angular y Laravel se realiza mediante solicitudes HTTP y respuestas JSON.

## 2. Patrones de diseño y arquitectura

### 2.1. MVC — Model, View, Controller

El patrón MVC permite separar las responsabilidades relacionadas con los datos, la presentación y el procesamiento de solicitudes.

En SIENNA, Laravel utiliza modelos y controladores, mientras que Angular se encarga de la presentación mediante una arquitectura frontend independiente.

**Ubicación:**

- `app/Models/Product.php`
- `app/Models/Order.php`
- `app/Models/User.php`
- `app/Http/Controllers/ProductController.php`
- `app/Http/Controllers/OrderController.php`
- `routes/api.php`

**Justificación:**

Permite mantener separadas las operaciones de acceso a datos, el procesamiento de solicitudes y la presentación de información, facilitando el mantenimiento del sistema.

### 2.2. Service Layer

La capa de servicios encapsula procesos de negocio que requieren múltiples operaciones, validaciones, transacciones o comunicación con servicios externos.

**Ubicación:**

- `app/Services/OrderService.php`
- `app/Services/ReservationService.php`
- `app/Services/CheckoutService.php`
- `app/Services/ShopifyService.php`
- `app/Services/OrderPaymentService.php`
- `app/Services/ShopifyWebhookService.php`

**Justificación:**

Evita concentrar toda la lógica de negocio en los controladores y permite reutilizar operaciones desde diferentes componentes, incluyendo comandos de consola y tareas programadas.

El acceso a datos se realiza mediante Eloquent ORM, utilizando el patrón Active Record. Actualmente no se implementa una capa Repository independiente.

### 2.3. Chain of Responsibility — Cadena de responsabilidad

Laravel utiliza una cadena de middleware para procesar solicitudes antes de que estas lleguen a los controladores.

**Ubicación:**

- `app/Http/Middleware/RoleMiddleware.php`
- `app/Http/Middleware/ActiveUserMiddleware.php`
- `bootstrap/app.php`
- `routes/api.php`

**Justificación:**

Permite comprobar la autenticación, el estado de la cuenta y los permisos del usuario de manera independiente. Una solicitud puede ser rechazada antes de ejecutar la operación solicitada.

### 2.4. Inyección de dependencias

Laravel proporciona un contenedor de servicios que permite resolver las dependencias requeridas por controladores y servicios.

Esta técnica facilita la separación de responsabilidades, la sustitución de componentes y las pruebas automatizadas.

### 2.5. Strategy

Actualmente no se implementa explícitamente el patrón Strategy para los mecanismos de recuperación de cuentas.

La recuperación mediante correo electrónico se encuentra separada de la integración propuesta mediante OTP. Una implementación formal de Strategy podrá evaluarse cuando se aprueben los mecanismos adicionales de recuperación.

## 3. Seguridad

### 3.1. Autenticación y autorización

- Autenticación mediante Laravel Sanctum.
- Uso de tokens Bearer.
- Restricción de operaciones mediante roles.
- Verificación de cuentas activas.
- Revocación de tokens y administración de sesiones.
- Uso de Policies para comprobar permisos sobre recursos.

### 3.2. Prevención de IDOR

Las operaciones sobre pedidos, favoritos, carritos y otros recursos privados deben comprobar que pertenecen al usuario autenticado o que este cuenta con los permisos necesarios.

No se considera suficiente conocer el identificador de un recurso para acceder a él.

### 3.3. Validación de datos

Se utilizan Form Requests y validaciones de Laravel para comprobar los datos recibidos por la API.

**Ubicación:** `app/Http/Requests/`.

Las validaciones incluyen tipos de datos, longitudes, campos obligatorios, cantidades, precios y existencia de registros relacionados.

### 3.4. CSRF y CORS

La API utiliza autenticación mediante tokens Bearer enviados en el encabezado Authorization.

Las rutas autenticadas exclusivamente mediante estos tokens no dependen del envío automático de cookies de sesión, por lo que presentan un modelo de protección CSRF diferente al de las aplicaciones web tradicionales.

La configuración CORS deberá restringir los orígenes autorizados en el entorno de despliegue.

### 3.5. Rate limiting

Las rutas públicas de autenticación y recuperación cuentan con restricciones de frecuencia mediante el middleware throttle de Laravel.

Los límites específicos de recuperación OTP deberán completarse antes de habilitar esta funcionalidad.

### 3.6. Protección de secretos

Las credenciales de la base de datos, Shopify y otros proveedores deben almacenarse mediante variables de entorno.

El archivo `.env` no debe incorporarse al repositorio. El archivo `.env.example` contiene únicamente ejemplos y nombres de variables.

### 3.7. Seguridad de pagos

- Verificación de la firma HMAC de webhooks de Shopify.
- Control de eventos duplicados.
- Validación de moneda, importes y artículos.
- Procesamiento mediante transacciones de base de datos.
- Confirmación del pago antes del descuento definitivo de inventario.
- Control de transiciones de estado de los pedidos.

### 3.8. Seguridad de contraseñas

- Almacenamiento mediante hashing.
- Validación de credenciales.
- Tokens temporales para recuperación mediante correo electrónico.
- Revocación de sesiones después del restablecimiento de contraseña.

## 4. Pruebas y evidencias

El proyecto dispone de pruebas automatizadas para autenticación, autorización, catálogo, inventario, favoritos, carrito y validación de solicitudes.

Los resultados deberán obtenerse mediante:

```bash
php artisan test
```

Las evidencias incluirán los resultados de ejecución y capturas de los componentes descritos en este documento.

## 5. Limitaciones y actividades pendientes

- Validar la configuración CORS del entorno de producción.
- Completar las pruebas de seguridad e integración de las funcionalidades recientes.
- Validar los mecanismos adicionales de recuperación de cuentas.
- Comprobar el procesamiento de pagos mediante transacciones reales de prueba en Shopify.
- Confirmar la configuración de secretos y HTTPS durante el despliegue.