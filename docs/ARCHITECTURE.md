# Architecture

The application is a Laravel monolith with one database and three PHP processes. The following diagram follows a review request through its committed side effects.

```mermaid
flowchart LR
    Browser[Blade and embedded Vue] --> Web[Session and CSRF middleware]
    Web --> Controller[Controllers and Form Requests]
    Controller --> Policy[TicketPolicy]
    Controller --> Read[Eloquent visibility query and TicketResource]
    Controller --> Action[Ticket actions]
    Action --> Policy
    Action --> Workflow[TicketWorkflowService]
    Action --> DB[(MySQL)]
    Action --> Event[After-commit TicketReviewed]
    Event --> Listener[NotifyTicketOwner]
    Listener --> DB
    Action --> Job[After-commit delivery job]
    Scheduler[Hourly retry command] --> Job
    Job --> Delivery[TicketDeliveryService]
    Delivery --> Strategy[TicketDeliveryStrategy]
    Strategy --> Mock[Mock HTTP endpoint]
    Delivery --> DB
```

## Responsibilities and design decisions

- Routes group browser and internal JSON operations under the same web session and CSRF middleware. Controllers delegate validation to Form Requests and use-case orchestration to actions. TicketResource limits the fields returned to Vue. The server applies TicketPolicy on every protected operation.
- TicketWorkflowService makes transition decisions using PHP enums independently of HTTP and storage. Eloquent models provide casts, relationships and visibility/retry scopes. One persisted lifecycle enum represents both review and delivery milestones. The API derives separate approval and delivery labels so a failed delivery still shows final approval.
- BulkApproveTicketsAction calls individual approval under one outer transaction. Sorted row locks serialize competing decisions and history writes. Notifications and jobs run after commit so a failed batch cannot produce either side effect.
- Laravel's database queue shares the existing MySQL infrastructure. The hourly command controls business retries so an HTTP failure can be recorded and deferred without consuming repeated worker attempts. Database notifications give owners a durable inbox using the same infrastructure.
- Embedded Vue adds interactive lists and review forms while Blade retains navigation and authentication. Same-origin sessions support both HTML and JSON without a second authentication system. Attachments stay outside the web root and pass through the download policy.
- SQLite keeps tests isolated and repeatable. A separate Docker rehearsal exercises MySQL migrations, fixtures and runtime connectivity. MySQL concurrency requires independent verification.

## Strategy and SOLID in practice

TicketWorkflowService has one responsibility: determine a legal next status. TicketDeliveryService handles attempts and persistence through Eloquent and depends on the small TicketDeliveryStrategy contract for the remote operation. MockTicketDeliveryStrategy executes an actual HTTP request. The mock receiver selects the random outcome.

To introduce another delivery behavior, implement the contract, return DeliveryResult and set TICKET_DELIVERY_STRATEGY to the implementation's fully qualified class name. AppServiceProvider resolves the configured class, with `mock` selecting the built-in strategy. Restart long-running workers after changing configuration. This extends delivery without changing job or retry logic. An adapter could wrap a vendor SDK inside that strategy. A repository would abstract persistence, which is a different responsibility.

See [application flow](APPLICATION_FLOW.md), [schema](database.md) and [design decisions](design-decisions.md).
