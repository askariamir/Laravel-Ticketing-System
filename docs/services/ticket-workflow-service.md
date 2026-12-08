# Ticket workflow service

Planned. TicketWorkflowService will enforce level, current status and required reason inside a transaction with row locks. Bulk approval will call the individual transition logic in one transaction. Any invalid item will roll back the batch.
