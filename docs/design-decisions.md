# Design decisions

One PHP image keeps Artisan, FPM and background processes on the same runtime. MySQL provides durable jobs, sessions and
cache. Bind-mounted dependencies support PhpStorm indexing. Delivery will use Strategy because the interchangeable
component is delivery behavior. Eloquent handles persistence directly.

Restrictive foreign keys retain audit attribution. Nullable actor and HTTP response fields represent system events and
transport failures. Composite indexes serve list and retry queries without duplicating their leading columns. The schema
keeps enum values portable across MySQL and SQLite.

Demo accounts are keyed by email and validated against the expected role. A conflicting role aborts seeding. Each sample
ticket uses a reserved private attachment path and a transaction that locks its owner before checking for an existing
fixture. This avoids duplicate timelines during reseeding without adding fixture identifiers to the production schema.
Fixed UTC fixture times make historical examples reproducible; the failed sample is already eligible for a future retry
worker.

The three roles share one session guard and dashboard. Review-level visibility follows the existing sequential statuses.
The view and download abilities reuse the list query to keep record access consistent. Resource policies will guard
ticket operations when those routes are introduced.

A database transaction covers ticket and history creation. The filesystem is outside that transaction, so the action
removes the newly stored file if persistence throws. A process crash between storage and commit can still leave an
orphan. Stored names are generated independently of the original filename. The server detects MIME types and uses the
original name only for the authorized download. Nginx allows 12 MiB multipart bodies and passes a 10 MiB file limit and
12 MiB POST limit to PHP-FPM.

Synchronous bulk review acquires row locks by ascending primary key to reduce deadlock risk. Nested Laravel transactions
on the same connection let the batch reuse individual approval without committing any item early. A second request
checks current state under the lock, so it cannot approve the same level twice.
