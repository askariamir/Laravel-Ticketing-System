# Laravel Ticketing System

The application provides session-based registration, login and logout, a shared dashboard and the ticket persistence layer. Ticket policies define ownership and administrator review permissions. Regular users can submit tickets with one private PDF, JPEG, PNG or WebP attachment (up to 10 MiB) at [/tickets/create](http://localhost:8080/tickets/create). The dashboard confirms submission and links to the authorized download. The workflow service defines approval and delivery transitions. Administrators can approve, reject or bulk approve through the [session-authenticated review API](docs/api.md). Final Level 2 approval queues external delivery after commit. The worker records each outcome and the hourly scheduler retries eligible tickets. Browse [Tickets](http://localhost:8080/tickets) for the Vue list and detail pages. Owners receive database notifications for committed review decisions. See the [walkthrough](docs/notifications.md).

## First start on Windows

Install Docker Desktop with Linux containers and the Compose plugin. From a fresh checkout run these PowerShell commands in order. Copy the environment file and generate the key once per installation.

```powershell
Copy-Item .env.example .env
docker compose build app
docker compose up -d --wait mysql app
docker compose exec --user root app chown www-data:www-data vendor
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose up -d nginx queue scheduler
```

Open [the application](http://localhost:8080). PHP-FPM 8.4 runs Laravel 13 behind Nginx. MySQL 8.4 stores sessions, cache and queued jobs. The scheduler and worker reuse the PHP image. The local .env controls the URL, published port and database credentials. Mail goes to the Laravel log. `TICKET_DELIVERY_STRATEGY=mock` uses the mock HTTP receiver at `TICKET_DELIVERY_URL=http://nginx/mock/tickets`. See [delivery operations](docs/services/retry-mechanism.md) for worker and scheduler commands.

## Account access

Visit [Log in](http://localhost:8080/login) or [Register](http://localhost:8080/register). Both pages accept GET and POST. Signed-in accounts use GET /dashboard and its POST /logout form. The dashboard shows the account name and role.

## Local demonstration data

With the containers running, execute the following from the repository root:

```powershell
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
```

All four demonstration accounts start with the password `password`. Use these credentials only in local development.

| Email | Role |
|---|---|
| admin1@example.com | admin_level_1 |
| admin2@example.com | admin_level_2 |
| user@example.com | user |
| user2@example.com | user |

The seeder creates seven sample tickets, twenty history entries and three simulated delivery attempts. Inspect them in MySQL or DataGrip. Seeding again preserves existing ticket timelines and account passwords and restores the private sample images. The demo seeders run only in local and testing environments.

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
- [Authentication](docs/authentication.md)
- [authorization](docs/authorization.md)
- [api](docs/api.md)
- [notifications](docs/notifications.md)
- [testing](docs/testing.md)
- [design decisions](docs/design-decisions.md)
- [ticket workflow service](docs/services/ticket-workflow-service.md)
- [ticket delivery service](docs/services/ticket-delivery-service.md)
- [delivery strategies](docs/services/delivery-strategies.md)
- [retry mechanism](docs/services/retry-mechanism.md)
