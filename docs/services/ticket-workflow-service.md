# Ticket workflow service

TicketWorkflowService computes the next TicketStatus without accessing the database. approve(status, role) and reject(status, role) require the administrator assigned to the current pending level. deliveryResult(status, successful) maps an external outcome to the resulting status. Invalid operations throw InvalidTicketTransitionException. canReview(status, role) exposes the shared eligibility predicate to TicketPolicy.

The policy authorizes the caller. Future review actions will validate reasons, lock the ticket, invoke the service, and persist the result and audit entry in one transaction. Delivery workers and review endpoints are planned. See the [transition diagram](../ticket-workflow.md).
