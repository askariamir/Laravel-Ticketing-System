# Ticket workflow

Creation persists PENDING_LEVEL_1 and an initial history entry with the owner as actor and a null previous status. The service implements the following transitions. Review endpoints and delivery processing are planned.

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
