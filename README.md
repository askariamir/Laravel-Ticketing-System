# Laravel Ticketing System

Phase 1 provides a Docker-based Laravel development environment, a Blade landing page and the framework database tables. The planned application lets users submit private attachments and track tickets through two administrative approval levels. Bulk decisions, database notifications and asynchronous HTTP delivery with hourly retries are planned. The Level 1 and Level 2 administrator accounts and demo credentials will be created during the authentication phase.

## First start on Windows

Install Docker Desktop with Linux containers and the Compose plugin. From a fresh checkout run these PowerShell commands in order. Copy the environment file and generate the key once per installation.

```powershell
Copy-Item .env.example .env
docker compose build app
docker compose up -d --wait mysql app
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose up -d nginx queue scheduler
```

Open [the application](http://localhost:8080). PHP-FPM 8.4 runs Laravel 13 behind Nginx. MySQL 8.4 stores sessions, cache and queued jobs. The scheduler and worker reuse the PHP image. The local .env controls the URL, published port and database credentials. Mail goes to the Laravel log. TICKET_DELIVERY_STRATEGY and TICKET_DELIVERY_URL reserve the HTTP integration settings for the delivery phase.

## Daily development

```powershell
docker compose up -d
docker compose exec app php artisan migrate:status
docker compose exec app composer install
docker compose exec app php artisan test
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/pint
docker compose stop
```

## Documentation

- [Docker architecture and troubleshooting](docs/infrastructure/docker.md)
- [architecture](docs/architecture.md)
- [database](docs/database.md)
- [ticket workflow](docs/ticket-workflow.md)
- [authorization](docs/authorization.md)
- [api](docs/api.md)
- [notifications](docs/notifications.md)
- [testing](docs/testing.md)
- [design decisions](docs/design-decisions.md)
- [ticket workflow service](docs/services/ticket-workflow-service.md)
- [ticket delivery service](docs/services/ticket-delivery-service.md)
- [delivery strategies](docs/services/delivery-strategies.md)
- [retry mechanism](docs/services/retry-mechanism.md)
