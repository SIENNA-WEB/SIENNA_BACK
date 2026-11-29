# SiennaWork — Backend (Laravel) | SIENNA_BACK

**Universidad Tecnológica de Torreón** · Formulación de Proyectos de Tecnología · Equipo 3 · Unidad 2  
**Responsables:** Natalia Anile Díaz Alvarado y Juan Miguel Hinojos Gutiérrez (Mike)  
**Actualizado:** 26 de octubre de 2026  
**Repositorio backend:** [SIENNA_BACK](https://github.com/SIENNA-WEB/SIENNA_BACK) · **Frontend/documentación principal:** [SIENNA_FRONT](https://github.com/SIENNA-WEB/SIENNA_FRONT).

> Este repositorio contiene la **base inicial de Laravel**. No se presenta como API ya implementada ni como un backend conectado a MySQL: el alcance actual acreditado es inicialización, configuración del proyecto y documentación técnica. El maquetado Angular de los tres perfiles —incluidas las vistas responsive— está implementado en **SIENNA_FRONT**. El README académico completo de Unidad 1 + Unidad 2 reside allí, con enlaces a Figma, UML, DER, diccionario y los PR reales.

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
| Framework API | Laravel 13 | Versión 13.44.1 verificada localmente. |
| Lenguaje | PHP 8.4 en el README inicial | Versión 8.4.27 utilizada en el entorno de desarrollo. |
| Dependencias | Composer | Dependencias instaladas. |
| Base de datos | MySQL | Configuración realizada; migraciones pendientes de verificación. |
| Autenticación | Laravel Sanctum 4.5.0 | Dependencia instalada; autenticación pendiente de implementación. |
| Cliente HTTP | Angular 22 en repositorio separado | CORS configurado; integración funcional pendiente. |
| Pagos | Pasarela externa por seleccionar | No existe integración real verificada. |

La presencia del framework no acredita autenticación, endpoints, catálogos, pagos, inventario ni pruebas funcionales. Las funciones siguientes son especificaciones del **diseño**, hasta que existan en código y puedan probarse.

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

Se configuró CORS (Cross-Origin Resource Sharing) mediante el archivo config/cors.php, con el objetivo de permitir la comunicación entre el frontend desarrollado en Angular y el backend desarrollado en Laravel durante el desarrollo local.

* Origen permitido: http://localhost:4200.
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
    ROUTER[Rutas y navegación por validar]
    HTTP[Cliente HTTP / API]
  end
  subgraph BACK[SIENNA_BACK - Laravel]
    ROUTES[Rutas API - pendientes]
    AUTH[Autenticación y autorización - pendientes]
    SERVICES[Reglas: catálogo, inventario, checkout, pickup - pendientes]
    ORM[Modelos y migraciones - pendientes]
  end
  DB[(MySQL - integración pendiente)]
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

La descripción anterior es una **decisión de esquema**, no una migración aplicada. Las variaciones de nombres entre el informe de Unidad 1 y la nueva versión deben resolverse antes de crear las tablas. El antiguo diseño planteaba `EventoPago`; **no forma parte de las 21 entidades vigentes**. No agregarlo sin nueva decisión.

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

### 6.3 Endpoints de referencia para diseño, NO implementados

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

**SIENNA_BACK:** en el [historial de commits](https://github.com/SIENNA-WEB/SIENNA_BACK/commits/main/) se documentan la **inicialización del proyecto Laravel** (12/10/2026) y actualizaciones posteriores del README (26/10/2026). Esta evidencia **no acredita endpoints, integración MySQL ni PR de backend que no consten**.

**SIENNA_FRONT:** cuatro PR integrados con autoría de Natalia y Mike: [#1 — Base Angular](https://github.com/SIENNA-WEB/SIENNA_FRONT/pull/1), [#2 — Catálogo y detalle](https://github.com/SIENNA-WEB/SIENNA_FRONT/pull/2), [#3 — Carrito y checkout](https://github.com/SIENNA-WEB/SIENNA_FRONT/pull/3) y [#4 — Personal y Administración](https://github.com/SIENNA-WEB/SIENNA_FRONT/pull/4). Sus aprobaciones fueron confirmadas por el equipo; para revisar quién las otorgó, consultar **Reviews** de cada solicitud.

Se mantiene el principio de revisión cruzada y el manejo de secretos. No se da por aplicada una protección técnica a `main` sin comprobar las reglas en GitHub.

## 8. Pruebas y verificación

| Comprobación | Procedimiento de verificación | Estado |
|---|---|---|
| Proyecto Laravel | `php artisan --version`, `php artisan serve` | Verificado: Laravel 13.44.1 |
| Dependencias | `composer install`, `composer validate` | Instaladas y validadas correctamente |
| Rutas existentes | `php artisan route:list` | Verificadas |
| Health Check | GET /api/health mediante Postman | Verificado: HTTP 200 OK |
| Configuración CORS | Solicitud mediante Postman con encabezado Origin: http://localhost:4200 | Encabezados CORS verificados |
| BD / migraciones | Configurar MySQL de prueba; revisar y ejecutar migraciones bajo control | Migraciones iniciales y de Sanctum ejecutadas correctamente |
| Autenticación y RBAC | Probar cliente, personal y admin; exigir denegación a no autorizado | Pendiente |
| Inventario y reservas | Probar existencias/reservado, concurrencia y rollback | Pendiente |
| Checkout y pago | Usar entorno de prueba de proveedor elegido; verificar rechazo/aprobación e idempotencia | Pendiente, proveedor sin seleccionar |
| Estados pickup | Registrar transiciones legales/ilegales y bitácora | Pendiente |
| Integración frontend | Navegar y validar datos reales por API | Pendiente |
| Seguridad y secretos | Revisar .gitignore, archivos preparados y permisos | Exclusión de .env verificada; .env.example sin credenciales privadas |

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

1. Acordar versión efectiva de PHP/Laravel y registrar salida de `php artisan --version` y `php artisan route:list` en el entorno de desarrollo.
2. Crear migraciones a partir del **DER actualizado**, incluyendo `Pedido.FechaPedido`, `Producto.Activo` e `Id_pedido` como folio; probar claves foráneas e integridad de existencias.
3. Construir endpoints y autenticación/autorización por rol en Laravel; mantener el contrato API sincronizado con Angular.
4. Integrar una pasarela de pago validada, proteger secretos y garantizar idempotencia, reserva de inventario y registro seguro del pedido.
5. Completar pruebas funcionales y de integración entre frontend, backend y base de datos.

**Conclusión.** La Unidad 2 deja establecidas las bases documentales y de versionamiento de la solución SiennaWork: **SIENNA_FRONT** incorpora pantallas navegables y responsive para los tres perfiles, mientras que **SIENNA_BACK** cuenta con su proyecto Laravel inicializado y una especificación técnica que orienta el desarrollo posterior. La arquitectura, los casos UML, el DER y el diccionario delimitan responsabilidades y datos. Las contribuciones de Natalia y Mike y los PR de frontend están referenciados de forma verificable, sin atribuir al backend funciones o integraciones que aún no se han implementado.
