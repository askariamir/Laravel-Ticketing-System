# Application flow

## From registration to submission

Registration validates identity and password, assigns the regular user role on the server and starts a regenerated session. Both administrator levels use the same login. Seeders provision the demonstration administrators. Regular users see their own tickets, Level 1 sees all tickets and Level 2 sees tickets that reached Level 2. Attachment downloads use the same visibility rule. Notification reads are scoped to the signed-in recipient.

A regular user submits a title (255 characters), description (65,535 bytes) and one PDF, JPEG, PNG or WebP (10 MiB maximum). StoreTicketRequest checks file content and original filename length. CreateTicketAction generates a private storage path, then inserts the ticket and its initial history in one transaction. The owner is the actor, the previous status is null and the resulting status is pending Level 1. On a database exception the action deletes the stored upload. An abrupt process exit between writing the file and committing can leave an orphan.

## State transitions

| Current status | Operation | Actor | Result |
|---|---|---|---|
| pending_level_1 | Approve | Level 1 | pending_level_2 |
| pending_level_1 | Reject | Level 1 | rejected_level_1 |
| pending_level_2 | Approve | Level 2 | approved |
| pending_level_2 | Reject | Level 2 | rejected_level_2 |
| approved | Delivery succeeds | Worker | delivered |
| approved | Delivery fails | Worker | delivery_failed |
| delivery_failed | Retry succeeds | Worker | delivered |
| delivery_failed | Retry fails | Worker | delivery_failed |

```mermaid
stateDiagram-v2
    [*] --> PENDING_LEVEL_1
    PENDING_LEVEL_1 --> PENDING_LEVEL_2: Level 1 approves
    PENDING_LEVEL_1 --> REJECTED_LEVEL_1: Level 1 rejects
    PENDING_LEVEL_2 --> APPROVED: Level 2 approves
    PENDING_LEVEL_2 --> REJECTED_LEVEL_2: Level 2 rejects
    APPROVED --> DELIVERED: Delivery succeeds
    APPROVED --> DELIVERY_FAILED: Delivery fails
    DELIVERY_FAILED --> DELIVERED: Retry succeeds
    DELIVERY_FAILED --> DELIVERY_FAILED: Retry fails
    REJECTED_LEVEL_1 --> [*]
    REJECTED_LEVEL_2 --> [*]
    DELIVERED --> [*]
```

TicketWorkflowService rejects undefined transitions. TicketPolicy checks the caller's authority. Approval and rejection require a nonblank reason of at most 2,000 characters. The action reloads the record under a row lock and persists the old status, new status, actor, reason and time with the ticket update. Bulk approval sorts 1–100 distinct IDs and reuses individual approval in one outer transaction. If any selection fails, every change in that batch rolls back.

## External delivery

1. Final Level 2 approval commits the approved state. An after-commit job puts the ticket ID on the database queue.
2. The worker takes a per-ticket overlap lock. TicketDeliveryService locks the ticket row and checks eligibility again, including for delayed or duplicate jobs.
3. The injected strategy POSTs the ID, title and description with the stable header `Idempotency-Key: ticket-{id}`. The mock HTTP endpoint randomly returns 200 or 500.
4. The service records the attempt number, timestamp, duration, HTTP status, response and any error. A transport exception produces a failed attempt with a null HTTP status. Attempt, ticket timestamps and system history are persisted together.
5. Success sets delivered_at and clears the retry time. Failure preserves final approval and sets next_retry_at one hour ahead. The overlap-protected hourly command scans approved and delivery_failed tickets in chunks of 100. It excludes delivered tickets, successful attempts, attempts within the last hour and future retry times. It also picks up approved tickets with no attempt.
6. The next hourly scan dispatches eligible jobs. A failure at 10:15 is eligible at 11:15 and normally picked up at 12:00. Retries continue until success. A crash after remote acceptance and before local commit can repeat the HTTP call. Exactly-once effects depend on the receiver honoring the idempotency key.

## Owner notifications

Each committed review emits TicketReviewed. NotifyTicketOwner sends a database notification containing the ticket ID, title, resulting status, message and rejection reason when applicable. Bulk approval produces one notification per ticket. Delivery retries do not notify owners. Final approval means the ticket is eligible for delivery. The inbox displays recent notifications, unread count and detail links. Reading one or all updates the recipient's read_at timestamps.

## Class reference

| Source | Responsibility |
|---|---|
| [AuthenticationService](../app/Services/AuthenticationService.php) | Regular account creation and throttled login |
| [TicketPolicy](../app/Policies/TicketPolicy.php) | Visibility, downloads and review permissions |
| [CreateTicketAction](../app/Actions/Tickets/CreateTicketAction.php) | Private upload and initial history |
| [TicketWorkflowService](../app/Services/TicketWorkflowService.php) | Valid transitions |
| [ReviewTicketAction](../app/Actions/Tickets/ReviewTicketAction.php), [BulkApproveTicketsAction](../app/Actions/Tickets/BulkApproveTicketsAction.php) | Locked decisions and atomic batches |
| [DeliverTicketJob](../app/Jobs/DeliverTicketJob.php), [TicketDeliveryService](../app/Services/TicketDeliveryService.php) | Worker execution and persistence of outcomes |
| [RetryTicketDelivery](../app/Console/Commands/RetryTicketDelivery.php) | Dispatch eligible tickets |
| [NotifyTicketOwner](../app/Listeners/NotifyTicketOwner.php) | Deliver review notifications |
| [TicketResource](../app/Http/Resources/TicketResource.php), [Vue interface](../public/js/tickets.js) | Data contract and interactive browsing |
