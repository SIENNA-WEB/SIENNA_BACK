# SiennaWork — Backend (Laravel) | SIENNA_BACK

**Universidad Tecnológica de Torreón** · Formulación de Proyectos de Tecnología · Equipo 3 · Unidad 2  
**Responsables:** Natalia Anile Díaz Alvarado y Juan Miguel Hinojos Gutiérrez (Mike)  
**Actualizado:** 26 de octubre de 2026  
**Repositorio backend:** [SIENNA_BACK](https://github.com/SIENNA-WEB/SIENNA_BACK) · **Frontend/documentación principal:** [SIENNA_FRONT](https://github.com/SIENNA-WEB/SIENNA_FRONT).

> Este README conserva la documentación de Unidades 1 y 2 y añade una actualización de Unidad 3. La copia local actual contiene una API Laravel parcial, middleware de autenticación/roles, migraciones de dominio y pruebas Pest. Esto no equivale a integración E2E, cobertura completa, puesta en producción ni cumplimiento total del MVP. El frontend y la documentación académica ampliada están en [SIENNA_FRONT](https://github.com/SIENNA-WEB/SIENNA_FRONT).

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
10. [Pendientes, decisiones y conclusión](#10-pendientes-decisiones-y-conclusión)
11. [Unidad 3: estado técnico y alcance](#11-unidad-3-estado-técnico-y-alcance)
12. [API, migraciones e integración](#12-api-migraciones-e-integración)
13. [Seguridad y patrones de diseño](#13-seguridad-y-patrones-de-diseño)
14. [Pruebas: resultados y escenarios propuestos](#14-pruebas-resultados-y-escenarios-propuestos)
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
- **Servicio de pagos:** proveedor no seleccionado; sin integración verificada.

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
| Lenguaje | PHP 8.4 en el README inicial | Versión 8.4.27 utilizada en el entorno de desarrollo. |
| Dependencias | Composer | Dependencias instaladas. |
| Base de datos | MySQL | Existen migraciones para tablas base y dominios del proyecto; ejecución/estado deben comprobarse en una base aislada. |
| Autenticación | Laravel Sanctum `^4.0` | Rutas de registro, login, perfil y logout presentes; MFA y recuperación no aparecen completos en el contrato actual. |
| API | Laravel Routes / Controllers | Catálogo, disponibilidad, favoritos y carrito tienen rutas declaradas; los grupos de staff/admin están vacíos. |
| Cliente HTTP | Angular 22 en repositorio separado | Hay adaptador/proxy preparados; no se presenta una prueba E2E actual como evidencia de integración completa. |
| Pagos | Pasarela externa por seleccionar | No existe integración real verificada. |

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

Cuando se integre la base de datos, configurar en el archivo **local** `.env` los parámetros necesarios. Este bloque es una **plantilla ilustrativa**, no credenciales ni indicación de que la conexión ya funcione:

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

No publicar valores reales. Antes de ejecutar migraciones, comprobar `config/database.php`, conexión, coherencia de las migraciones con el DER v2.1 y disponibilidad de un respaldo si hay datos persistentes. El comando **futuro** (no confirmado ejecutado) es `php artisan migrate`, aplicable solo cuando exista una configuración y migraciones seguras y revisadas.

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
    UI[Interfaz Angular responsiva - implementada por Mike]
    ROUTER[Rutas y navegación Angular]
    HTTP[Cliente HTTP / API]
  end
  subgraph BACK[SIENNA_BACK - Laravel]
    ROUTES[Rutas API parciales - ver §12]
    AUTH[Sanctum y middleware active/role]
    SERVICES[Catálogo, inventario y carrito parciales; checkout/pickup pendientes]
    ORM[Modelos y migraciones presentes; estado por validar]
  end
  DB[(MySQL - estado de conexión/migración por validar)]
  PAY[[Pasarela de pago - proveedor sin seleccionar]]
  BROWSER --> UI
  UI --> ROUTER
  ROUTER --> HTTP
  HTTP -->|HTTPS / JSON, previsto| ROUTES
  ROUTES --> AUTH
  AUTH --> SERVICES
  SERVICES --> ORM
  ORM --> DB
  SERVICES -.->|Integración futura| PAY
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

**Corte documental:** 4 de diciembre de 2026. La carpeta local tiene más avance de backend que el ZIP descrito en el handoff. Se documenta lo visible en el código fuente actual, pero no se infiere que el servidor esté desplegado ni que las rutas estén integradas con Angular.

| Componente | Evidencia actual en el repositorio | Límite |
|---|---|---|
| Laravel / PHP | `composer.json` declara Laravel `^13.17` y PHP `^8.3` | Versión runtime de la máquina debe confirmarse |
| API | Rutas operativas parciales para autenticación, catálogo, disponibilidad, favoritos y carrito; endpoints adicionales declarados para Sprint 2 | Varias rutas de MFA, recuperación, sesiones, pedidos, Shopify, staff/admin tienen controlador placeholder que responde 501 |
| Acceso | Sanctum, middleware `active` y middleware `role` en grupos protegidos; tests de autorización en el reporte Sprint 1 | No reemplaza pruebas de cada ruta/recurso ni hace implementados los grupos placeholder |
| Datos | Migraciones framework/Sanctum y del dominio | Estado aplicado y compatibilidad real con MySQL por verificar |
| Automatización | Reporte JUnit versionado: 72 tests, 335 aserciones, 0 errores/fallos | Reproducción requiere disponer de MySQL de pruebas `sienna_testing` aislado |

El alcance de negocio sigue siendo tienda online con recolección pickup en una sola sucursal. Envío a domicilio, operación multisucursal, Shopify productivo y recomendaciones avanzadas no se agregan por inferencia.

## 12. API, migraciones e integración

### 12.1 Rutas presentes en `routes/api.php`

| Método y ruta | Propósito | Middleware / estado |
|---|---|---|
| `GET /api/health`, `GET /api/v1/health` | Comprobación básica de disponibilidad | Público; respuesta declarada en código |
| `POST /api/v1/auth/register`, `POST /api/v1/auth/login` | Registro e inicio de sesión | Público, `throttle:5,1` |
| `GET /api/v1/auth/me`, `POST /api/v1/auth/logout` | Perfil autenticado y cierre del token actual | Sanctum; `/me` requiere `active` |
| `POST /api/v1/auth/forgot-password`, `POST /api/v1/auth/reset-password` | Recuperación/cambio de contraseña | `throttle:5,1`; controlador placeholder, responde 501 |
| `POST /api/v1/auth/mfa/verify`, `POST /api/v1/auth/otp/send`, `POST /api/v1/auth/otp/verify` | MFA y OTP | `throttle:5,1`; controladores placeholder, responden 501 |
| `POST /api/v1/auth/mfa/setup` | Preparar configuración MFA | Sanctum + `active`; controlador placeholder, responde 501 |
| `GET /api/v1/auth/sessions`, `DELETE /api/v1/auth/sessions/{id}` | Listado/revocación de sesiones | Sanctum + `active`; controlador placeholder, responde 501 |
| `GET /api/v1/user` | Consultar usuario autenticado | Sanctum y `active` |
| `GET /api/v1/categories`, `GET /api/v1/products`, `GET /api/v1/products/{id}` | Consulta de categorías/productos | Público |
| `GET /api/v1/variants/{id}/availability` | Consultar disponibilidad de variante | Público |
| `GET/POST /api/v1/favorites`, `DELETE /api/v1/favorites/{id}` | Consultar/agregar/quitar favoritos | Sanctum, usuario activo, rol `customer`; lógica implementada y cubierta por tests |
| `GET/POST /api/v1/cart`, `PATCH/DELETE /api/v1/cart/items/{id}` | Consultar y modificar carrito | Sanctum, usuario activo, rol `customer`; valida existencia, disponibilidad y totales |
| `POST /api/v1/orders/prepare`, `POST /api/v1/orders/{ref}/checkout`, `GET /api/v1/orders/{ref}/status`, `GET /api/v1/my/orders[/{id}]` | Preparación de compra, checkout y consulta de pedidos | Sanctum + `active` + rol `customer`; Order/CheckoutController placeholder, responde 501 |
| `GET /api/v1/staff/orders`, `PATCH /api/v1/staff/orders/{id}/ready`, `PATCH /api/v1/staff/orders/{id}/delivered` | Operación de pedidos pickup | Sanctum + `active` + rol `employee`; controlador placeholder, responde 501 |
| `GET/POST /api/v1/admin/products`, `PATCH /api/v1/admin/products/{id}`, `PATCH /api/v1/admin/inventory/{variantId}` | Administración de catálogo/inventario | Sanctum + `active` + rol `admin`; controladores placeholder, responde 501 |
| `POST /api/webhooks/shopify/orders` | Webhook de pedidos Shopify | Ruta pública; controlador placeholder, responde 501; firma/verificación debe implementarse antes de habilitar |

Los endpoints funcionales no deben confundirse con las rutas declaradas a modo de contrato: `CheckoutController`, `OrderController`, `StaffOrderController`, `AdminProductController`, `AdminInventoryController`, `MfaController`, `OtpController`, `PasswordResetController`, `SessionController` y `ShopifyWebhookController` contienen métodos que abortan con HTTP 501. La colección de referencia está en [`docs/SIENA API v1.postman_collection.json`](docs/SIENA%20API%20v1.postman_collection.json); sus requests no implican que el endpoint ya esté implementado.

Para obtener la tabla del runtime: `php artisan route:list --path=api`. El resultado debe guardarse con fecha y commit; el listado estático no demuestra que la aplicación responda en red.

### 12.2 Migraciones y persistencia

El directorio `database/migrations` contiene 25 archivos: 4 de infraestructura Laravel/Sanctum y 21 asociados al dominio de SiennaWork. Algunas convenciones físicas del código (`products.active`, `orders.ordered_at`, entre otras) no usan exactamente los nombres lógicos del diccionario; documentar el mapeo y verificar columnas, claves y restricciones con [el DER y diccionario del frontend](https://github.com/SIENNA-WEB/SIENNA_FRONT#82-diccionario-completo-de-las-21-entidades). No ejecutar migraciones destructivas en datos compartidos.

Procedimiento seguro sugerido para desarrollo: confirmar conexión y nombre de base; usar una base desechable local; inspeccionar `php artisan migrate:status`; revisar el diff de migraciones; recién entonces aplicar `php artisan migrate`. Las credenciales se configuran solo en `.env` local, fuera del repositorio. La disponibilidad de tablas no prueba que cada endpoint persista correctamente.

### 12.3 Contrato pendiente

Las rutas para sesiones múltiples/remotas, MFA, recuperación, checkout, pedidos y Shopify **ya están declaradas** en `routes/api.php`, pero varios controladores responden 501 como se detalla en §12.1. La presencia en la colección Postman tampoco representa implementación funcional. Completar contrato JSON, validación, códigos de error, idempotencia, propiedad de recursos y transiciones de pedido entre Natalia y Mike antes de marcar integración completa.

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

## 14. Pruebas: resultados y escenarios propuestos

La carpeta `tests/Feature` contiene archivos para autenticación, roles, catálogo, inventario, favoritos, carrito, errores API y medios de producto, además de ejemplos. El artefacto versionado [`docs/testing-sprint-1.xml`](docs/testing-sprint-1.xml) reporta **72 tests, 335 aserciones, 0 errores, 0 fallos y 0 omitidos**, duración aproximada de 31.55 segundos. Este es el resultado registrado para Sprint 1; no equivale a cobertura de código medida ni a pruebas E2E de checkout/MFA/pedidos.

`phpunit.xml` fuerza `DB_CONNECTION=mysql` y `DB_DATABASE=sienna_testing`; `tests/TestCase.php` además rechaza un ambiente/conexión/nombre de base distinto. Antes de reproducir, confirmar que esa base es aislada y que los tests/migraciones no pueden afectar datos ajenos. El README anterior reporta pruebas manuales de health check/CORS y migraciones; se conservan como evidencia histórica, pero no se revalidaron en este corte.

### Casos lógicos propuestos; resultados no ejecutados

| ID | Escenario | Resultado esperado | Estado |
|---|---|---|---|
| BACK-01 | Registrar usuario con campos válidos | 201, usuario creado y respuesta sin contraseña/hash | Incluido en reporte Sprint 1; test cubierto |
| BACK-02 | Registro inválido / contraseña incorrecta / usuario inactivo | 422 o 401 controlado, sin token | Incluido en reporte Sprint 1; tests cubiertos |
| BACK-03 | Acceso sin token, por rol incorrecto o usuario inactivo | 401/403 sin operación protegida | Incluido en reporte Sprint 1; tests de auth/roles |
| BACK-04 | Catálogo: filtrar/buscar/paginar y ocultar producto inactivo | Resultados acordes al filtro; 404 para producto no visible | Incluido en reporte Sprint 1; tests cubiertos |
| BACK-05 | Carrito: agregar/actualizar/eliminar, validar stock y totales | Rechazo de cantidades inválidas/stock insuficiente; totales basados en precio servidor | Incluido en reporte Sprint 1; tests cubiertos |
| BACK-06 | Favoritos aislados por cliente y sin duplicados | Un cliente no consulta ni elimina favoritos ajenos | Incluido en reporte Sprint 1; tests cubiertos |
| BACK-07 | Cerrar una sesión con dos tokens activos | Revocar token actual y mantener la segunda sesión | Incluido en reporte Sprint 1; test de tokens |
| BACK-08 | Checkout/confirmación idempotente y webhook Shopify firmado | Un pedido válido, sin duplicados ni confirmación solo por redirect | No ejecutado; los controladores correspondientes responden 501 |
| BACK-09 | MFA, recuperación, sesiones remotas y transiciones pickup | Flujos seguros con permisos correctos | No ejecutado; controladores placeholder responden 501 |

No sustituir la columna “Estado” con resultados ficticios. Para resultados posteriores, registrar fecha, persona, versión, BD de pruebas, comando, resultado real y evidencia sanitizada.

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

## 16. Despliegue, logging y manual operativo

### Inspección inicial del catálogo Shopify

`php artisan shopify:catalog-dry-run` consulta Shopify Admin API, reporta productos, variantes, SKU, opciones, precios, inventario, URLs de imágenes y diferencias con el contrato actual del Front. No crea ni modifica datos del catálogo, y no descarga imágenes; consulta los SKU locales para reportar coincidencias. Ejecutarlo en el Droplet con la configuración de Shopify ya cacheada; no compartir ni mostrar valores de `.env`.

El Front actual exige SKU `SIENNA-<id>-V<n>`, una categoría Mujer/Hombre/Infantil, un tag `subcategoria:*` reconocido y el marcador interno `catalogo-sienna-v62`. El CSV actual ya aporta categoría y subcategoría como tags simples (por ejemplo, `mujer`, `vestidos`) y `productType` representa la subcategoría; el importador debe normalizar esos valores al formato local. El dry-run valida ese mapeo sin modificar Shopify.

### Importar el catálogo Shopify

`php artisan shopify:import-catalog` es de solo lectura por defecto: muestra productos nuevos, ya importados y bloqueados; no descarga imágenes ni escribe en la base. Antes de importar, respalda la base y revisa que el reporte no tenga observaciones. El comando requiere las columnas `shopify_variant_gid` y `shopify_product_gid`; si aún falta alguna, aplica la migración correspondiente después del respaldo. Luego ejecuta `php artisan shopify:import-catalog --apply` en un entorno revisado y confirma la operación cuando el comando lo solicite.

La importación conserva el producto, variantes, SKU/GID, etiquetas normalizadas e inventario Shopify inicial (`reserved = 0`); descarga imágenes solo desde `cdn.shopify.com` al disco público, con límites de formato, tamaño y dimensiones. Cada producto se importa dentro de una transacción; no elimina ni desactiva productos ausentes de Shopify. Si un producto falla, los anteriores pueden haber quedado importados, y volver a ejecutar el comando los omite mediante el GID único. No ejecutes `--apply` en producción sin revisar el dry-run y respaldar la base.

### Despliegue y operación

No se documenta un despliegue productivo activo. Una publicación futura requiere HTTPS, `APP_DEBUG=false`, permisos mínimos, base de datos no pública, respaldos, gestión de secretos y validación de CORS/CSRF. Usar migraciones revisadas y un plan de rollback; no copiar `.env` a documentación, capturas o artefactos.

El handoff menciona un workflow frontend, pero no se encontró `.github` en la copia local consultada; verificar la rama remota y sus ejecuciones antes de afirmar CI aprobado. Para backend no se reporta aquí una ejecución CI remota.

Logging recomendado: registrar ID de correlación, ruta/código, error interno y eventos de negocio necesarios (cambios de stock/estado), sin registrar tokens, contraseñas, códigos MFA, datos de tarjeta o payloads con información personal. Comprobar rotación, retención y acceso a logs con el responsable del entorno.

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

| Criterio | Evidencia/estado en esta documentación |
|---|---|
| Implementación backend, API y persistencia | §§11–12: rutas/migraciones presentes y límites descritos |
| Integración frontend-backend | §12.3: integración E2E pendiente; endpoints de carrito/catálogo sí tienen rutas funcionales |
| Autenticación, multisesiones y recuperación | §13–14: Sanctum y pruebas de tokens; MFA/recuperación/sesiones API declaradas pero responden 501 |
| Rutas seguras y buenas prácticas | §13: middleware presente, cobertura por recurso debe validarse |
| Patrones y arquitectura | §13: MVC de Laravel, Sanctum y middleware; sin atribuir patrones no comprobados |
| Plan/casos de prueba y defectos | §§8, 14–15: tests existentes; resultados no inventados |
| CI/CD, despliegue, logging y manual | §16: requisitos y evidencia faltante |
| Scrum/riesgos por sprint | §15: matriz de riesgo propuesta; ceremonias/fechas requieren evidencia |
| README y documentación técnica | §§3, 11–17 y referencias cruzadas al frontend |

La rúbrica también evalúa calidad, presentación, redacción, responsabilidad y cumplimiento general. Este documento no asigna calificación ni presenta escenarios planificados como pruebas aprobadas. El cierre académico debe reemplazar los estados pendientes solo con evidencia real del equipo.

**Conclusión de Unidad 3.** El backend ya cuenta con rutas parciales, middleware, migraciones y pruebas definidas en código, un avance sobre la descripción histórica de inicialización. Aun así, el flujo de pedidos pickup, pagos, MFA/recuperación, administración y la integración E2E necesitan implementación o evidencia. Esta lectura complementa el README de Unidad 2 sin borrar sus antecedentes ni confundir código disponible con servicio validado en producción.
