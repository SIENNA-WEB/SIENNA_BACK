# Administración de imágenes

- Formatos aceptados: JPG, JPEG, PNG y WebP.
- Tamaño máximo: 5 MB.
- Dimensiones máximas: 4096 x 4096 píxeles.
- Almacenamiento: disco public de Laravel.
- Los nombres de archivo se generan automáticamente.
- Solo los administradores pueden gestionar imágenes.
- Los archivos inválidos reciben HTTP 422.
- Los archivos compartidos no se eliminan mientras
  exista otro registro que los utilice.
- Si falla el registro de una nueva imagen en BD,
  se elimina el archivo recién subido.
- Ejecutar php artisan storage:link para servir imágenes.