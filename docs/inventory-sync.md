# Sincronización de inventario con Shopify

## Objetivo

Mantener la consistencia entre el inventario registrado en SiennaWork y las existencias disponibles en Shopify, evitando compras superiores al stock disponible.

## Inventario local

El sistema administra el inventario por variante de producto. Cada variante cuenta con una cantidad en existencia (`stock`) y una cantidad reservada (`reserved`).

La disponibilidad se calcula mediante:

`available = max(0, stock - reserved)`

Las cantidades solicitadas deben ser números enteros mayores que cero y no pueden superar la disponibilidad de la variante.

Agregar productos al carrito no implica descontar ni reservar inventario definitivamente.

## Integración prevista para Sprint 2

- Asociar cada variante local con su identificador de variante en Shopify (`shopify_variant_gid`).
- Consultar y verificar precios, moneda y disponibilidad mediante las APIs de Shopify.
- Validar nuevamente las existencias antes de iniciar el proceso de compra.
- Procesar las notificaciones de Shopify mediante webhooks autenticados.
- Confirmar el pago únicamente mediante eventos verificados.
- Actualizar el inventario mediante transacciones de base de datos.
- Evitar movimientos duplicados mediante mecanismos de idempotencia.
- Registrar los movimientos de inventario y las discrepancias detectadas.
- Liberar las reservas correspondientes cuando una compra expire o sea cancelada.

## Fuente de información

MySQL administrará el inventario local, las reservas y el historial de movimientos de SiennaWork. Shopify proporcionará la información comercial y la confirmación de las operaciones realizadas mediante su plataforma.

La fuente de verdad definitiva del stock comercial y las reglas de reconciliación deberán acordarse durante la integración para evitar actualizaciones contradictorias o descuentos duplicados.

## Estado de implementación

Durante Sprint 1 se implementó la consulta de disponibilidad por variante, la validación de cantidades y el rechazo de solicitudes que superan las existencias disponibles.

La integración efectiva con Shopify se realizará durante Sprint 2, principalmente en las actividades S2-03, S2-06 y S2-07.