# Authorization

Laravel discovers TicketPolicy by convention. Authentication identifies the caller. The guest and auth middleware govern entry to the forms and dashboard. All roles use the same routes. The policy defines ticket permissions for current and planned endpoints.

| Ability | Regular user | Level 1 administrator | Level 2 administrator |
|---|---|---|---|
| viewAny | Own list | Level 1 review list | Level 2 review list |
| view / downloadAttachment | Owned tickets | All seven current statuses | pending_level_2, rejected_level_2, approved, delivery_failed, delivered |
| create | Yes | No | No |
| approve / reject | No | pending_level_1 only | pending_level_2 only |
| bulkApprove | No | Eligible for Level 1 batch | Eligible for Level 2 batch |

Future lists must apply Ticket::visibleTo($user). The view policy uses that same query and restricts it to the requested primary key. Attachment downloads delegate to view. Administrative visibility follows the review level as a whole, including earlier decisions made by another administrator of that level. In the agreed sequential workflow the current status identifies which levels a ticket has reached.

The bulk ability is a class-level entry check. A future bulk action must additionally authorize approve on **every** selected ticket under its transaction and fail the whole batch if any item is ineligible. TicketWorkflowService will enforce transitions against locked rows. Policies perform permission checks only. Creation and attachment download routes enforce these policies. Review and bulk operations are planned.

Public registration accepts only validated identity and password fields. The server assigns UserRole::USER. Role assignment and ownership fields are guarded on their respective models.
