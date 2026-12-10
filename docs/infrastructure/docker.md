# Local Docker environment

Compose provides one private default network. Nginx publishes 127.0.0.1:8080, mounts public read-only and sends only the front controller to app:9000. PHP-FPM serves HTTP requests through FastCGI. The queue runs queue:work and the scheduler runs schedule:work. All three PHP services run as www-data with the repository mounted at /var/www/html. This shares vendor, private storage and bootstrap/cache. Windows Docker Desktop mediates access through the host account's filesystem permissions.

MySQL stores data in the project-scoped mysql-data volume. Its health check opens a TCP connection using the application database and credentials. Use mysql:3306 inside Compose. From the host use `docker compose exec mysql mysql -u ticketing -p ticketing`. MySQL initializes credentials only on first use of a new volume.

Follow the first-start commands in the [README](../../README.md). Start workers after migrations. Both use an init process, restart unless stopped and allow 75 seconds for shutdown. The worker timeout is 60 seconds. The hourly scheduler dispatches eligible delivery jobs; the database queue worker executes each once. See [retry operations](../services/retry-mechanism.md).

For a 502, inspect `docker compose logs app nginx`. For database startup problems inspect `docker compose ps` and check that .env matches the existing volume credentials. For write errors check Docker Desktop access to the project folder and the host ACL on storage and bootstrap/cache. Change APP_PORT and APP_URL together if 8080 is occupied.

This setup assumes a trusted developer workstation. Bind mounts, debug output, local HTTP and demonstration credentials are development settings. Use `docker compose down` to remove this project's containers while retaining database data.

## PhpStorm interpreter

Composer dependencies live on the shared Linux `php-vendor` volume to avoid Windows bind-mount overhead on each PHP request. Application code, storage and bootstrap/cache remain in the checkout. The first-install ownership command in the README applies only to the dependency directory; run Composer as the ordinary app user. For PhpStorm indexing, keep a host copy: run `docker compose cp app:/var/www/html/vendor/. ./vendor/` after installing or changing dependencies (create the local vendor directory first if missing). The containers use the volume, not that indexing copy.

In Settings > Build, Execution, Deployment > Docker, add a Docker Desktop connection and verify it succeeds. In Settings > PHP, open CLI Interpreter, add a remote interpreter and select Docker Compose. Choose this repository's compose.yaml and the app service. Use /usr/local/bin/php and the existing-container lifecycle. Verify that the project root maps to /var/www/html. For Composer select this interpreter and /usr/local/bin/composer. PhpStorm can index vendor directly in the checkout.

If an install is interrupted, rerun `docker compose exec app composer install` to finish from composer.lock.

Docker-staged source files can retain Linux ownership metadata on a Windows bind mount. If Pint reports a specific file is unwritable, inspect its mode with `docker compose exec app ls -ln config/services.php`. For a scaffold file owned by root, use `docker compose exec --user root app chown www-data:www-data config/services.php` once for the affected file and rerun Pint as the ordinary app user.

DataGrip on Windows connects to 127.0.0.1:3308 using the database name and credentials from .env. Docker publishes this port on loopback only.

## Environment and daily operations

APP_URL and APP_PORT control the public address. DB_HOST=mysql and DB_PORT=3306 address MySQL inside Compose. DB_DATABASE, DB_USERNAME and DB_PASSWORD initialize a new volume. APP_KEY secures Laravel sessions and encrypted data. SESSION_DRIVER, CACHE_STORE and QUEUE_CONNECTION use database storage. FILESYSTEM_DISK selects the default disk and MAIL_MAILER defaults to log. TICKET_DELIVERY_STRATEGY=mock sends HTTP requests to TICKET_DELIVERY_URL=http://nginx/mock/tickets on the Compose network. Keep .env private and reserve APP_DEBUG=true for local development.

```sh
docker compose up -d
docker compose ps
docker compose logs --tail=100 app nginx mysql queue scheduler
docker compose exec app php artisan queue:restart
docker compose exec app php artisan schedule:list
docker compose exec app php artisan tickets:retry-delivery
docker compose stop
```

The retry command dispatches only eligible tickets. The worker's restart policy starts it again after a graceful queue restart. If Vue pages stay blank, check the browser's network panel for the pinned CDN script and the authenticated API response.

**Destructive operations:** Adding --volumes to docker compose down deletes this project's MySQL and dependency volumes. Artisan migrate:fresh drops database tables. Neither command belongs in routine setup or troubleshooting.
