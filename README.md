# SiennaWork — Backend (Laravel) | SIENNA_BACK

**Universidad Tecnológica de Torreón** · Formulación de Proyectos de Tecnología · Equipo 3 · Unidad 3  
**Responsables:** Natalia Anile Díaz Alvarado y Juan Miguel Hinojos Gutiérrez (Mike)  
**Actualizado:** 06 de Diciembre de 2026  
**Repositorio backend:** [SIENNA_BACK](https://github.com/SIENNA-WEB/SIENNA_BACK) · **Frontend/documentación principal:** [SIENNA_FRONT](https://github.com/SIENNA-WEB/SIENNA_FRONT).

> Este README conserva la documentación académica de las Unidades 1 y 2 e incorpora los avances técnicos de la Unidad 3. El backend dispone de autenticación, autorización por roles, catálogo, inventario, favoritos, carrito, preferencias, outfits, pedidos, reservas e integración con Shopify. Algunas funcionalidades todavía requieren pruebas de integración, validación de proveedores externos y despliegue en staging.
>
> Para consultar la instalación, configuración, endpoints y operación actual del backend, revisar el [Manual técnico del backend](docs/backend-guide.md).
>
> Para consultar los procedimientos de ejecución, documentación y resultados de las pruebas, revisar el apartado [Pruebas y aseguramiento de calidad](#14-pruebas-y-aseguramiento-de-calidad).

## Índice

1. [Contexto, objetivos y alcance](#1-contexto-objetivos-y-alcance)
2. [Tecnologías y estado comprobable](#2-tecnologías-y-estado-comprobable)
3. [Instalación y configuración local](#3-instalación-y-configuración-local)
4. [Arquitectura y responsabilidades](#4-arquitectura-y-responsabilidades)
5. [Modelo de datos, DER y diccionario](#5-modelo-de-datos-der-y-diccionario)
6. [Reglas de negocio y API prevista](#6-reglas-de-negocio-y-api-prevista)
7. [Git/GitHub: justificación, workflow y seguridad](#7-gitgithub-justificación-workflow-y-seguridad)
8. [Pruebas y verificación](#8-pruebas-y-verificación)
9. [Evidencias y cobertura de la rúbrica](#9-evidencias-y-cobertura-de-la-rúbrica)
10. [Continuidad técnica y conclusión](#10-continuidad-técnica-y-conclusión)
11. [Unidad 3: estado técnico y alcance](#11-unidad-3-estado-técnico-y-alcance)
12. [API, migraciones e integración](#12-api-migraciones-e-integración)
13. [Seguridad y patrones de diseño](#13-seguridad-y-patrones-de-diseño)
14. [Pruebas y aseguramiento de calidad](#14-pruebas-y-aseguramiento-de-calidad)
15. [Riesgos, defectos y metodología](#15-riesgos-defectos-y-metodología)
16. [Despliegue, logging y manual operativo](#16-despliegue-logging-y-manual-operativo)
17. [Trazabilidad con la rúbrica U3](#17-trazabilidad-con-la-rúbrica-u3)

---

## 1. Contexto, objetivos y alcance

SiennaWork es una plataforma web diseñada para que una tienda de ropa publique prendas, variantes (talla/color), precios y disponibilidad; permita al cliente seleccionar, pagar en línea y recoger el pedido en una sola sucursal; y ofrezca a personal y administradores pantallas y funciones autorizadas para gestionar la operación. El problema, justificación, doce objetivos específicos, **33 RF**, **11 RNF**, 12 riesgos, metodología Scrum/Kanban, backlog histórico de 82 tareas y cronograma original hasta el **15/12/2026** están desarrollados en [README académico de SIENNA_FRONT](https://github.com/SIENNA-WEB/SIENNA_FRONT#11-problemática).

### 1.1 MVP y límites

- **Cliente:** registro/sesión, catálogo, variantes, filtros, preferencias, carrito, checkout, pago, folio e historial de pickup.
- **Personal de tienda:** consulta y preparación de pedidos, confirmación de listo/entrega, actualización de existencias **cuando el rol lo permita**.
- **Administrador:** productos, variantes, inventario, pedidos, usuarios/roles y **consulta de pagos**.
- **Exclusiones:** envío a domicilio, operación multisucursal y motor avanzado de machine learning.
- **Servicio de pagos:** Shopify, mediante checkout externo y confirmación de pagos por webhooks. Las pruebas integrales permanecen pendientes.

La Unidad 2 pide prototipos, maquetado, documentación integrada, justificación y flujo Git, repositorios con evidencias, arquitectura, casos de uso UML, DER y diccionario. El backend aporta el **diseño técnico y la base inicial**; la maquetación real se documenta en [SIENNA_FRONT](https://github.com/SIENNA-WEB/SIENNA_FRONT), donde constan el responsive, las capturas y cuatro PR integrados.

### 1.2 Equipo responsable y aportaciones

| Integrante | Rol vigente | Actividades desarrolladas para SiennaWork |
|---|---|---|
| **Natalia Anile Díaz Alvarado** | Scrum Master, líder técnica e integración | Coordinación de Unidad 2, organización de SIENNA_FRONT y SIENNA_BACK, documentación del workflow Git/GitHub, base de Angular, integración del informe, revisión de diagramas y control de entregables. |
| **Juan Miguel Hinojos Gutiérrez (Mike)** | Product Owner, frontend responsive, backend y base de datos | Definición del alcance pickup, preparación del proyecto Laravel, modelado DER y diccionario, documentación de Unidad 1 en el README, desarrollo responsive de Angular y revisión técnica del proyecto. |

La tabla presenta las responsabilidades de **Natalia y Mike** en la etapa actual. La autoría de artefactos históricos y los resultados de pruebas se respaldarán con sus archivos o evidencias correspondientes.

---

## 2. Tecnologías y estado comprobable

| Elemento | Tecnología declarada | Estado y alcance real |
|---|---|---|
| Framework API | Laravel 13 | Requisito `^13.17` en `composer.json`; el README histórico reporta 13.44.1 localmente. |
| Lenguaje | PHP 8.4 en el README inicial | Versión 8.4.27 utilizado durante el desarrollo. |
| Dependencias | Composer | Dependencias instaladas. |
| Base de datos | MySQL | 	Migraciones, modelos y seeders implementados. |
| Autenticación | Laravel Sanctum `^4.0` | Autenticación, roles, sesiones, recuperación por correo y MFA. |
| API | Laravel Routes / Controllers | 74 rutas registradas al 4 de diciembre de 2026. |
| Cliente HTTP | Angular 22 en repositorio separado | Frontend independiente, integración parcial. |
| Pagos | Shopify | Checkout, recepción de webhooks y procesamiento implementados; validación integral pendiente. |

La presencia de clases, rutas o migraciones acredita artefactos de código, no operación en servidor. La disponibilidad de endpoints, persistencia, controles de acceso, compra completa y pruebas funcionales se limita a lo que se describe y evidencia en los apartados de Unidad 3.

---

## 3. Instalación y configuración local

### 3.1 Requisitos

Para ejecutar el backend de SiennaWork en un entorno local se requiere PHP compatible con las dependencias definidas en composer.json, Composer, MySQL y Git.

Durante el desarrollo se utilizó PHP 8.4.27 y Laravel 13.44.1. Para establecer la conexión con MySQL es necesario contar con la extensión pdo_mysql habilitada en PHP.

### 3.2 Instalación limpia

```bash
# Dentro del repositorio SIENNA_BACK
composer install

# Crear una configuración local a partir de una plantilla sin secretos
cp .env.example .env

# Generar clave de Laravel de forma local
php artisan key:generate

# Configurar las credenciales de MySQL en .env
# y crear la base de datos antes de continuar

# Ejecutar migraciones
php artisan migrate

# Ejecutar servidor de desarrollo
php artisan serve
```

Abrir `http://127.0.0.1:8000`. En Windows PowerShell, en lugar de `cp` también puede utilizarse `Copy-Item .env.example .env`. La ruta raíz de Laravel puede no exponer una página de API; la respuesta de `/` no sustituye comprobar `php artisan route:list` y los endpoints efectivamente desarrollados.

### 3.3 Configuración de MySQL (no contienen credenciales reales)

Para establecer la conexión con MySQL, configurar en el archivo **local** `.env` los parámetros correspondientes. El siguiente bloque es una **plantilla ilustrativa** y no contiene credenciales reales.


```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sienawork
DB_USERNAME=usuario_local
DB_PASSWORD=REEMPLAZAR_SOLO_EN_ENV_LOCAL
```

No publicar valores reales. Durante la Unidad 3 se verificó la conectividad con MySQL y la aplicación de las migraciones mediante los comandos `php artisan migrate` y `php artisan migrate:status`.

Antes de ejecutar migraciones en otros entornos, verificar la configuración de la base de datos y disponer de un respaldo cuando existan datos persistentes.

### 3.4 Diagnóstico básico

```bash
php artisan route:list
php artisan config:show database
php artisan about
```

Comprobar que no aparezcan secretos en terminales, capturas o PR. Estos comandos son orientativos; **no hay registros de sus salidas verificados aquí**.

### 3.5 Health Check

Se implementó un endpoint público que permite comprobar la disponibilidad del backend mediante una solicitud HTTP.

* Método: GET.
* Ruta: /api/health.
* URL local: http://127.0.0.1:8000/api/health.
* Código de respuesta esperado: 200 OK.
* Cuerpo de respuesta: {"status":"ok"}.

El endpoint se encuentra definido en routes/api.php y fue probado mediante Postman, obteniendo una respuesta satisfactoria.

Esta comprobación permite verificar la disponibilidad del backend, pero no valida el funcionamiento de la base de datos ni de las operaciones del negocio.

### 3.6 Configuración CORS

Se configura CORS mediante `config/cors.php`, usando `FRONTEND_URL` para limitar los orígenes permitidos. Admite varios orígenes separados por comas; en producción debe contener el origen exacto del frontend, sin ruta.

* Origen local por defecto: http://localhost:4200.
* Rutas permitidas: api/* y sanctum/csrf-cookie.
* Credenciales permitidas: sí.

La configuración fue verificada mediante Postman, enviando una solicitud con el encabezado Origin correspondiente al entorno de desarrollo de Angular y obteniendo los encabezados Access-Control-Allow-Origin y Access-Control-Allow-Credentials esperados.

La prueba de integración directamente desde Angular permanece pendiente.

---

## 4. Arquitectura y responsabilidades

SiennaWork contempla una arquitectura desacoplada:

```mermaid
flowchart LR
  subgraph CLIENTE[Dispositivos y perfiles]
    BROWSER[Cliente / Personal / Administrador]
  end
  subgraph FRONT[SIENNA_FRONT - Angular]
    UI[Interfaz Angular responsiva]
    ROUTER[Rutas y navegación Angular]
    HTTP[Cliente HTTP / API]
  end
  subgraph BACK[SIENNA_BACK - Laravel]
    ROUTES[Rutas API]
    AUTH[Sanctum y middleware active/role]
    SERVICES[Controladores y servicios de negocio]
    ORM[Modelos Eloquent y migraciones]
  end
  DB[(MySQL)]
  PAY[Shopify]
  BROWSER --> UI
  UI --> ROUTER
  ROUTER --> HTTP
  HTTP -.->|Integración pendiente| ROUTES
  ROUTES --> AUTH
  AUTH --> SERVICES
  SERVICES --> ORM
  ORM --> DB
  SERVICES -->|Checkout externo| PAY
  PAY -->|Webhooks| ROUTES
```

[Fuente editable de la arquitectura](docs/diagramas/ARQUITECTURA_SiennaWork.mmd).

### 4.1 Módulos y límites de confianza

| Módulo | Responsabilidad que debe asumir Laravel | RF de Unidad 1 |
|---|---|---|
| Autenticación y perfiles | Comprobar credenciales seguras, sesión y autorización de Cliente/Personal/Admin | RF-01 a RF-04; RF-32 |
| Catálogo / variantes | Consultar activos, categorías, tallas, colores y datos reales; gestionar CRUD solo autorizado | RF-05 a RF-10; RF-29 y RF-30 |
| Inventario | Calcular disponible, impedir existencias negativas, registrar movimientos autorizados | RF-11, RF-28, RF-30 |
| Personalización | Administrar preferencias, favoritos, vistas y consultas “Para ti” con reglas simples | RF-12 a RF-16 |
| Carrito | Gestionar variante, cantidad y subtotal recalculado desde servidor | RF-17 y RF-18 |
| Checkout / pago | Validar stock, iniciar reserva, registrar respuesta verificable y confirmar compra de manera idempotente | RF-19 a RF-22 |
| Pedidos pickup | Exponer pedidos por permisos, gestionar estados y bitácora de cambios | RF-23 a RF-27; RF-31 |
| Pagos administrativos | Mostrar referencia y resultado a perfiles autorizados, sin procesar tarjetas en la aplicación | RF-33 |

**Requisitos no funcionales prioritarios:** RNF-04 (integridad inventario), RNF-05 (permisos), RNF-06 (contraseñas con hash), RNF-07 (integridad transaccional), RNF-08 (separación de capas), RNF-11 (mensajes controlados). No atribuir cumplimiento de estos controles a una simple descripción del diseño.

### 4.2 Contrato de integración Angular–Laravel

Se propone comunicación HTTP(S) con JSON y permisos evaluados **en Laravel**, independientemente de que Angular esconda una opción. Toda operación que afecte dinero, stock, usuario o estado debe validarse en el servidor. Los códigos `400/422`, `401`, `403`, `404`, `409` y `500` son ejemplos de convenciones REST a definir, **no evidencia de respuestas ya implementadas**.

---

## 5. Modelo de datos, DER y diccionario

### 5.1 Modelo visual vigente v2.1

![DER de SiennaWork actualizado](docs/diagramas/DER_SiennaWork_actualizado.png)

[Fuente editable](docs/diagramas/DER_SiennaWork_editable.mmd). Las cardinalidades y restricciones deben validarse contra migraciones antes de considerar final el diseño físico.

### 5.2 Entidades modeladas (21)

| Dominio | Entidades | Propósito |
|---|---|---|
| Usuarios / preferencias | Roles, Usuario, Preferencias, Favoritos, VistaReciente | Autorización y personalización |
| Catálogo | Categoría, Etiquetas, Producto, Producto_Etiquetas, Variantes, ImagenProducto | Productos, combinaciones e imágenes |
| Stock | Inventario, Movimiento | Existencias y movimientos auditables |
| Compra | Carrito, LineaCarrito, IntentoCompra, Reservas | Selección, validación y apartados |
| Venta / seguimiento | Pedido, LineaPedido, HistorialEstado, Pago | Confirmación, líneas, estados y pagos |

La **referencia de todos los campos, tipos SQL, PK/FK, nulos, `UNIQUE` y `CHECK`** está transcrita de forma sustantiva en el [capítulo 8.2 del README académico principal](https://github.com/SIENNA-WEB/SIENNA_FRONT#82-diccionario-completo-de-las-21-entidades) y en el Word anexado al repositorio frontend. Es la misma versión de datos compartida entre ambas capas; no se mantiene un diccionario divergente en backend.

### 5.3 Cambios aprobados

- `Pedido.Id_pedido` funciona como **folio** de recolección; el prefijo visual es una representación opcional de ese mismo ID.
- `Pedido.FechaPedido`: `DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP` en el modelo aprobado.
- `Producto.Activo`: `BOOLEAN NOT NULL DEFAULT TRUE` en el modelo aprobado.

La descripción anterior es una **decisión de esquema**; el repositorio ya contiene migraciones de dominio, pero su estado aplicado no se certifica aquí. En el código se observan `products.active` y `orders.ordered_at`; cotejar su correspondencia con `Producto.Activo` y `Pedido.FechaPedido` del diccionario/modelo aprobado, además de revisar convenciones y relaciones. Las variaciones de nombres entre el informe de Unidad 1 y la nueva versión deben resolverse antes de considerar final la persistencia. El antiguo diseño planteaba `EventoPago`; **no forma parte de las 21 entidades vigentes**. No agregarlo sin nueva decisión.

### 5.4 Reglas de integridad a implementar

1. `Existencia >= 0`, `Reservado >= 0` y `Reservado <= Existencia`.
2. `Variantes.Precio >= 0`, cantidades de líneas/reservas/movimientos positivas, identificadores únicos cuando corresponda.
3. Claves foráneas entre usuarios, productos, variantes, intentos, reservas, pedidos y pagos; impedir referencias huérfanas.
4. Carrito no contiene dos filas con la misma pareja `(carrito_id, variante_id)`.
5. Clave de idempotencia única evita confirmar repetidamente el mismo intento; el pago real exige verificación externa.
6. `HistorialEstado` registra estado, usuario (o sistema) y fecha; solo se admiten cambios autorizados.
7. Un pago rechazado o pendiente **no es un pedido confirmado**.

---

## 6. Reglas de negocio y API prevista

### 6.1 Recorrido de compra pickup

```mermaid
sequenceDiagram
  actor Cliente
  participant A as Angular
  participant L as Laravel (previsto)
  participant DB as MySQL (pendiente)
  participant P as Pasarela (sin seleccionar)
  Cliente->>A: Elegir variantes y confirmar carrito
  A->>L: Intentar checkout (petición futura)
  L->>DB: Validar disponibilidad y reserva temporal
  L->>P: Iniciar cobro (futuro)
  P-->>L: Resultado autenticado / por verificar
  alt Cobro aprobado
    L->>DB: Registrar pedido, líneas, pago y estado
    L-->>A: Id_pedido (folio), estado Recibido
  else Rechazado / incierto
    L->>DB: Liberar o conciliar reserva
    L-->>A: No confirmar pedido
  end
```

El retorno del navegador no basta para aceptar un pago. El proveedor específico aún está pendiente. Una reserva temporal no representa venta realizada. Para el MVP se contempla **una sola sucursal**, sin gastos de envío ni logística multi-sucursal.

### 6.2 Estados del pedido

`Recibido → En preparación → Listo para recoger → Entregado`.

La transición requiere permisos del actor, existencia de pedido confirmado y bitácora en `HistorialEstado`. El personal debe verificar `Id_pedido` como folio al entregar. Las reglas de cancelación, devolución y expiración no se asumen hasta definirse explícitamente.

### 6.3 Contrato de referencia y rutas existentes

Esta tabla es **propuesta de contrato**, útil para distribuir trabajo y relacionar pantallas. **No afirmar que estas rutas ya existen**:

| Método | Ruta ilustrativa | Operación futura | Perfil |
|---|---|---|---|
| POST | `/api/registro` | Registrar cuenta | Público |
| POST | `/api/login` | Iniciar sesión | Público |
| GET | `/api/productos` | Productos activos y filtros | Público/cliente |
| GET | `/api/productos/{id}` | Detalle, variantes y disponibilidad | Público/cliente |
| GET/POST | `/api/carrito` | Consultar/agregar variantes | Cliente |
| POST | `/api/checkout` | Intento de compra y pago seguro | Cliente |
| GET | `/api/mis-pedidos` | Historial y estado propio | Cliente |
| GET | `/api/pedidos-pickup` | Bandeja operativa | Personal/Admin |
| PATCH | `/api/pedidos/{id}/estado` | Cambiar estado autorizado | Personal/Admin |
| PATCH | `/api/inventario/{varianteId}` | Ajustar existencia con permiso | Personal autorizado/Admin |
| GET/POST/PATCH | `/api/admin/productos` | Administración de catálogo | Admin |
| GET/PATCH | `/api/admin/usuarios` | Consulta y gestión de roles | Admin |
| GET | `/api/admin/pagos` | Solo consulta de pagos | Admin |

**Previo a la implementación:** definir contratos JSON con campos y errores, autenticación elegida, validadores, rutas y pruebas; cotejar con Figma y el diccionario vigente. No almacenar datos de tarjeta ni secretos en repositorios.

**Actualización del código local:** `routes/api.php` ya declara rutas para salud, registro/login/logout con Sanctum, perfil, catálogo, disponibilidad, favoritos y carrito. Las rutas implementadas se inventarían en §12; la tabla anterior sigue siendo un contrato de referencia y no debe leerse como evidencia de que checkout, pedidos, pagos o módulos administrativos existan.

---

## 7. Git/GitHub: justificación, workflow y seguridad

### 7.1 Razón de las herramientas

**Git** permite commits atómicos, ramas aisladas, historial y recuperación; **GitHub** aporta colaboración trazable, PR, revisión cruzada y vínculos a tareas. Dos repositorios permiten separar versiones, dependencias y despliegues de Angular/Laravel. La Unidad 2 evalúa no solo la explicación, sino las **evidencias de uso real**; esas deben adjuntarse una vez verificadas.

### 7.2 Procedimiento acordado

| Fase | Práctica esperada | Prueba documental |
|---|---|---|
| Inicio | Revisar ticket/requisito, actualizar main | Tarea y rama vinculada |
| Desarrollo | Rama `feat/`, `fix/` o `docs/`; commits claros | URL de rama y commits reales |
| Verificación | Probar PHP/Laravel; verificar secretos y formato | Resultado de comandos y capturas |
| Pull Request | Abrir PR a `main` con descripción, RF y pruebas | URL PR y revisor |
| Revisión | Revisor distinto del autor valida cambios y pide correcciones | Comentarios/resolución del PR |
| Integración | Merge con pruebas correctas; registrar cambios | Historial y README actualizados |

Ramas de ejemplo: `feat/U2-XX-pedidos`, `fix/U2-XX-auth`, `docs/U2-16-readme`. Commits sugeridos: `feat(back): agregar modelo de productos [U2-XX]`. No interpretar los ejemplos como commits existentes.

```bash
git checkout main
git pull --ff-only origin main
git switch -c docs/U2-16-readme-back
git status
git diff --check
git add README.md docs/
git commit -m "docs(back): documentar arquitectura y trazabilidad [U2-16]"
git push -u origin docs/U2-16-readme-back
```

Después abrir PR en GitHub, describir alcance, comandos realmente ejecutados, impacto en modelo o API, enlaces a diagramas y solicitar revisión. Resolver conflictos manualmente y volver a ejecutar pruebas; no forzar `main`.

### 7.3 `.gitignore`, secretos y permisos

El `.gitignore` de Laravel debe omitir `/vendor/`, `.env`, `.env.*` privados, logs locales y archivos generados; conservar `.env.example` y archivos fuente de migraciones. `composer.lock` debe mantenerse versionado en una aplicación salvo justificación distinta. No subir tokens de proveedor, contraseñas reales ni bases con datos personales. Verificar controles de acceso en GitHub; **no se afirma que `main` tenga protección activada** ni que todos los colaboradores hayan aceptado invitación.

Si hay cambios simultáneos en Angular y Laravel, vincular ambos PR, fijar contrato de API primero y registrar pruebas cruzadas. Si un secreto se expone, rotarlo y revisar historial antes de continuar.

### 7.4 Plantilla de PR

```markdown
## Objetivo y tarea
U2-XX / RF-XX.

## Cambios técnicos
Archivos, modelos, migraciones, endpoints y compatibilidad frontend.

## Validaciones reales
Comandos + resultados, errores conocidos y capturas.

## Seguridad y datos
Sin secretos; actualización de diccionario/DER si aplica.

## Revisión y riesgos
Revisor diferente del autor; pendiente de aprobación documentada.
```

### 7.5 Estado de colaboración y evidencia

**Organización:** [SIENNA-WEB](https://github.com/SIENNA-WEB). El profesor figura como miembro según la captura proporcionada; el equipo confirmó su acceso a `SIENNA_FRONT` y `SIENNA_BACK`.

**SIENNA_BACK:** el historial local de `main` muestra que el 04/12/2026 se integraron PR [#19 — favoritos](https://github.com/SIENNA-WEB/SIENNA_BACK/pull/19), [#20 — carrito](https://github.com/SIENNA-WEB/SIENNA_BACK/pull/20), [#21 — multimedia](https://github.com/SIENNA-WEB/SIENNA_BACK/pull/21), [#22 — pruebas automatizadas](https://github.com/SIENNA-WEB/SIENNA_BACK/pull/22) y [#23 — contrato API](https://github.com/SIENNA-WEB/SIENNA_BACK/pull/23). El reporte JUnit incluido registra 72 tests/335 aserciones. La PR #23 añadió rutas de Sprint 2, pero varios controladores aún responden 501; la integración MySQL/E2E y despliegue no se infieren del merge.

**SIENNA_FRONT:** cuatro PR integrados con autoría de Natalia y Mike: [#1 — Base Angular](https://github.com/SIENNA-WEB/SIENNA_FRONT/pull/1), [#2 — Catálogo y detalle](https://github.com/SIENNA-WEB/SIENNA_FRONT/pull/2), [#3 — Carrito y checkout](https://github.com/SIENNA-WEB/SIENNA_FRONT/pull/3) y [#4 — Personal y Administración](https://github.com/SIENNA-WEB/SIENNA_FRONT/pull/4). Sus aprobaciones fueron confirmadas por el equipo; para revisar quién las otorgó, consultar **Reviews** de cada solicitud.

Se mantiene el principio de revisión cruzada y el manejo de secretos. No se da por aplicada una protección técnica a `main` sin comprobar las reglas en GitHub.

## 8. Pruebas y verificación

> **Antecedente histórico de Unidad 2:** este apartado conserva los resultados y el estado del proyecto durante los primeros sprints. Los resultados actualizados de las pruebas de Unidad 3 se encuentran en el [apartado 14](#14-pruebas-y-aseguramiento-de-calidad--unidad-3).

| Comprobación | Procedimiento de verificación | Estado |
|---|---|---|
| Proyecto Laravel / dependencias | `php artisan --version`, `composer validate` | El README de U2 reportaba Laravel 13.44.1 y dependencias locales instaladas; no se reejecutó en esta actualización |
| Rutas | `routes/api.php` | Rutas visibles en el código local; no se verificó un servidor activo |
| Health Check / CORS | Postman con origen permitido | El README previo reporta comprobaciones satisfactorias; no revalidadas en esta actualización |
| Migraciones | Revisar y ejecutar en MySQL aislado | Hay migraciones base y de dominio; el estado aplicado requiere `php artisan migrate:status` en entorno seguro |
| Autenticación, RBAC y ownership | Pest / feature tests | El reporte Sprint 1 registra cobertura de auth/tokens/roles y aislamiento de recursos; 72 tests totales, 335 aserciones |
| Inventario, catálogo, favoritos y carrito | Pest / feature tests | Incluidos en la suite reportada; ver [`testing-sprint-1.xml`](docs/testing-sprint-1.xml) |
| Checkout, pago y estados pickup | Entorno de prueba del proveedor, una vez acordado | Pendiente; rutas declaradas, controladores 501 y proveedor sin confirmar |
| Integración frontend–API | Levantar ambos servicios y ejecutar flujo conectado | Pendiente de evidencia E2E |
| MFA/OTP/recuperación/sesiones API | Feature tests del flujo completo | Pendiente; endpoints declarados, controladores 501 |
| Seguridad y secretos | Revisar `.gitignore`, entorno y configuración | Aplicar revisión final sin publicar `.env`, tokens ni datos personales |

**Precaución de ejecución:** `phpunit.xml` fuerza `DB_CONNECTION=mysql` y `DB_DATABASE=sienna_testing`, y `tests/TestCase.php` comprueba ambiente, driver y nombre. El reporte incluido registra una ejecución satisfactoria, pero antes de reproducirla hay que confirmar que `sienna_testing` es una base aislada y desechable; no apuntar pruebas con migraciones a una base de uso real.

Las pruebas funcionales no se dan por aprobadas con diagramas, mockups ni rutas propuestas. Cualquier prueba ejecutada debe registrarse con fecha, entorno, comandos, resultado y responsable.

---

## 9. Evidencias y cobertura de la rúbrica

### 9.1 Criterios específicos de Unidad 2 (nueve)

| Criterio | Aporte del backend | Evidencia principal |
|---|---|---|
| **Maquetado** | Diseño de contratos y futuras validaciones del servidor. | [Angular real y responsive](https://github.com/SIENNA-WEB/SIENNA_FRONT) y capturas en el README del frontend. |
| **Prototipado UX** | Reglas de actores, acceso y operación pickup. | [Figma Cliente](https://www.figma.com/design/GFbVn8tpvmo1YfpB0DiyC9/Sin-t%C3%ADtulo--Copia-?node-id=0-1) y [Figma Personal/Admin](https://www.figma.com/design/EOQtYpT5vCKTazwsHzTH8G/SIENNA-Personal-y-Admin?node-id=0-1). |
| **README U1 + U2** | Documentación técnica y enlace al informe principal. | [README académico integrado](https://github.com/SIENNA-WEB/SIENNA_FRONT). |
| **Justificación Git/GitHub** | Dos bases de código, trazabilidad e historial. | §7.1 y guía integrada en frontend. |
| **Workflow de ramas/PR** | Convenciones de ramas, revisión y seguridad. | §7.2–7.5 y PR reales de Angular. |
| **Configuración y accesos** | Instalación y archivos seguros; control de secretos. | §3 y §7; acceso docente confirmado por el equipo. |
| **Repositorio activo** | Inicialización de Laravel y README versionado. | [Commits de SIENNA_BACK](https://github.com/SIENNA-WEB/SIENNA_BACK/commits/main/); en frontend, PR #1–#4. |
| **Arquitectura/UML/DER** | Arquitectura y modelo propuestos. | §4–§5 y recursos de `docs/diagramas/`; cuatro casos UML en frontend. |
| **Diccionario** | Especificaciones de relaciones y restricciones. | [Diccionario de 21 entidades](https://github.com/SIENNA-WEB/SIENNA_FRONT#82-diccionario-completo-de-las-21-entidades). |

### 9.2 Criterios generales (seis)

Cumplimiento de las actividades, calidad, creatividad, presentación y orden, ortografía y responsabilidad se sustentan en el informe final y la matriz de U2. La **calificación y la fecha de entrega efectiva** corresponden al profesor y al comprobante de la plataforma académica; no se deducen de los commits.

### 9.3 Recursos y anexos

- [Informe académico final — README principal](https://github.com/SIENNA-WEB/SIENNA_FRONT) y [PDF formal en `docs/anexos`](https://github.com/SIENNA-WEB/SIENNA_FRONT/blob/main/docs/anexos/Informe_Final_Unidad2.pdf).
- [Figma Cliente definitivo](https://www.figma.com/design/GFbVn8tpvmo1YfpB0DiyC9/Sin-t%C3%ADtulo--Copia-?node-id=0-1); [Figma Personal y Administrador](https://www.figma.com/design/EOQtYpT5vCKTazwsHzTH8G/SIENNA-Personal-y-Admin?node-id=0-1).
- [Cuatro PR de frontend](https://github.com/SIENNA-WEB/SIENNA_FRONT/pulls?q=is%3Apr+is%3Aclosed), con revisiones aprobadas según el equipo.
- [DER visual de referencia](docs/diagramas/DER_SiennaWork_actualizado.png), [esquema Mermaid](docs/diagramas/DER_SiennaWork_editable.mmd) y [arquitectura Mermaid](docs/diagramas/ARQUITECTURA_SiennaWork.mmd).
- [Diccionario y diagramas UML en el frontend](https://github.com/SIENNA-WEB/SIENNA_FRONT/tree/main/docs).

---

## 10. Continuidad técnica y conclusión

Las siguientes actividades pertenecen a **la evolución del MVP**, no al alcance de maquetado documentado como resultado de Unidad 2:

1. Revalidar versiones y rutas con `php artisan --version` y `php artisan route:list` en el entorno de desarrollo actual.
2. Comparar las migraciones existentes con el **DER actualizado**; verificar relaciones, índices, datos semilla e integridad de existencias en base aislada.
3. Completar operaciones staff/admin y alinear contrato Angular/API; añadir MFA, recuperación segura y administración remota de sesiones si forman parte del alcance de entrega.
4. Implementar pedidos pickup, pago de prueba, webhook validado, idempotencia y autorización de propiedad antes de declarar integración comercial.
5. Ejecutar Pest solo con `sienna_testing` confirmado como base aislada; completar pruebas E2E entre frontend, backend y base de datos.

**Conclusión de Unidad 2.** La Unidad 2 dejó establecidas las bases documentales y de versionamiento de SiennaWork: **SIENNA_FRONT** incorpora pantallas navegables y responsive para los tres perfiles, mientras que **SIENNA_BACK** partió de Laravel y una especificación técnica que orientó el desarrollo. La sección de Unidad 3 actualiza el estado del código sin alterar ese antecedente.

---

## 11. Unidad 3: estado técnico y alcance

Durante la Unidad 3 se amplió la implementación del backend y se realizaron pruebas automatizadas y manuales para verificar sus funcionalidades.

| Componente | Estado actual | Limitaciones |
|---|---|---|
| Laravel / PHP | Backend desarrollado y ejecutado localmente con PHP 8.4.27 | Despliegue productivo pendiente |
| API | Autenticación, catálogo, inventario, favoritos, carrito, pedidos y operaciones administrativas | Integración completa con Angular pendiente |
| Seguridad | Sanctum, roles, sesiones, MFA y recuperación de contraseña | Validación integral de proveedores externos pendiente |
| Base de datos | Migraciones aplicadas y conectividad con MySQL verificada | Respaldos y recuperación productiva pendientes |
| Pagos | Checkout Shopify, reservas y procesamiento de webhooks | Flujos de pago validados mediante simulaciones; pago real pendiente |
| Automatización | Pruebas Pest y ejecución mediante GitHub Actions | Despliegue continuo no implementado |
| Monitoreo | Registro de solicitudes, errores y recursos locales | Monitoreo continuo en producción pendiente |

El alcance de negocio sigue siendo una tienda online con recolección de pedidos en una sola sucursal.

Los resultados y evidencias se encuentran en el [apartado 14](#14-pruebas-y-aseguramiento-de-calidad).

## 12. API, migraciones e integración

### 12.1 Rutas presentes en `routes/api.php`

| Método y ruta | Propósito | Middleware / estado |
|---|---|---|
| `GET /api/health`, `GET /api/v1/health` | Comprobación básica de disponibilidad | Público; respuesta declarada en código |
| `POST /api/v1/auth/register`, `POST /api/v1/auth/login` | Registro e inicio de sesión | Público, `throttle:5,1` |
| `GET /api/v1/auth/me`, `POST /api/v1/auth/logout` | Perfil autenticado y cierre del token actual | Sanctum; `/me` requiere `active` |
| `POST /api/v1/auth/forgot-password`, `POST /api/v1/auth/reset-password` | Recuperación/cambio de contraseña | Implementado y probado mediante notificaciones simuladas |
| `POST /api/v1/auth/mfa/verify`, `POST /api/v1/auth/otp/send`, `POST /api/v1/auth/otp/verify` | MFA y OTP | Implementado y validado mediante pruebas automatizadas. Servicio externo no habilitado |
| `POST /api/v1/auth/mfa/setup` | Preparar configuración MFA | Implementado y probado |
| `GET /api/v1/auth/sessions`, `DELETE /api/v1/auth/sessions/{id}` | Listado/revocación de sesiones | Listado y revocación implementados y probados |
| `GET /api/v1/user` | Consultar usuario autenticado | Sanctum y `active` |
| `GET /api/v1/categories`, `GET /api/v1/products`, `GET /api/v1/products/{id}` | Consulta de categorías/productos | Público |
| `GET /api/v1/variants/{id}/availability` | Consultar disponibilidad de variante | Público |
| `GET/POST /api/v1/favorites`, `DELETE /api/v1/favorites/{id}` | Consultar/agregar/quitar favoritos | Sanctum, usuario activo, rol `customer`; lógica implementada y cubierta por tests |
| `GET/POST /api/v1/cart`, `PATCH/DELETE /api/v1/cart/items/{id}` | Consultar y modificar carrito | Sanctum, usuario activo, rol `customer`; valida existencia, disponibilidad y totales |
| `POST /api/v1/orders/prepare`, `POST /api/v1/orders/{ref}/checkout`, `GET /api/v1/orders/{ref}/status`, `GET /api/v1/my/orders[/{id}]` | Preparación de compra, checkout y consulta de pedidos | Implementados y probados a nivel de API; checkout simulado |
| `GET /api/v1/staff/orders`, `PATCH /api/v1/staff/orders/{id}/ready`, `PATCH /api/v1/staff/orders/{id}/delivered` | Operación de pedidos pickup | Operaciones pickup implementadas y probadas |
| `GET/POST /api/v1/admin/products`, `PATCH /api/v1/admin/products/{id}`, `PATCH /api/v1/admin/inventory/{variantId}` | Administración de catálogo/inventario | Operaciones implementadas; validación según los casos registrados |
| `POST /api/webhooks/shopify/orders` | Webhook de pedidos Shopify | Validación de firma, procesamiento e idempotencia probados mediante eventos simulados |

Los endpoints funcionales no deben confundirse con las rutas declaradas a modo de contrato: `CheckoutController`, `OrderController`, `StaffOrderController`, `AdminProductController`, `AdminInventoryController`, `MfaController`, `OtpController`, `PasswordResetController`, `SessionController` y `ShopifyWebhookController` contienen métodos que abortan con HTTP 501. La colección de referencia está en [`docs/SIENA API v1.postman_collection.json`](docs/SIENA%20API%20v1.postman_collection.json); sus requests no implican que el endpoint ya esté implementado.

Para obtener la tabla del runtime: `php artisan route:list --path=api`. El resultado debe guardarse con fecha y commit; el listado estático no demuestra que la aplicación responda en red.

### 12.2 Migraciones y persistencia

El directorio `database/migrations` contiene 25 archivos: 4 de infraestructura Laravel/Sanctum y 21 asociados al dominio de SiennaWork. Algunas convenciones físicas del código (`products.active`, `orders.ordered_at`, entre otras) no usan exactamente los nombres lógicos del diccionario; documentar el mapeo y verificar columnas, claves y restricciones con [el DER y diccionario del frontend](https://github.com/SIENNA-WEB/SIENNA_FRONT#82-diccionario-completo-de-las-21-entidades). No ejecutar migraciones destructivas en datos compartidos.

Procedimiento seguro sugerido para desarrollo: confirmar conexión y nombre de base; usar una base desechable local; inspeccionar `php artisan migrate:status`; revisar el diff de migraciones; recién entonces aplicar `php artisan migrate`. Las credenciales se configuran solo en `.env` local, fuera del repositorio. La disponibilidad de tablas no prueba que cada endpoint persista correctamente.

### 12.3 Contrato pendiente

### 12.3 Integración pendiente

Las funcionalidades de sesiones, MFA, recuperación de contraseña, checkout, pedidos y procesamiento de webhooks cuentan con implementación en el backend.

La integración completa con Angular permanece pendiente debido a las diferencias identificadas entre el contrato de la API y los servicios utilizados por el frontend.

Las pruebas automatizadas del backend permiten validar las reglas de negocio de manera independiente, pero no sustituyen las pruebas integrales entre ambas aplicaciones.

## 13. Seguridad y patrones de diseño

### Controles presentes en código

- `auth:sanctum` protege endpoints de perfil, favoritos y carrito.
- Middleware `active` evita acceso de usuarios deshabilitados en grupos protegidos.
- Middleware `role:customer`, `role:employee` y `role:admin` delimita grupos por rol; los grupos de staff y admin requieren implementar sus operaciones.
- `throttle:5,1` limita intentos de registro/login según la configuración de Laravel.
- Las pruebas fuente incluyen rechazo de invitado/rol incorrecto, exclusión de usuario inactivo, tokens y un caso de propiedad de pedido.

Los tests de Sprint 1 cubren autenticación, tokens, roles y separación de datos en favoritos/carrito; el reporte se describe en §14. MFA, recuperación de contraseñas y listado/revocación remota de sesiones aún responden 501 en los controladores placeholder. Los controladores de pedido, checkout, staff y admin también responden 501, aunque las rutas tienen middleware de rol. Confirmar autorización de cada recurso del lado servidor; ocultar botones en Angular no basta.

### Patrones / decisiones de arquitectura

El proyecto utiliza la estructura MVC de Laravel: controladores HTTP, modelos Eloquent y rutas como puntos de entrada. Sanctum gestiona tokens personales y middleware aplica autenticación/autorización en el pipeline. Se describen como mecanismos/frameworks realmente usados, no como patrones de diseño propios. No afirmar Repository, Factory o arquitectura de servicios sin señalar clases y pruebas concretas.

Buenas prácticas de cierre: validación con Form Requests o reglas explícitas; contraseñas con hash de Laravel; secretos solo en variables de entorno; logs sin credenciales/tokens; HTTPS en entornos expuestos; controles de autorización por propiedad; y pruebas de entrada inválida, límites de tasa e inventario concurrente.

## 14. Pruebas y aseguramiento de calidad

Durante la Unidad 3 se realizaron pruebas para verificar el funcionamiento, la seguridad, la integración y la estabilidad del sistema SiennaWork.

### 14.1 Documentación de pruebas

- [Guía de ejecución de pruebas](./docs/TESTING.md)
- [Documento de pruebas del sistema](./docs/testing/Pruebas%20Sienna.xlsx)
- [Manual de usuario — Repositorio del frontend](https://github.com/SIENNA-WEB/SIENNA_FRONT)

El documento de pruebas incluye los casos de prueba, objetivos, precondiciones, procedimientos, resultados esperados y obtenidos, evidencias, estados, defectos identificados y correcciones realizadas.

### 14.2 Plan y clasificación de pruebas

| Tipo de prueba | Objetivo |
|---|---|
| Unitarias | Validar componentes y reglas específicas de manera aislada. |
| Funcionales | Verificar el comportamiento de los módulos y endpoints. |
| Integración | Comprobar la comunicación entre componentes, servicios y base de datos. |
| E2E a nivel de API | Validar flujos completos de negocio mediante solicitudes al backend. |
| Seguridad | Verificar autenticación, autorización, sesiones, validaciones y protección de recursos. |
| Administración | Validar operaciones y permisos administrativos. |
| Implementación | Comprobar la configuración y ejecución de los componentes del sistema. |
| Conectividad | Verificar la comunicación entre servicios. |
| Disponibilidad y recuperación | Comprobar la disponibilidad y recuperación local del backend. |
| Monitoreo y logging | Verificar el registro de solicitudes, errores y recursos del entorno. |
| Regresión | Comprobar que los cambios no afecten funcionalidades previamente validadas. |

### 14.3 Pruebas automatizadas del backend

Las pruebas del backend fueron desarrolladas utilizando Pest y las herramientas de testing de Laravel.

| Recurso | Ubicación |
|---|---|
| Pruebas unitarias | [tests/Unit](./tests/Unit) |
| Pruebas funcionales, integración y seguridad | [tests/Feature](./tests/Feature) |
| Flujos E2E a nivel de API | [EndToEndTest.php](./tests/Feature/EndToEndTest.php) |
| Administración y sesiones | [AdminSessionTest.php](./tests/Feature/AdminSessionTest.php) |
| Configuración de pruebas | [phpunit.xml](./phpunit.xml) |
| Configuración de integración continua | [backend-ci.yml](./.github/workflows/backend-ci.yml) |

### 14.4 Ejecución de pruebas

Antes de ejecutar las pruebas, verificar que la base de datos `sienna_testing` sea exclusiva del entorno de pruebas y se encuentre aislada de los datos de desarrollo y producción.

Para ejecutar la suite completa:

```bash
php artisan test
```

Para ejecutar únicamente las pruebas unitarias:

```bash
php artisan test --testsuite=Unit
```

Para ejecutar las pruebas Feature:

```bash
php artisan test --testsuite=Feature
```

Para ejecutar los flujos E2E a nivel de API:

```bash
php artisan test --filter=EndToEndTest
```

Para generar un reporte de resultados en formato JUnit:

```bash
php artisan test --log-junit testing-results.xml
```

Los procedimientos específicos por módulo, precondiciones y comandos adicionales se encuentran en la [guía de ejecución de pruebas](./docs/TESTING.md).

### 14.5 Resultados y evidencias

Como antecedente, el reporte de Sprint 1 registra 72 pruebas y 335 aserciones, sin errores ni fallos.

- [Reporte histórico de Sprint 1](./docs/testing-sprint-1.xml)

Durante la Unidad 3 se amplió la suite automatizada para incluir recuperación de contraseña, seguridad, pedidos, reservas, pagos, webhooks, administración, sesiones y flujos completos a nivel de API.

Los resultados actualizados, evidencias, estados y observaciones se encuentran en el documento de pruebas del sistema.

### 14.6 Integración continua

El proyecto utiliza GitHub Actions para automatizar la ejecución de pruebas del backend, verificar los cambios realizados en las ramas y generar reportes de resultados en formato JUnit.

- [Configuración del workflow Backend CI](./.github/workflows/backend-ci.yml)
- [Historial de ejecuciones de GitHub Actions](https://github.com/SIENNA-WEB/SIENNA_BACK/actions)
- [Pull Request de validación del backend](https://github.com/SIENNA-WEB/SIENNA_BACK/pull/51)

### 14.7 Alcance y limitaciones de la validación

Las pruebas del backend se realizaron en un entorno local y de integración continua. Los servicios externos se simularon cuando fue necesario para validar las reglas de negocio de manera controlada.

Los flujos de demostración del frontend y las pruebas automatizadas del backend no sustituyen la validación integral del sistema conectado en un entorno productivo.

Las limitaciones, pruebas pendientes, resultados parciales y bloqueos se encuentran documentados en el registro de pruebas.


## 15. Riesgos, defectos y metodología

| Riesgo | Probabilidad / impacto propuestos | Mitigación | Evidencia de cierre |
|---|---|---|---|
| Contrato Angular/API divergente | Alta / Alta | Acordar rutas, payloads, errores y auth; versionar el contrato | Prueba E2E y documento sincronizado |
| Stock inconsistente durante compras concurrentes | Media / Alta | Transacciones, bloqueo/validación atómica e idempotencia | Tests de concurrencia y rollback |
| Acceso a datos de otros clientes | Media / Alta | Policies/ownership por recurso y pruebas negativas | Caso cliente A/B aprobado |
| Cambios de BD incompatibles | Media / Alta | Revisar migración y respaldar antes de despliegue | Estado de migraciones y plan de reversión |
| MFA/pagos/proveedores no disponibles | Alta / Alta | Marcar bloqueo, no simular integración productiva | Evidencia de sandbox y callback verificable |
| Credenciales o datos sensibles expuestos | Baja / Alta | `.env` fuera de Git, rotación y logs sanitizados | Revisión de PR y configuración |

La rúbrica solicita revisión de metodología y riesgos por sprint. Los bloques de riesgo son propuestas; completar fechas reales, responsables, tablero, ceremonias, decisiones y riesgo residual únicamente con registros del equipo. No inventar dailies, reviews, aprobaciones o sprints concluidos.

Para PR, usar rama aislada, descripción, requisito/issue, pruebas reales, revisión cruzada, resolución documentada de conflictos y merge acordado. La rama `main` no se considera protegida sin evidencia de Rulesets/Branch protection.

### 15.1 Registro y gestión de defectos

Durante la Unidad 3 se registraron los defectos identificados durante las pruebas, sus causas, severidad, prioridad, correcciones y resultados de verificación.

El seguimiento se encuentra documentado en las hojas Registro de defectos y Registro de correcciones del documento de pruebas.

- [Registro de pruebas, defectos y correcciones](./docs/testing/Pruebas%20Sienna.xlsx)

Las correcciones del backend se encuentran versionadas mediante Git y se verifican mediante pruebas de regresión e integración continua.

## 16. Despliegue, logging y manual operativo

### Inspección inicial del catálogo Shopify

`php artisan shopify:catalog-dry-run` consulta Shopify Admin API, reporta productos, variantes, SKU, opciones, precios, inventario, URLs de imágenes y diferencias con el contrato actual del Front. No crea ni modifica datos del catálogo, y no descarga imágenes; consulta los SKU locales para reportar coincidencias. Ejecutarlo en el Droplet con la configuración de Shopify ya cacheada; no compartir ni mostrar valores de `.env`.

El Front actual exige SKU `SIENNA-<id>-V<n>`, una categoría Mujer/Hombre/Infantil, un tag `subcategoria:*` reconocido y el marcador interno `catalogo-sienna-v62`. El CSV actual ya aporta categoría y subcategoría como tags simples (por ejemplo, `mujer`, `vestidos`) y `productType` representa la subcategoría; el importador debe normalizar esos valores al formato local. El dry-run valida ese mapeo sin modificar Shopify.

### Importar el catálogo Shopify

`php artisan shopify:import-catalog` es de solo lectura por defecto: muestra productos nuevos, ya importados y bloqueados; no descarga imágenes ni escribe en la base. Antes de importar, respalda la base y revisa que el reporte no tenga observaciones. El comando requiere las columnas `shopify_variant_gid` y `shopify_product_gid`; si aún falta alguna, aplica la migración correspondiente después del respaldo. Luego ejecuta `php artisan shopify:import-catalog --apply` en un entorno revisado y confirma la operación cuando el comando lo solicite.

La importación conserva el producto, variantes, SKU/GID, etiquetas normalizadas e inventario Shopify inicial (`reserved = 0`); descarga imágenes solo desde `cdn.shopify.com` al disco público, con límites de formato, tamaño y dimensiones. Cada producto se importa dentro de una transacción; no elimina ni desactiva productos ausentes de Shopify. Si un producto falla, los anteriores pueden haber quedado importados, y volver a ejecutar el comando los omite mediante el GID único. No ejecutes `--apply` en producción sin revisar el dry-run y respaldar la base.

### Despliegue y operación

Durante la Unidad 3 se realizaron verificaciones de preparación, configuración y operación del sistema en un entorno local.

| Componente | Verificación realizada | Resultado |
|---|---|---|
| Backend | Instalación de dependencias y ejecución de Laravel | Exitoso |
| Base de datos | Conectividad con MySQL y aplicación de migraciones | Exitoso |
| Frontend | Compilación de Angular mediante npm run build | Exitoso, con advertencias |
| API | Disponibilidad mediante health check y consulta de catálogo | Exitoso |
| Almacenamiento | Configuración y acceso a archivos públicos | Exitoso |
| Scheduler | Ejecución de tareas programadas | Exitoso |
| Queue worker | Procesamiento de un trabajo de prueba | Exitoso |
| Disponibilidad | Detección de indisponibilidad y recuperación manual | Exitoso |
| Persistencia | Conservación de datos después del reinicio del backend | Exitoso |
| Shopify | Conectividad y diagnóstico de coincidencias de SKU | Parcial |
| Integración Angular–Laravel | Validación del contrato y diagnóstico de datos demo | Bloqueado |
| Despliegue público del backend | Publicación y acceso mediante HTTPS | Bloqueado |

Las evidencias correspondientes se encuentran en las hojas de implementación, conectividad, disponibilidad y recuperación del documento de pruebas.

Estas verificaciones acreditan la preparación y operación local del sistema, pero no sustituyen un despliegue productivo completo.

### Monitoreo y logging

El backend cuenta con mecanismos de registro de solicitudes y errores que permiten consultar información sobre su funcionamiento.

Durante las pruebas locales se verificaron los siguientes elementos:

- Registro de solicitudes HTTP.
- Método y ruta solicitada.
- Código de respuesta HTTP.
- Duración de las solicitudes.
- Identificadores de correlación mediante X-Request-ID.
- Registro de errores de la API.
- Consulta de archivos de logs.
- Monitoreo puntual de recursos locales.

Los archivos de registro se generan en el directorio `storage/logs/`.

Los resultados y evidencias se encuentran documentados en la hoja Monitoreo y Logging local del documento de pruebas.

No se acredita un sistema de monitoreo continuo, alertas automatizadas ni centralización de logs en producción.

### Integración continua y despliegue

GitHub Actions automatiza la ejecución de las pruebas del backend y la generación de reportes JUnit.

El despliegue continuo del backend no se encuentra implementado. La publicación en un entorno productivo requiere infraestructura disponible, HTTPS, configuración segura, respaldos y validación integral de los componentes.


### Comprobación local segura

1. Instalar dependencias de acuerdo con `composer.lock`.
2. Crear `.env` local y usar una base local desechable; nunca reutilizar credenciales de producción.
3. Revisar `php artisan route:list --path=api` y `php artisan migrate:status`.
4. Ejecutar migraciones solo después de comprobar el nombre y aislamiento de la BD.
5. Iniciar Laravel con `php artisan serve` para desarrollo local. La respuesta de health no equivale a compra funcional.

### Manual técnico para el equipo

- **Cliente:** los recorridos de catálogo y carrito demo se consultan en SIENNA_FRONT. La API actual ofrece catálogo, favoritos y carrito autenticado; validar integración por entorno y datos antes de usar como flujo final.
- **Personal:** no existe operación staff completa en el grupo de rutas revisado; no registrar estados pickup manualmente como si fueran persistentes.
- **Administrador:** el grupo admin está protegido por rol pero vacío; administrar productos/inventario solo en interfaces demo no cambia la base backend.
- **QA:** entregar credenciales por canal seguro; usar cuentas y datos ficticios; no publicar usuarios, tokens o capturas con identificadores.

## 17. Trazabilidad con la rúbrica U3

### 17.1 Implementación y arquitectura

| Criterio | Evidencia |
|---|---|
| Implementación del backend | Controladores, servicios, modelos y rutas API. |
| Persistencia de datos | Migraciones, modelos y pruebas de integración con MySQL. |
| Arquitectura y patrones | Estructura MVC, Eloquent, servicios, middleware y Laravel Sanctum. |
| Seguridad | Autenticación, autorización, validación de entradas, sesiones y protección de recursos. |
| Integración frontend-backend | Diagnóstico del contrato API y limitaciones documentadas. |
| Metodología y riesgos | Documentación del proyecto, seguimiento de actividades y matriz de riesgos. |

### 17.2 Pruebas y aseguramiento de calidad

| Apartado de la rúbrica | Evidencia principal |
|---|---|
| Plan de Pruebas | Documento de pruebas y apartado 14 del README. |
| Pruebas Unitarias | tests/Unit y evidencias de ejecución. |
| Pruebas de Integración | tests/Feature y hoja de pruebas de integración. |
| Pruebas Funcionales / E2E | tests/Feature, EndToEndTest.php y documento de pruebas. |
| Pruebas de Seguridad | Pruebas de autenticación, roles, sesiones, MFA, recuperación y webhooks. |
| Documentación de Casos de Prueba | Documento de pruebas y docs/TESTING.md. |
| Registro y Gestión de Defectos | Registro de defectos y registro de correcciones. |
| CI/CD o Automatización de Pruebas | GitHub Actions, backend-ci.yml y reportes JUnit. |
| Despliegue en Producción / Entorno Final | Verificaciones locales de implementación, conectividad, disponibilidad y recuperación. Despliegue productivo pendiente. |
| Monitoreo y Logging | Registros del backend y evidencias de monitoreo local. |
| Documentación de Usuario / Manual | Manual de usuario de SiennaWork. |

### 17.3 Recursos de verificación

- [Documento de pruebas del sistema](./docs/testing/Pruebas%20Sienna.xlsx)
- [Guía de ejecución de pruebas](./docs/TESTING.md)
- [Manual técnico del backend](./docs/backend-guide.md)
- **Manual de usuario:** disponible en el repositorio del frontend de SiennaWork. [SiennaWork-FRONTEND](https://github.com/SIENNA-WEB/SIENNA_FRONT)
- [Pruebas automatizadas](./tests)
- [Integración continua](https://github.com/SIENNA-WEB/SIENNA_BACK/actions)
- [Pull Request de validación del backend](https://github.com/SIENNA-WEB/SIENNA_BACK/pull/51)

### 17.4 Conclusión de Unidad 3

Durante la Unidad 3 se amplió la implementación del backend de SiennaWork y se realizaron pruebas automatizadas y manuales para verificar su funcionamiento, seguridad, persistencia y reglas de negocio.

Se incorporaron pruebas de pedidos, reservas, pagos simulados, webhooks, administración, sesiones y flujos completos a nivel de API, además de verificaciones de implementación, conectividad, disponibilidad y monitoreo local.

La integración continua permite verificar automáticamente los cambios realizados en el backend y generar reportes de ejecución.

La integración completa con Angular, la validación integral de los servicios externos y el despliegue productivo del backend permanecen como limitaciones documentadas del proyecto.

**Conclusión de Unidad 3.** El backend ya cuenta con rutas parciales, middleware, migraciones y pruebas definidas en código, un avance sobre la descripción histórica de inicialización. Aun así, el flujo de pedidos pickup, pagos, MFA/recuperación, administración y la integración E2E necesitan implementación o evidencia. Esta lectura complementa el README de Unidad 2 sin borrar sus antecedentes ni confundir código disponible con servicio validado en producción.
