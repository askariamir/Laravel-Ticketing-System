# Architecture

Phase 1 uses Laravel's default routes, Blade, Eloquent and framework migrations. Planned modules use thin controllers, Form Requests, Policies and API Resources around actions and services. Events and listeners will isolate notifications from transactional decisions.

Phase 2 adds App\\Models\\Ticket, TicketStatusHistory and TicketDeliveryAttempt. User owns tickets and can act on status entries. Models define persistence casts, relationships and mass-assignment boundaries. Only title and description are fillable on tickets. Trusted code assigns ownership, attachment metadata and workflow fields explicitly. Audit models use Laravel's default guarded attributes. Future TicketWorkflowService will own transition decisions.
