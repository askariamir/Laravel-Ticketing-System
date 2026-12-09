# Testing

Run `docker compose exec app php artisan test` for PHPUnit and `docker compose exec app vendor/bin/pint --test` for style checks. PHPUnit forces SQLite in memory and clears the connection URL. Array sessions and cache keep checks independent. Future row-lock tests require a separate MySQL test database.

PersistenceTest uses RefreshDatabase on the forced in-memory connection and a fake local disk for sample attachments. It checks database defaults, native enum casts, relationship keys, protected attributes, nullable system actors and transport failures, unique attempt numbering, and safe repeated demo seeding. Run it alone with `docker compose exec app php artisan test --filter=PersistenceTest`. The two default Laravel tests remain in the full suite.

AuthenticationTest checks registration validation, privilege escalation, password hashing, session access, login throttling, logout and all three roles. TicketPolicyTest uses Laravel Gate checks and factory records across all seven statuses, including list and attachment access. Both suites use the isolated PHPUnit environment.

TicketWorkflowServiceTest runs with plain PHPUnit across role, status and operation combinations. TicketSubmissionTest exercises authenticated multipart submissions, content and size validation, private downloads and simulated history-write failure using isolated SQLite and fake disks.

TicketReviewTest exercises the JSON endpoints with factory accounts at both levels, checks status and audit fields, and verifies that a later denial rolls back an earlier approval and its history. A stale-model test checks that the action reloads the ticket before authorizing. SQLite verifies rollback and stale-state behavior; row-lock contention is specific to MySQL.
