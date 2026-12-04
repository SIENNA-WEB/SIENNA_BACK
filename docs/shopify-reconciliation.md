# Conciliación y cancelaciones de Shopify

## Objetivo

Verificar la consistencia entre los pedidos registrados en Laravel y las operaciones comerciales realizadas en Shopify.

## Estados y reservas

- **Pendiente de pago:** el inventario permanece reservado temporalmente.
- **Pago rechazado:** el pedido permanece pendiente hasta que se confirme el pago o expire la reserva.
- **Checkout abandonado:** al vencer la reserva, el pedido se cancela y se libera el inventario.
- **Pago confirmado:** se descuenta definitivamente el inventario mediante el procesamiento del webhook.
- **Cancelación antes del pago:** se libera la reserva sin descontar existencias.
- **Cancelación después del pago:** requiere revisión manual.

## Comandos de operación

```bash
php artisan shopify:reconcile-orders
php artisan shopify:reconcile-orders --days=30
php artisan shopify:reconcile-orders --ref=UUID
php artisan reservations:expire
php artisan shopify:process-webhooks
```

## Procedimiento ante inconsistencias

1. Identificar el pedido mediante su referencia.
2. Consultar su estado financiero en Shopify.
3. Revisar los pagos y webhooks registrados en Laravel.
4. Verificar las reservas y movimientos de inventario.
5. Determinar la causa de la inconsistencia antes de realizar modificaciones.

## Cancelaciones y reembolsos

Las cancelaciones y reembolsos posteriores al pago deberán gestionarse mediante Shopify Admin por personal autorizado.

El operador deberá verificar el estado del pago, la entrega del pedido y la necesidad de reincorporar productos al inventario.

El backend no realiza reembolsos automáticos ni reincorpora automáticamente existencias de pedidos pagados.

## Limitaciones

- La conciliación es de solo lectura.
- Los pedidos sin identificador de Shopify requieren búsqueda adicional.
- No se modifican automáticamente los estados financieros.
- No existe una API propia de reembolsos automáticos.
- Los pagos recibidos después del vencimiento de una reserva requieren revisión manual.

## Seguridad

Las consultas utilizan Shopify Admin API mediante credenciales almacenadas en variables de entorno. Las credenciales no deben incluirse en el repositorio ni en los registros de operación.