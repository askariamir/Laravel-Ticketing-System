# Architecture

Phase 1 uses Laravel's default routes, Blade, Eloquent and framework migrations. Planned modules use thin controllers,
Form Requests, Policies and API Resources around actions and services. Events and listeners will isolate notifications
from transactional decisions.

Phase 2 adds App\\Models\\Ticket, TicketStatusHistory and TicketDeliveryAttempt. User owns tickets and can act on status
entries. Models define persistence casts, relationships and mass-assignment boundaries. Only title and description are
fillable on tickets. Trusted code assigns ownership, attachment metadata and workflow fields explicitly. Audit models
use Laravel's default guarded attributes. TicketWorkflowService owns transition decisions.

Phase 3 adds guest-only registration and login, a shared authenticated dashboard and POST logout. Form Requests handle
input validation. The session guard authenticates all roles. TicketPolicy and the visibleTo query scope define future
ticket access.

AuthenticationService handles regular-user provisioning and throttled credential checks using Eloquent and Laravel's web
guard. Form Requests validate input. Controllers manage the HTTP session lifecycle and redirects.

CreateTicketAction stores a private upload and persists the authenticated owner's ticket and its initial history
together. TicketController handles the redirect and authorized download. See [ticket routes](api.md)
and [workflow service](services/ticket-workflow-service.md).

TicketReviewController delegates to ApproveTicketAction, RejectTicketAction and BulkApproveTicketsAction. The individual
actions share the transaction, policy check, workflow call and history write in ReviewTicketAction. Bulk approval calls
the individual approval action within one outer transaction.
