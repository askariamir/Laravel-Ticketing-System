# Database

MySQL stores the development data. The original framework migrations provide users, password resets, sessions, cache and locks, jobs, batches and failed jobs. Phase 2 adds the role column in its own migration and creates three business tables.

```mermaid
erDiagram
    users ||--o{ tickets : owns
    users o|--o{ ticket_status_histories : acts
    tickets ||--o{ ticket_status_histories : records
    tickets ||--o{ ticket_delivery_attempts : logs
```

## Business columns

Each table has an auto-incrementing unsigned bigint primary key named `id`. Foreign keys use the same integer type. All timestamps are UTC. The Laravel timezone is UTC and application MySQL sessions use the +00:00 offset.

| Table | Columns | Meaning |
|---|---|---|
| users | name, email, password | Display name, unique login email and password hash from the framework schema. |
| users | email_verified_at, remember_token, created_at, updated_at | Framework verification, persistent login and lifecycle fields. |
| users | role | VARCHAR, default user. UserRole casts user, admin_level_1 and admin_level_2. |
| tickets | user_id | Required owner referencing users.id. |
| tickets | title, description | Short title and full request text. |
| tickets | attachment_path, attachment_name, attachment_mime_type | Required private disk key, display filename and media type for one attachment. |
| tickets | status | Current TicketStatus value, default pending_level_1. |
| tickets | next_retry_at, delivered_at | Nullable retry eligibility time and confirmed delivery time. |
| tickets | created_at, updated_at | Creation and latest modification. |
| ticket_status_histories | ticket_id, actor_id | Required ticket and optional user. A null actor represents a system event. |
| ticket_status_histories | from_status, to_status | Previous and resulting TicketStatus. A null previous status identifies the initial entry. |
| ticket_status_histories | reason, created_at | Optional decision explanation and event time. Future approval and rejection requests must supply a reason. |
| ticket_delivery_attempts | ticket_id, attempt_number | Ticket and unsigned sequential attempt number within that ticket. |
| ticket_delivery_attempts | successful, http_status | Boolean outcome and nullable unsigned small integer response code. A transport failure can have no response. |
| ticket_delivery_attempts | response_message | Nullable HTTP reply message, including on success. |
| ticket_delivery_attempts | error_message, duration_ms, attempted_at | Optional diagnostic text, optional unsigned elapsed milliseconds and required attempt timestamp. |

TicketStatus maps to VARCHAR throughout: pending_level_1, pending_level_2, rejected_level_1, rejected_level_2, approved, delivery_failed and delivered. Eloquent casts these strings to backed enums. Raw SQL writers are responsible for valid values.

## Indexes and retention

- tickets(user_id, created_at) supports owner lists in time order. tickets(status, next_retry_at) supports both status filters and due-time ranges.
- ticket_status_histories(ticket_id, created_at) supports chronological history. Use id as a tie breaker when timestamps coincide. MySQL also indexes the actor foreign key.
- UNIQUE ticket_delivery_attempts(ticket_id, attempt_number) prevents duplicate numbers and supports ordered attempt history.
- All business foreign keys restrict deletion. Referenced owners, administrators and tickets remain available for historical attribution. System actions intentionally start with a null actor.
- History and attempt rows are append-only by application convention. Both omit updated_at. The schema provides referential integrity; database administrators retain the ability to edit records. There is no soft deletion or automatic purge.
- Test factories can build each model independently. TicketFactory::withStatus sets retry and delivery timestamps for the requested status. DemoTicketSeeder supplies complete historical timelines and local PNG files for the seven demonstration tickets.
