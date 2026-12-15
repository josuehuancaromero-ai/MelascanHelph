# Preparar y publicar MELASCAN

## Estado actual

El proyecto está preparado para desarrollo local, no para exponerse todavía como servicio público. El contenedor de `docker-compose.yml` y `docker-entrypoint.sh` es para desarrollo: inicia el servidor integrado de Laravel y no debe usarse como servidor de producción.

La aplicación guarda datos de salud y puede almacenar fotografías faciales. Antes de admitir pacientes reales, el responsable del servicio debe definir quién puede acceder a esos datos, cuánto tiempo se conservan, cómo se eliminan y cómo se restauran los respaldos. No subir `.env`, credenciales, la base SQLite local ni datos personales a Git o a una imagen Docker.

## Opción recomendada

Para esta aplicación se recomienda un VPS administrado por el equipo, con Ubuntu, Nginx, PHP-FPM 8.2 o superior, MySQL y HTTPS. El directorio público del servidor web debe ser exclusivamente `public/`; nunca la raíz del proyecto.

Un hosting compartido también puede servir si ofrece Laravel/PHP 8.2+, Composer, MySQL, acceso SSH y un mecanismo persistente para ejecutar `php artisan queue:work`. Confirmar estos requisitos con el proveedor antes de contratarlo.

## Preparación de producción

El autorregistro de especialistas está deshabilitado por defecto. Para probarlo en Render/staging, configura `SPECIALIST_REGISTRATION_CODE` como variable privada en el panel del proveedor. El formulario pedirá ese código, limitará los intentos y solo entonces permitirá crear una cuenta con acceso inmediato al portal. Usa un código largo y aleatorio, compártelo solo con quienes prueben y elimínalo al terminar. Es una barrera para pruebas, no verifica matrículas ni protege datos reales; no utilizar con pacientes reales.

El acceso administrativo se realiza desde `/secure-portal/admin-access-99` y el panel está protegido bajo `/secure-portal/admin-dashboard`. No se ofrece registro público de administradores: las cuentas con rol `admin` deben provisionarse por un operador autorizado. La ruta personalizada no es una medida de seguridad por sí sola; la autorización estricta por rol, la limitación de intentos y HTTPS siguen siendo obligatorios. El panel actual es solo una base de acceso y no habilita por sí mismo operaciones administrativas sobre datos clínicos.

Las cuentas nuevas de especialistas quedan en estado `pending` y no pueden entrar al portal hasta que un administrador las revise en `/secure-portal/admin-dashboard/doctors/pending`. El administrador puede aprobarlas o rechazarlas; solo las cuentas con estado `approved` podrán iniciar sesión como especialistas. Los pacientes nuevos se crean con estado `approved`. Al aplicar la migración de estado, las cuentas existentes con rol `doctor` pasan a `pending` para revisión; las demás conservan el estado `approved`.

Para probarlo en una instalación local, crea `.env` desde `.env.example`, genera `APP_KEY` con `php artisan key:generate` y cambia `SPECIALIST_SELF_REGISTRATION=false` por `SPECIALIST_SELF_REGISTRATION=true` en ese `.env`. Inicia la app en `http://127.0.0.1`; luego abre `/especialista/login` y elige **Crear cuenta de especialista**. En Render/staging, configura el código privado `SPECIALIST_REGISTRATION_CODE` en el panel del proveedor para que aparezca el botón. El enlace **Crear cuenta de paciente** lleva al registro normal. El registro profesional exige nombre, correo, matrícula y especialidad; tras enviarlo, la cuenta queda pendiente y el portal se habilita cuando un administrador la aprueba.

1. Crear un repositorio privado y subir el código, excluyendo `.env`, `vendor/`, `node_modules/`, `public/build/`, la base de datos local y cualquier imagen o archivo de paciente. Revisar `git status` y el contenido del repositorio antes del primer push.
2. Contratar el VPS/hosting y configurar un dominio. Apuntar el DNS al servidor; habilitar un certificado TLS antes de permitir inicios de sesión.
3. Crear una base MySQL de producción con un usuario exclusivo y permisos limitados a esa base. No reutilizar la base local `melascan_db` ni cargarla en el servidor como base de producción.
4. Clonar el repositorio en una ruta fuera del directorio publicado por Nginx, por ejemplo `/var/www/melascan`.
5. Instalar dependencias y compilar los recursos:

   ```sh
   composer install --no-dev --prefer-dist --optimize-autoloader
   npm ci
   npm run build
   ```

6. Crear el archivo `.env` en el servidor y configurar, como mínimo:

   ```dotenv
   APP_NAME=MELASCAN
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://TU-DOMINIO
   APP_KEY=

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=NOMBRE_DE_BASE
   DB_USERNAME=USUARIO_DE_BASE
   DB_PASSWORD=CONTRASENA_DE_BASE

   SESSION_DRIVER=database
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   FILESYSTEM_DISK=local
   ```

   Completar también la configuración de correo si se habilitan restablecimientos de contraseña o notificaciones. Mantener `.env` fuera del repositorio y con permisos de lectura solo para el usuario de la aplicación. `APP_KEY` se genera una sola vez en el servidor con `php artisan key:generate`; conservarla en respaldos seguros y no regenerarla en cada despliegue.

7. Ejecutar las migraciones y optimizar la aplicación:

   ```sh
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```

   Las migraciones crean las tablas de sesiones, caché y trabajos usadas por la configuración anterior. El `DatabaseSeeder` no crea cuentas de prueba; crear cuentas autorizadas de forma controlada y asignar el rol especialista solo a profesionales aprobados.

8. Configurar Nginx para apuntar `root` a `/var/www/melascan/public`, pasar PHP a PHP-FPM y redirigir HTTP a HTTPS. No habilitar listado de directorios ni servir `.env`, `storage/app` o el código fuente. Asignar permisos de escritura únicamente a `storage/` y `bootstrap/cache/`.
9. Ejecutar el worker de cola como servicio supervisado, no en una terminal de sesión:

   ```sh
   php artisan queue:work database --sleep=3 --tries=3 --timeout=90
   ```

   El worker es necesario para el análisis de fotografías. Configurar también el servicio de análisis `IA2` si se desea procesar imágenes; definir `IA2_URL` con una dirección privada alcanzable desde la aplicación. No exponer el puerto del servicio de análisis a Internet.
10. Configurar copias de seguridad cifradas de MySQL y de `storage/app`, probar una restauración y establecer alertas de disco, errores y trabajos fallidos. Los archivos clínicos se guardan en almacenamiento privado; no convertirlos en enlaces públicos.

## Despliegues posteriores

Después de publicar la primera versión, cada despliegue debe usar una copia de seguridad previa, actualizar el código, instalar dependencias de producción, compilar assets, ejecutar `php artisan migrate --force`, limpiar/recargar cachés (`php artisan optimize`) y reiniciar PHP-FPM y el worker (`php artisan queue:restart`). No ejecutar `migrate:fresh`, no reemplazar la base de producción y no cambiar `APP_KEY`.

## Datos locales existentes

La base local y sus usuarios no se copian automáticamente. Antes de migrar datos reales, identificar y autorizar la transferencia, usar un canal cifrado, respaldar origen/destino y verificar que los datos pertenezcan a quienes dieron permiso. Para una primera publicación es preferible iniciar con una base vacía y crear las cuentas autorizadas en producción.

## Información necesaria para hacer la publicación

Para preparar los pasos exactos del servidor necesitamos elegir:

- proveedor/plan (VPS, hosting compartido o plataforma gestionada);
- dominio que se usará y quién administra su DNS;
- si el sitio será solo una demostración o atenderá pacientes reales;
- si se necesita conservar la base SQLite local o comenzar con una base vacía;
- dónde se alojará el servicio privado `IA2` y las imágenes.

No compartir contraseñas, claves privadas, `.env` ni datos de pacientes por el chat.
