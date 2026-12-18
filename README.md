#  Vecindar

Plataforma web de gestión comunitaria desarrollada para optimizar la administración, la transparencia y la coordinación en las **Juntas de Vecinos**. Su objetivo principal es centralizar la gestión de usuarios, recursos y trámites comunitarios bajo una interfaz moderna, limpia y altamente accesible.

---

## Capturas de pantalla

### Página de bienvenida

![Página de bienvenida de Vecindar](public/screenshots/bienvenida.png)

### Inicio de sesión

![Inicio de sesión de Vecindar](public/screenshots/login.png)

### Escritorio administrativo - Administrador Central

![Escritorio administrativo de Vecindar](public/screenshots/escritorio.png)

### Escritorio según el rol

La vista del escritorio cambia según el tipo de usuario. El administrador central dispone de la gestión completa, la directiva administra los recursos de su organización y los vecinos y voluntarios tienen acceso a las funciones correspondientes a su participación comunitaria.

#### Administrador central

![Escritorio del administrador central](public/screenshots/escritorio-admin-central.png)

#### Directiva

![Escritorio de la directiva](public/screenshots/escritorio-directiva.png)

#### Vecino

![Escritorio del vecino](public/screenshots/escritorio-vecino.png)

#### Voluntario

![Escritorio del voluntario](public/screenshots/escritorio-voluntario.png)

---

## Estructura del Proyecto

A continuación se detalla la organización general de los directorios y archivos principales del repositorio:

```text
Plataforma-Postulacion-Proyectos-Concursables-JDV/
├── app/                  # Contiene la lógica principal de la aplicación (Modelos, Controladores, Recursos de Filament)
├── bootstrap/            # Archivos de arranque del framework e inicio de la aplicación
├── config/               # Archivos de configuración general del sistema Laravel
├── database/             # Migraciones, seeders y fábricas de bases de datos
├── public/               # Punto de entrada público (assets, imágenes, archivo index.php)
├── resources/            # Vistas Blade, recursos sin compilar (CSS, JS)
├── routes/               # Definición de rutas web, API y canales
├── storage/              # Archivos compilados, registros de logs y almacenamiento local
├── tests/                # Pruebas automatizadas (Unitarias y de características)
├── .editorconfig         # Configuración de estilos de código para editores
├── .env.example          # Plantilla de variables de entorno
├── .gitattributes        # Atributos específicos para el control de versiones Git
├── .gitignore            # Archivos y carpetas ignorados por Git
├── LICENSE               # Términos de la Licencia MIT del proyecto
├── README.md             # Documentación principal del repositorio
├── artisan               # Interfaz de línea de comandos de Laravel
├── composer.json         # Dependencias y configuración de PHP (Composer)
├── composer.lock         # Versiones exactas instaladas de las dependencias PHP
├── package.json          # Dependencias de Node.js y scripts de compilación de assets
├── phpunit.xml           # Configuración para las pruebas con PHPUnit
└── vite.config.js        # Configuración del empaquetador de assets Vite

```

## Instalación y ejecución

### Ejecutar con Docker

Se requiere Docker Desktop con Docker Compose habilitado. Desde la raíz del proyecto:

1. Copiar el archivo de entorno de ejemplo si todavía no tienes uno:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
```

Antes de iniciar Docker, define `BOOTSTRAP_ADMIN_PASSWORD` en `.env`. Este archivo está ignorado por Git; no copies esa contraseña a archivos versionados. El administrador se crea al iniciar la aplicación, después de que MariaDB esté disponible y las migraciones hayan terminado; no se crea durante la construcción de la imagen.

2. Construir la imagen:

```powershell
docker compose build
```

Si `APP_KEY` no tiene valor en `.env`, genera una clave:

```powershell
docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show
```

Copia la clave generada en la línea `APP_KEY` de `.env`.

3. Iniciar los servicios:

```powershell
docker compose up -d
```

4. Ver el resultado final del arranque y la cuenta:

```powershell
docker compose logs --tail=50 app
```

La página pública queda en <http://localhost:8000> y el panel administrativo en <http://localhost:8000/admin>.
Compose espera a que MariaDB esté saludable antes de iniciar la aplicación, y verifica la ruta `/up` del contenedor web.
La base de datos y los archivos subidos persisten en volúmenes de Docker al detener los contenedores.
Para detener los servicios usa `docker compose down`. **No uses `docker compose down -v` salvo que quieras eliminar también esos datos.**
Laravel y las traducciones integradas de Filament se configuran en español (`es`) de forma predeterminada. Las etiquetas escritas directamente por la aplicación deben traducirse en sus vistas o recursos por separado.

La configuración predeterminada es para revisión local; cambia las contraseñas predeterminadas antes de usarla en un entorno compartido o público. Puedes definir `DOCKER_DB_DATABASE`, `DOCKER_DB_USERNAME`, `DOCKER_DB_PASSWORD` y `DOCKER_DB_ROOT_PASSWORD` en `.env` para personalizar MariaDB sin reutilizar las variables locales de XAMPP. Las migraciones se aplican al iniciar el contenedor. Los datos de la base XAMPP no se copian automáticamente. Si la cuenta inicial ya existe, se conserva sin alterar su contraseña o rol.

### Instrucciones de uso local

1. Instalar las dependencias de PHP:
```bash
composer install
```
2. Configurar el entorno:

* Duplica el archivo de ejemplo como .env.

* Configura las credenciales de tu base de datos local en el archivo .env:

```bash
APP_NAME=Laravel
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost

APP_LOCALE=en
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=en_US

APP_MAINTENANCE_DRIVER=file
# APP_MAINTENANCE_STORE=database

# PHP_CLI_SERVER_WORKERS=4

BCRYPT_ROUNDS=12

LOG_CHANNEL=stack
LOG_STACK=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=debug

DB_CONNECTION=sqlite
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=laravel
# DB_USERNAME=root
# DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=database

CACHE_STORE=database
# CACHE_PREFIX=

MEMCACHED_HOST=127.0.0.1

REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=log
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=
AWS_USE_PATH_STYLE_ENDPOINT=false

VITE_APP_NAME="${APP_NAME}"

```
3. Generar la llave de la aplicación:
```bash
php artisan key:generate
```

4. Ejecutar las migraciones de la base de datos:
```bash
php artisan migrate
```
5. Crear el usuario administrador para Filament:
```bash
php artisan make:filament-user
```
(Aquí te pedirá que te pongas un nombre de usuario, email y contraseña)

6. Iniciar el servidor de desarrollo:
```bash
php artisan serve
```
7. Acceder a la plataforma:
Abre tu navegador y entra a: http://localhost:8000/admin

##  Tecnologías

El proyecto está construido utilizando el **TALL Stack** y herramientas modernas de desarrollo web:

* **Backend:** [Laravel](https://laravel.com/) (Framework PHP robusto y seguro).
* **Panel de Administración:** [FilamentPHP v3](https://filamentphp.com/) (Interfaz de administración basada en TALL).
* **Frontend / Dinamismo:** Livewire & Alpine.js (para interfaces reactivas sin la complejidad de una SPA completa).
* **Estilos:** Tailwind CSS (Diseño adaptable, limpio y moderno).
* **Base de Datos:** MySQL (gestionado mediante XAMPP).
* **Control de Versiones:** Git & GitHub (bajo flujo de trabajo GitHub Flow).

---

##  Características Principales

* **Panel de Control Administrativo:** Interfaz centralizada para directivos y administradores mediante Filament.
* **Gestión de Vecinos y Roles:** Control de cuentas de usuario, autoridades vecinales y voluntarios.
* **Enfoque en Accesibilidad:** Diseño pensado para ser intuitivo y accesible para líderes comunitarios de distintas edades.
* **Arquitectura Escalable:** Estructura modular basada en buenas prácticas de ingeniería de software.

## Pruebas automatizadas

Las pruebas siguen las categorías del taller: Pest para pruebas unitarias aisladas y de integración, y Symfony Panther para los flujos E2E en un navegador Chrome real. Las pruebas de integración usan SQLite en memoria; E2E prepara una base SQLite temporal y levanta su propio servidor local.

Después de instalar las dependencias con Composer, descarga el ChromeDriver compatible con el Chrome instalado:

```powershell
php vendor/bin/bdi detect drivers
```

Ejecuta cada suite desde la raíz del proyecto:

```powershell
php artisan test:unit
php artisan test:feature
php artisan test:e2e
```

También puedes usar la forma nativa con suite explícita:

```powershell
php artisan test --suite=Unit
php artisan test --suite=Feature
php artisan test --suite=E2E
```

Para correr todas las suites:

```powershell
php artisan test:all
# o la forma nativa
php artisan test
```

La salida muestra el nombre de la suite actual y luego Pest/ PHPUnit imprime cada test que se está ejecutando en tiempo real.

Las pruebas E2E guardan capturas de los formularios y resultados en `storage/app/e2e-screenshots/`. Requieren Google Chrome instalado; no es necesario iniciar Apache, MySQL ni `php artisan serve`.

**Cobertura actual:**

- **Unitarias (4):** normalización de rol; identificación del administrador central; normalización del estado de proyecto; autorización de actualización según organización.
- **Integración (4 endpoints):** inicio `GET /`; redirección `GET /register`; cierre de sesión `GET /salir`; descarga de certificado `GET /vecinos/{id}/certificado`, incluidos rechazos por titularidad y estado pendiente.
- **E2E (2 flujos):** inicio de sesión y creación de proyecto; inicio de sesión y reporte de emergencia. Ambos se ejecutan en Chrome real mediante Panther y verifican los datos persistidos.

---

##  Requisitos del Sistema

Antes de clonar e instalar el proyecto en tu entorno local, asegúrate de contar con lo siguiente:

* **PHP:** Versión `8.2` o superior.
* **Composer:** Administrador de dependencias de PHP.
* **XAMPP** (o entorno equivalente con Apache y MySQL).
* **Extensiones de PHP habilitadas:** `intl` y `zip`.

---

##  Guía de Instalación Local

Sigue estos pasos para poner en marcha el entorno de desarrollo en tu computador:

1. **Clonar el repositorio:**
   ```bash
   git clone [https://github.com/tu-usuario/tu-repositorio.git](https://github.com/tu-usuario/tu-repositorio.git)
   cd Plataforma-Postulacion-Proyectos-Concursables-JDV
   ```

## Licencia
Este proyecto está bajo la Licencia MIT. Consulta el archivo [](LICENSE) para más detalles.

Copyright (c) 2026 Rodriu12 

## Autor
Proyecto desarrollado en el contexto académico de ingeniería, enfocado en dar solución digital a las necesidades de las organizaciones comunitarias por lo tanto su copia debe ser informada al autor de este proyecto. Esta prohibida estrictamente la copia o comercializacion de este software sin el permiso del autor.