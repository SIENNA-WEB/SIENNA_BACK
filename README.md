# SiennaWork — Backend (Laravel) | SIENNA_BACK

**Universidad Tecnológica de Torreón · Formulación de Proyectos de Tecnología · Equipo 3 · Unidades 1 y 2**  
**Corte documental:** 26 de octubre de 2026. **Backend:** [SIENNA_BACK](https://github.com/natsuwa27/SIENNA_BACK). **Frontend y documentación académica completa:** [SIENNA_FRONT](https://github.com/natsuwa27/SIENNA_FRONT).

> Este README describe en detalle el **backend** y documenta su relación con los nueve criterios específicos de la rúbrica de Unidad 2. El README de **SIENNA_FRONT es la versión académica principal** y conserva en su cuerpo la documentación íntegra de Unidad 1 más Unidad 2. Esta división evita dos copias independientes y contradictorias. Las funciones planeadas se identifican explícitamente como **pendientes**, y no como endpoints o tablas existentes.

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

SiennaWork es una plataforma web diseñada para que una tienda de ropa publique prendas, variantes (talla/color), precios y disponibilidad; permita al cliente seleccionar, pagar en línea y recoger el pedido en una sola sucursal; y ofrezca a personal y administradores pantallas y funciones autorizadas para gestionar la operación. El problema, justificación, doce objetivos específicos, **33 RF**, **11 RNF**, 12 riesgos, metodología Scrum/Kanban, backlog histórico de 82 tareas y cronograma original hasta el **15/12/2026** están desarrollados en [README académico de SIENNA_FRONT](https://github.com/natsuwa27/SIENNA_FRONT#11-problemática).

### 1.1 MVP y límites

- **Cliente:** registro/sesión, catálogo, variantes, filtros, preferencias, carrito, checkout, pago, folio e historial de pickup.
- **Personal de tienda:** consulta y preparación de pedidos, confirmación de listo/entrega, actualización de existencias **cuando el rol lo permita**.
- **Administrador:** productos, variantes, inventario, pedidos, usuarios/roles y **consulta de pagos**.
- **Exclusiones:** envío a domicilio, operación multisucursal y motor avanzado de machine learning.
- **Servicio de pagos:** proveedor no seleccionado; sin integración verificada.

La Unidad 2 pide prototipos, maquetado, documentación integrada, justificación y flujo Git, repositorios con evidencias, arquitectura, casos de uso UML, DER y diccionario. El backend aporta principalmente modelo, arquitectura, seguridad, reglas y evidencia técnica; la maquetación se documenta en SIENNA_FRONT, donde **Mike implementó la responsividad en Angular**, según confirmación del equipo.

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
| Framework API | Laravel 13 | Proyecto creado; servidor de desarrollo ejecutado según reporte del equipo. |
| Lenguaje | PHP 8.4 en el README inicial | Versión efectiva local por comprobar con `php -v` (algunos equipos pueden usar una versión distinta). |
| Dependencias | Composer | Instalación de dependencias documentada; `composer.json` define requisitos reales. |
| Base de datos | MySQL | **No integrada/verificada**; no hay evidencia aportada de migraciones ejecutadas. |
| Cliente HTTP | Angular 22 en repositorio separado | Integración frontend/backend **pendiente**. |
| Pagos | Pasarela externa por seleccionar | No existe integración real verificada. |

La presencia del framework no acredita autenticación, endpoints, catálogos, pagos, inventario ni pruebas funcionales. Las funciones siguientes son especificaciones del **diseño**, hasta que existan en código y puedan probarse.

---

## 3. Instalación y configuración local

### 3.1 Requisitos

PHP compatible con el `composer.json` del repositorio (referencia inicial del proyecto: **PHP 8.4**), Composer y dependencias de PHP indicadas por Laravel. MySQL solo es necesario cuando se configure persistencia. Validar requisitos reales, no asumirlos por este documento:

```bash
php -v
composer --version
php artisan --version
```

### 3.2 Instalación limpia

```bash
# Dentro del repositorio SIENNA_BACK
composer install

# Crear una configuración local a partir de una plantilla sin secretos
cp .env.example .env

# Generar clave de Laravel de forma local
php artisan key:generate

# Ejecutar servidor de desarrollo
php artisan serve
```

Abrir `http://127.0.0.1:8000`. En Windows PowerShell, en lugar de `cp` también puede utilizarse `Copy-Item .env.example .env`. La ruta raíz de Laravel puede no exponer una página de API; la respuesta de `/` no sustituye comprobar `php artisan route:list` y los endpoints efectivamente desarrollados.

### 3.3 Variables previstas de MySQL (no contienen credenciales reales)

Cuando se integre la base de datos, configurar en el archivo **local** `.env` los parámetros necesarios. Este bloque es una **plantilla ilustrativa**, no credenciales ni indicación de que la conexión ya funcione:

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siennawork_local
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

La **referencia de todos los campos, tipos SQL, PK/FK, nulos, `UNIQUE` y `CHECK`** está transcrita de forma sustantiva en el [capítulo 8.2 del README académico principal](https://github.com/natsuwa27/SIENNA_FRONT#82-diccionario-completo-de-las-21-entidades) y en el Word anexado al repositorio frontend. Es la misma versión de datos compartida entre ambas capas; no se mantiene un diccionario divergente en backend.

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

### 7.5 Estado de colaboración

Repositorios creados y trabajo inicial reportado, **sin evidencia actual aportada** de branch protection, PR revisados, pruebas automatizadas, número de commits atribuibles o permisos aceptados de todos los colaboradores. Adjuntar dichos enlaces/capturas antes del cierre del criterio U2-R07; no inventar cifras.

---

## 8. Pruebas y verificación

| Comprobación | Procedimiento de verificación | Estado |
|---|---|---|
| Proyecto Laravel | `php artisan --version`, `php artisan serve` | Arranque local reportado; verificar versión/fecha/evidencia |
| Dependencias | `composer install`, `composer validate` | Por verificar en versión actual |
| Rutas existentes | `php artisan route:list` | Por comprobar; no se aportaron endpoints funcionales |
| BD / migraciones | Configurar MySQL de prueba; revisar y ejecutar migraciones bajo control | No verificadas |
| Autenticación y RBAC | Probar cliente, personal y admin; exigir denegación a no autorizado | Pendiente |
| Inventario y reservas | Probar existencias/reservado, concurrencia y rollback | Pendiente |
| Checkout y pago | Usar entorno de prueba de proveedor elegido; verificar rechazo/aprobación e idempotencia | Pendiente, proveedor sin seleccionar |
| Estados pickup | Registrar transiciones legales/ilegales y bitácora | Pendiente |
| Integración frontend | Navegar y validar datos reales por API | Pendiente |
| Seguridad y secretos | Revisar .gitignore, archivos preparados y permisos | Pendiente de evidencia |

Las pruebas funcionales no se dan por aprobadas con diagramas, mockups ni rutas propuestas. Cualquier prueba ejecutada debe registrarse con fecha, entorno, comandos, resultado y responsable.

---

## 9. Evidencias y cobertura de la rúbrica

### 9.1 Nueve criterios específicos de Unidad 2

| Criterio | Aporte de SIENNA_BACK | Documento/evidencia principal | Estado documental |
|---|---|---|---|
| Maquetado | Contrato de API y permisos para pantallas | SIENNA_FRONT: Figma y código Angular; responsividad implementada por Mike | Desarrollo responsive reportado; pruebas detalladas por adjuntar |
| Prototipado UX | Reglas pickup, actores y respuesta de backend | SIENNA_FRONT: Figma Personal/Admin y Cliente | Parcial |
| README U1+U2 | README técnico de backend y enlace al principal | README completo de SIENNA_FRONT | Redactado, publicación por comprobar |
| Justificación Git/GitHub | §7.1 | Ambos README | Documentado |
| Workflow ramas/PR | §7.2–7.4 | Ambos README | Documentado; adopción por demostrar |
| Configuración/accesos | §3, §7.3 | Configuración real de GitHub, .gitignore, .env.example | Parcial, pendiente verificar |
| Repositorio activo/equipo | §7.5, bitácora real y PR | GitHub URL y capturas reales | Por acreditar |
| Diagramas arquitectura/UML/DER | §4, §5; fuentes en frontend | Arquitecture propuesta, 4 UML, DER actualizado | Avanzado; revisión pendiente |
| Diccionario | §5.2–5.4 y enlace a 21 tablas completas en frontend | README maestro §8.2 y Word v2.1 | Documentado; migraciones pendientes |

### 9.2 Seis criterios generales

Cumplimiento completo, calidad técnica verificable, originalidad aplicada a la tienda, presentación/orden, ortografía y entrega responsable. El contenido de este archivo aporta estructura y justificación, pero **ni calificación del profesor ni entrega a tiempo están verificadas**. La fecha programada de U2 fue **23/10/2026**; el estado de presentación debe acreditarse con comprobante real.

### 9.3 Recursos y anexos

- [README académico U1+U2 en SIENNA_FRONT](https://github.com/natsuwa27/SIENNA_FRONT).
- [Diccionario completo de 21 entidades](https://github.com/natsuwa27/SIENNA_FRONT#82-diccionario-completo-de-las-21-entidades).
- [Figma Personal y Administrador](https://www.figma.com/design/EOQtYpT5vCKTazwsHzTH8G/SIENNA-Personal-y-Admin?node-id=0-1).
- [Diagrama DER local](docs/diagramas/DER_SiennaWork_actualizado.png) y [Mermaid](docs/diagramas/DER_SiennaWork_editable.mmd).
- [Arquitectura Mermaid](docs/diagramas/ARQUITECTURA_SiennaWork.mmd).
- Casos de uso UML por perfil y versión general: almacenados en `SIENNA_FRONT/docs/diagramas/`.
- Evidencia pendiente: commits, PR, colaboradores, compilaciones, migraciones y comprobante de entrega.

---

## 10. Pendientes, decisiones y conclusión

1. Confirmar versión real de PHP/Laravel y coherencia del `composer.json` con instalación.
2. Diseñar y ejecutar migraciones MySQL según **DER v2.1**, incluido `FechaPedido` y `Activo`; registrar pruebas de integridad.
3. Seleccionar el proveedor de pagos, documentar seguridad y diseñar conciliación de transacciones.
4. Construir API con autorización en servidor, validación, stock/reservas e idempotencia; crear pruebas funcionales.
5. Sincronizar contrato de API y consumo Angular; documentar con capturas la adaptación responsive ya desarrollada por Mike y probar el flujo extremo a extremo.
6. Adjuntar PR revisados, ramas, autores y evidencias de ejecución/entrega.

**Conclusión de Unidad 2:** SiennaWork consolidó su estructura técnica mediante la separación de **SIENNA_FRONT (Angular)** y **SIENNA_BACK (Laravel)**, una arquitectura de tres capas, el modelado de las entidades para catálogo, usuarios, inventario y pedidos pickup, y un diccionario de datos que establece los campos y restricciones de cada tabla. Esta base ofrece un punto de partida organizado para construir los servicios del sistema, definir contratos API y mantener coherencia entre las reglas del negocio y la información persistida.

**Natalia y Mike** coordinaron la continuidad del proyecto, los repositorios y la documentación de las dos unidades. Mike desarrolló también la **responsividad del frontend Angular**, avance que complementa la preparación de Laravel y las especificaciones del backend. El trabajo realizado en Unidad 2 permite avanzar hacia el MVP con responsabilidades diferenciadas, un flujo de colaboración documentado y artefactos técnicos disponibles para guiar las etapas de implementación y pruebas.
