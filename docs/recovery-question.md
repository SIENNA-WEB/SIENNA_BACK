# S2-20 — Pregunta de recuperación

## Objetivo

Evaluar la incorporación de una pregunta de seguridad como mecanismo complementario para la recuperación de cuentas.

## Estado actual

El sistema dispone de recuperación de contraseña mediante correo electrónico, utilizando tokens temporales de un solo uso y revocación de sesiones después del cambio de contraseña.

## Propuesta

En caso de requerirse una pregunta de seguridad, esta deberá utilizarse exclusivamente como mecanismo complementario de verificación, después de validar un token de recuperación.

La respuesta a la pregunta no permitirá restablecer una contraseña de manera independiente.

## Medidas de seguridad

- Almacenar las respuestas mediante hashing seguro.
- No devolver las respuestas mediante la API.
- Limitar los intentos de verificación.
- Validar previamente la autorización de recuperación.
- Invalidar la autorización después de utilizarla.
- Evitar el registro de respuestas en los logs del sistema.
- Revocar las sesiones después del restablecimiento de contraseña.

## Alternativa propuesta

Conservar la recuperación mediante correo electrónico como mecanismo principal y evitar las preguntas de seguridad debido al riesgo de respuestas predecibles o públicamente conocidas.

## Estado de la actividad

Pendiente de validación docente. La implementación de la pregunta de recuperación queda condicionada a la aprobación de los requisitos y del flujo de seguridad propuesto.