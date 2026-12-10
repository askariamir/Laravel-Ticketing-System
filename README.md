# Laravel Ticketing System

A user submits a ticket with a private attachment. Two administrators review it in sequence. Final approval queues delivery to a simulated external HTTP service. Owners can follow review decisions, while administrators can inspect each delivery attempt.

## Features and assignment coverage

| Requirement | Implementation | Evidence |
|---|---|---|
| Registration, session login and three roles | Shared session guard, server-assigned user role, two seeded administrators | [Authentication](docs/authentication.md), AuthenticationTest, PersistenceTest |
| Required PDF or image | Private upload, content validation, authorized download | [Application flow](docs/APPLICATION_FLOW.md), TicketSubmissionTest |
| Two review levels, rejection reasons, individual and atomic bulk decisions | TicketPolicy, enum transitions, row locks and per-ticket audit history | [Workflow](docs/ticket-workflow.md), TicketWorkflowServiceTest, TicketReviewTest |
| Interchangeable external delivery, random HTTP 200/500 | Injected strategy calls the mock HTTP receiver | [Strategies](docs/services/delivery-strategies.md), TicketDeliveryTest |
| Asynchronous delivery, hourly retries and attempt logging | Database queue, scheduled command, attempt ledger | [Retry mechanism](docs/services/retry-mechanism.md), TicketDeliveryTest |
| Owner notifications | Database notifications after committed decisions | [Notifications](docs/notifications.md), TicketBrowseTest |
| Vue lists and details inside Blade without Mix | Pinned browser build, native Fetch, paginated session-authenticated endpoints | [API](docs/API.md), TicketBrowseTest |
| MySQL migrations, factories and demo fixtures | Seven sample tickets cover all lifecycle states | [Schema](docs/database.md), PersistenceTest, clean-install rehearsal |
| Architecture, documentation and tests | Thin controllers, use-case actions, reusable services and direct Eloquent persistence | [Architecture](docs/ARCHITECTURE.md), [verification](docs/TESTING.md) |

## Technology stack and prerequisites

The verified environment uses Laravel **13.46.0**, PHP-FPM **8.4.28**, Composer **2.9.8**, PHPUnit **12.5.47**, Vue **3.5.47**, MySQL **8.4.13** and Nginx **1.28.3**. Laravel Queue and Scheduler use the framework version. Composer locks PHP packages. The MySQL 8.4 and Nginx 1.28 Alpine image tags can receive patch updates.

Install Git and Docker with Linux containers and the modern Compose plugin. The rehearsal used Docker Engine 29.8.1 and Compose 5.5.1. Allow network access for image and dependency downloads and browser access to the Vue CDN. Docker supplies PHP, Composer and MySQL. There is no Node.js build step.

## Installation and quick start

From PowerShell on a fresh checkout:

```powershell
git clone https://github.com/askariamir/Laravel-Ticketing-System.git
cd Laravel-Ticketing-System
Copy-Item .env.example .env
docker compose build app
docker compose up -d --wait mysql app
docker compose exec --user root app chown www-data:www-data vendor
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
docker compose up -d nginx queue scheduler
```

On Linux or macOS use `cp .env.example .env` for the copy step. The PHP user needs write access to storage and bootstrap/cache. Private attachments use the local disk directly. Open [the application](http://localhost:8080). MySQL listens on host loopback port 3308. For port conflicts, permissions, environment settings, logs and worker commands see [Docker operations](docs/infrastructure/docker.md).

## Default administrator accounts

| Local demo login | Password | Responsibility |
|---|---|---|
| admin1@example.com | password | First review and forwarding to Level 2 |
| admin2@example.com | password | Final review and approval for external delivery |

The regular demo accounts are user@example.com and user2@example.com with the same password. These public credentials are for local demonstration only and must never be used in production.

## Quick demonstration

1. Register a user, open **Create Ticket**, enter a title and description, and attach a PDF, JPEG, PNG or WebP up to 10 MiB. Open **Tickets** and select the new ticket.
2. Sign in as the Level 1 administrator. Approve the ticket with a reason. Its status becomes pending Level 2.
3. Sign in as the Level 2 administrator and approve with a reason. Refresh the detail page to see final approval, delivery status and attempt history.
4. The worker calls a mock service that randomly returns 200 or 500. Failure schedules eligibility one hour later. The hourly scan picks up due tickets. A delivered ticket leaves the retry set.
5. Sign back in as the owner. Open each review notification and mark it read.
6. Submit three more tickets. As Level 1, reject one with a reason and bulk approve the other two using a shared reason. Verify the rejection reason and individual histories.

## Architecture

Policies control access. Actions persist review decisions and histories in transactions. The workflow service determines legal transitions. A committed final approval starts the independent delivery process. Blade serves the page shells and Vue fetches ticket data on the same origin. See the [architecture](docs/ARCHITECTURE.md) and [end-to-end application flow](docs/APPLICATION_FLOW.md).

## Running tests

```sh
docker compose exec app vendor/bin/phpunit
docker compose exec app vendor/bin/phpunit --filter TicketDeliveryTest
docker compose exec app vendor/bin/pint --test
docker compose exec app composer validate
docker compose exec app composer audit --locked
```

PHPUnit uses isolated in-memory SQLite. Runtime migration, seeding and live HTTP checks used MySQL separately. See [testing and verification](docs/TESTING.md).

## Additional documentation

[Authorization](docs/authorization.md) · [Design decisions](docs/design-decisions.md) · [Workflow service](docs/services/ticket-workflow-service.md) · [Delivery service](docs/services/ticket-delivery-service.md)

## Known limitations

The demonstration uses local HTTP, a public Vue CDN and local private file storage. Delivery can repeat if a worker stops after remote acceptance and before local persistence. A real receiver must honor the stable idempotency key. SQLite tests do not exercise MySQL lock contention.
