# Servicios Valensa en Laravel

## Preparación

Usa una copia de la base del administrador y de storage/app/public. Conserva el APP_KEY de esa instalación y la configuración de Filament, permisos y TomatoPHP. El sitio usa las fotos de productos del disco público y el precio pro_precio_venta_max. Solo publica registros activos con fotos y movimientos. El saldo incluye entradas y devoluciones menos salidas y ventas. En la ficha pública se muestra la disponibilidad. Los precios internos y costos quedan fuera de la consulta.

En la copia local, instala las dependencias de composer.lock y configura .env antes de levantar el sitio. Usa APP_URL=http://127.0.0.1:8000 y el comando php artisan serve. Con el administrador anterior al día solo se necesita esta migración adicional.

```bash
composer install
php artisan config:clear
php artisan migrate --path=database/migrations/2026_12_18_000001_add_valensa_slugs.php
php artisan storage:link
php artisan serve
```

Ejecuta storage:link únicamente si falta el enlace. La migración agrega productos.slug con índice único y genera los enlaces de los productos existentes. Evita altas durante el cambio. Los registros nuevos reciben su slug desde Eloquent. Los cambios de nombre mantienen la URL. Si haces importaciones directas por SQL, incluye slugs únicos.

El formulario usa MAIL_*, EMAIL_TO_ADDRESS y las claves de reCAPTCHA v2 con casilla RECAPTCHA_SITE_KEY y RECAPTCHA_SECRET_KEY. Registra el dominio principal en reCAPTCHA. Si faltan las claves o el destinatario, se ofrecen correo y WhatsApp. Las consultas de estudios usan el 3186 2624 y el catálogo usa el 5368 2021. Los datos se tomaron de la portada anterior. Confirma los destinatarios antes de publicar.

## Cambio en cPanel después del merge

1. Respalda ambos sitios, la base y las fotografías. Mantén el administrador anterior disponible mientras validas la copia en un dominio de pruebas. Verifica el directorio de trabajo con pwd y git status antes del pull.
2. Coloca el repositorio en ~/admin-valensa fuera de public_html. Si tu ruta es distinta, adapta el archivo de entrada. Conserva el .env del administrador y todos los archivos de storage. Revisa que los enlaces copiados no apunten al subdominio antiguo.
3. En .env configura APP_URL=https://serviciosvalensa.com, APP_ENV=production, APP_DEBUG=false y SESSION_SECURE_COOKIE=true. Elimina PANEL_DOMAIN y las referencias al subdominio antiguo de SESSION_DOMAIN y ASSET_URL. Asigna una cookie de sesión exclusiva para Valensa. Mantén los roles originales.
4. En una ventana de mantenimiento y con respaldo, ejecuta en el repositorio actualizado los siguientes comandos. Confirma que no haya cambios locales pendientes.

```bash
cd ~/admin-valensa
git pull --ff-only origin main &&
composer install --no-dev --prefer-dist --optimize-autoloader &&
php artisan config:clear &&
php artisan route:clear &&
php artisan migrate --force --path=database/migrations/2026_12_18_000001_add_valensa_slugs.php &&
php artisan view:clear &&
php artisan config:cache
```

5. Si puedes elegir la raíz web, usa ~/admin-valensa/public. Si está fija en ~/public_html, retira la página anterior a un respaldo privado y conserva .well-known y las directivas PHP de cPanel. Integra las reglas de public/.htaccess y crea public_html/index.php con este contenido.

```php
<?php
require dirname(__DIR__).'/admin-valensa/public/index.php';
```

6. Para public_html fijo, crea los enlaces de carpetas donde todavía no exista un archivo ni un enlace con el mismo nombre. No crees una carpeta física llamada admin. Si el proveedor no admite enlaces, publica las carpetas de recursos mediante copia y mantén sincronizadas las imágenes.

```bash
cd ~/public_html
for folder in site css js img images; do
    ln -s "$HOME/admin-valensa/public/$folder" "$folder"
done
ln -s "$HOME/admin-valensa/storage/app/public" storage
```

7. Comprueba que /site/bootstrap.min.css y /site/logo.png devuelvan archivos con contenido. Prueba el catálogo, una ficha real, WhatsApp, la entrega de correo, el ingreso de cada rol y la descarga de un reporte permitido. Las URLs /livewire/update, /admin/manifest.json y /admin/worker deben llegar a Laravel. Revisa el logo y los iconos de TomatoPHP.
8. Para revertir, restablece el sitio, el subdominio y la configuración previos. El administrador anterior puede ignorar la columna slug. Si se generan altas con el código anterior, completa los slugs faltantes antes de intentar publicar de nuevo.

## PWA del administrador

Solo las páginas Filament registran el worker. La ruta /admin/manifest.json usa la configuración de TomatoPHP con start_url, scope e id fijados en /admin. Define los accesos rápidos como rutas internas que empiecen por /admin/. No vuelvas a publicar el worker de raíz del paquete. El worker actual solo interviene en navegaciones del panel y muestra una pantalla de reconexión si falla la red. No guarda información de clientes, ventas ni respuestas autenticadas para uso fuera de línea.

El cambio de subdominio implica un origen distinto. Conserva cualquier trabajo pendiente, prueba el acceso en https://serviciosvalensa.com/admin y comprueba que el teléfono permite instalar la nueva PWA. Una vez verificado el cambio, retira la instalación anterior. Las sesiones del subdominio no se migran. No hace falta reinstalar TomatoPHP ni ejecutar su instalador.

## Verificación

Ejecuta php vendor/bin/phpunit en desarrollo. La prueba de concurrencia usa MySQL local desechable y solo se activa con VALENSA_TEST_MYSQL=1. Las otras pruebas de datos usan SQLite en memoria. El sitio usa Bootstrap local y Alpine incluido en Livewire para la navegación móvil, la galería y las funciones del navegador. El buscador, la paginación y el formulario son componentes Livewire. Las llamadas del frontend a /API/productos/buscar y /API/contacto/enviar se reemplazaron por acciones de Livewire. Si hay clientes externos, revisa sus integraciones antes del cambio.

Fotografías y logotipo del repositorio valensa. Iconos de redes de Font Awesome Free 6.7.2, CC BY 4.0, con atribución en los SVG originales.
