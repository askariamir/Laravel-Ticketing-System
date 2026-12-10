# Testing and final verification

Run these commands from the repository root with the app service running.

```sh
docker compose exec app vendor/bin/phpunit
docker compose exec app vendor/bin/phpunit --filter TicketSubmissionTest
docker compose exec app vendor/bin/pint --test
docker compose exec app composer validate
docker compose exec app composer audit --locked
```

PHPUnit forces an in-memory SQLite connection and clears the database URL. Tests use array sessions and cache, factories and fake file storage where needed. Keep development MySQL separate from test resets.

| Area | Coverage |
|---|---|
| Unit | TicketWorkflowServiceTest checks role/status combinations and terminal states. DeliveryResultTest checks success classification. |
| Identity and persistence | AuthenticationTest exercises registration, login throttling, session access and privilege escalation. PersistenceTest checks casts, relationships and repeatable fixtures. |
| Uploads and authorization | TicketSubmissionTest covers MIME, size, database limits, private downloads and cleanup after rollback. TicketPolicyTest checks ownership and both review levels. |
| Review and notifications | TicketReviewTest covers reasons, stale decisions, audit records, atomic bulk rollback and committed side effects. TicketBrowseTest covers notification ownership and read actions. |
| Delivery | TicketDeliveryTest uses deterministic outcomes and controlled time for exceptions, attempt logging, retry eligibility, duplicate jobs and dispatch after review. |
| Internal API | TicketBrowseTest exercises visibility, status filtering, pagination, detail fields and administrator-only attempt history. |

## Verification on 10 December 2026

- **Automated:** PHPUnit 12.5.47 passed all 99 tests with 513 assertions after correcting multibyte description validation. Pint passed on 83 files. Composer validation passed. Composer audit reported no known advisories for the lock file.
- **Fresh Docker installation:** An isolated checkout used its own Compose project, MySQL and vendor volumes, with a different loopback HTTP port. The image built, Composer installed the lock file, key generation, migrations and demo seeding succeeded, all five services started, the login page returned 200 and the scheduler listed the hourly retry command. The corrected request was copied into that installation before the passing suite. The correction changes neither installation nor schema.
- **Live HTTP and MySQL:** The earlier review exercised registration, login, private PNG uploads, listing, Level 1 bulk review, Level 2 approval and rejection, owner notifications, a forbidden cross-owner detail request and a queued HTTP 500 attempt. Deterministic tests cover successful delivery and retry timing. SQLite does not validate MySQL lock contention.
- **Interactive browser:** The final click-through remains unverified. Follow the [quick demonstration](../README.md#quick-demonstration). Confirm Vue loads from the CDN, pagination and filtering work, confirmation dialogs guard review submissions, the owner can download an attachment and read notifications, and an administrator can inspect delivery attempts after refreshing.
