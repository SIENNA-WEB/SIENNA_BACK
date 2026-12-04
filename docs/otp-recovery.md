# S2-19 — Recuperación mediante OTP

## Proveedor propuesto

Twilio Verify mediante SMS y llamada telefónica.

## Implementación

- Servicio de comunicación con el proveedor.
- Validación de correo electrónico, canal y código OTP.
- Variables de entorno para las credenciales.
- Protección de rutas mediante rate limiting.
- Respuestas controladas cuando la recuperación no está disponible.

## Configuración de seguridad propuesta

- Código de seis dígitos.
- Vigencia local de cinco minutos.
- Máximo de cinco intentos de verificación.
- Máximo de tres solicitudes cada quince minutos.
- Uso exclusivo del teléfono previamente verificado.
- Autorización de recuperación temporal y de un solo uso.

## Pendientes

- Configurar una cuenta autorizada del proveedor.
- Verificar costos y restricciones del entorno de pruebas.
- Implementar la verificación de titularidad del teléfono.
- Integrar los límites específicos y la expiración de solicitudes.
- Integrar la autorización OTP con el restablecimiento de contraseña.
- Obtener evidencia de recepción real por SMS y llamada.

## Estado

Implementación parcial. La recuperación OTP permanece deshabilitada hasta cumplir los requisitos de seguridad e integración externa.