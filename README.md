# SiennaWork — Backend

## Descripción

Backend de SiennaWork, plataforma web de comercio
electrónico para una tienda de ropa con compra en línea
y recolección de pedidos en sucursal (pickup).

Este repositorio contendrá la API y la lógica de negocio.

## Tecnologías

- Laravel 13
- PHP 8.4
- Composer
- MySQL (integración pendiente)

## Arquitectura

El proyecto utiliza dos repositorios independientes:

- SIENNA_FRONT: aplicación Angular.
- SIENNA_BACK: API y lógica de negocio Laravel.

El backend gestionará autenticación, permisos, productos,
variantes, inventario, pedidos pickup y pagos.

## Instalación local

Requisitos:
- PHP 8.4
- Composer

Instalar dependencias:

composer install

Crear el archivo de configuración local:

cp .env.example .env

Generar la clave de aplicación:

php artisan key:generate

Iniciar el servidor de desarrollo:

php artisan serve

Dirección local:

http://127.0.0.1:8000

## Estado actual

- [x] Proyecto Laravel creado.
- [x] Servidor local ejecutado correctamente.
- [x] Configuración inicial de Git.
- [ ] Configuración de MySQL.
- [ ] Implementación de endpoints API.
- [ ] Integración con Angular.
- [ ] Pruebas funcionales.

## Proyecto académico

Universidad Tecnológica de Torreón
Formulación de Proyectos de Tecnología
Equipo 3 — Unidad 2