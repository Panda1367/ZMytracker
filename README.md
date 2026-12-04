# ZMyTrack

ZMyTrack es una aplicación web para organizar lo que lees, ves o juegas. Cada **tracker** es una lista y cada **entrada** es un elemento de esa lista. Por ejemplo, puedes crear un tracker de series, agregar una serie y registrar en qué episodio vas.

- Usa plantillas para anime, manga, libros, películas, series y videojuegos, o crea una lista con tus propios campos.
- Registra estados, avances, reseñas y portadas según el tipo de lista.
- Consulta la actividad y las estadísticas de tu biblioteca.
- Usa la interfaz web o prueba la API de trackers y entradas desde Postman.

El proyecto utiliza Laravel 12, PHP, Blade, CSS y JavaScript. Puedes ejecutarlo con SQLite en tu computadora o con MariaDB mediante Docker.

## Descargar el proyecto

En GitHub, abre **Code → Download ZIP** y descomprime el archivo. Si ya tienes Git instalado, también puedes clonarlo desde PowerShell:

```powershell
git clone https://github.com/Panda1367/ZMytracker.git
cd ZMytracker
```

Abre PowerShell en la carpeta que contiene `artisan` y `compose.yaml`. Elige uno de los dos métodos siguientes. Ambos crean una base de datos local para esa instalación.

## Ejecutar en Windows con PHP y Composer

Necesitas **PHP 8.2 o superior**, con la extensión `pdo_sqlite` habilitada, y **Composer 2**. Comprueba que PowerShell encuentra ambos comandos con `php -v` y `composer --version`.

Si tienes XAMPP, puedes usar el PHP que trae si cumple esos requisitos. Con SQLite y el servidor de Laravel puedes dejar Apache y MySQL de XAMPP apagados. Los archivos CSS y JavaScript de ZMyTrack ya vienen en `public/`, así que puedes abrir la aplicación sin instalar Node.js.

Para una instalación nueva, ejecuta:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
if (-not (Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
php artisan migrate
php artisan serve
```

La plantilla `.env.example` ya selecciona SQLite. Abre [http://127.0.0.1:8000](http://127.0.0.1:8000). Para detener el servidor, presiona **Ctrl+C**. La próxima vez basta con ejecutar `php artisan serve` desde esa carpeta.

Si prefieres usar el MySQL o MariaDB de XAMPP, inicia ese servicio, crea una base vacía llamada `zmytrack` y configura `.env` con estos valores antes de ejecutar `php artisan migrate`. Para esta opción, PHP necesita la extensión `pdo_mysql`.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=zmytrack
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_contraseña
```

Usa el puerto y las credenciales reales de tu instalación.

## Ejecutar en Windows con Docker

Necesitas **Docker Desktop** activo con contenedores Linux. Docker Compose inicia PHP, Nginx y MariaDB con la configuración del repositorio.

1. En una instalación nueva, crea el archivo de configuración con `Copy-Item .env.example .env`. Si ya tienes un `.env` de una instalación local, úsalo como punto de partida.
2. Si `APP_KEY` está vacío, genera una clave en PowerShell y copia el resultado en esa variable de `.env`.

   ```powershell
   $appKeyBytes = New-Object byte[] 32
   [System.Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($appKeyBytes)
   'base64:' + [Convert]::ToBase64String($appKeyBytes)
   ```

3. En `.env`, define tus propias contraseñas en `DOCKER_DB_PASSWORD` y `DOCKER_DB_ROOT_PASSWORD`. Guarda ese archivo solo en tu computadora.
4. Inicia los contenedores y crea las tablas.

   ```powershell
   docker compose up --build --wait
   docker compose exec app php artisan migrate
   ```

5. Abre [http://127.0.0.1:8080](http://127.0.0.1:8080).

Usa `docker compose stop` para detener la aplicación y `docker compose start` para volver a iniciarla. Los datos de MariaDB se guardan en un volumen de Docker.

## Probar la aplicación

1. Crea un tracker, por ejemplo **Mis series**.
2. Agrega una entrada y actualiza su estado o avance.
3. Recarga la página y verifica que el cambio quedó guardado.

Para probar la API, importa `ZMyTrack.postman_collection.json` en Postman y establece la variable `baseUrl` en `http://127.0.0.1:8000` para PHP local o `http://127.0.0.1:8080` para Docker. Puedes empezar con `GET /api/trackers`.

Con PHP y Composer instalados, también puedes ejecutar las pruebas automatizadas con `php artisan test`. La configuración de pruebas usa SQLite en memoria.

## Archivos principales

| Archivo o carpeta | Contenido |
| --- | --- |
| `routes/web.php` | Rutas de la interfaz web |
| `routes/api.php` | Rutas de la API |
| `resources/views/` | Pantallas de la aplicación en Blade |
| `public/css/` y `public/js/` | Estilos y scripts de la interfaz |
| `database/migrations/` | Definición de las tablas |
| `compose.yaml` y `Dockerfile` | Configuración para ejecutar el proyecto con Docker |
