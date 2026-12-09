# Ticket delivery service

`DeliverTicketJob` carries only the ticket ID and uses per-ticket overlap middleware. `TicketDeliveryService::deliver` locks that ticket row, rechecks eligibility and holds the lock across the bounded HTTP call. It saves the numbered attempt, status, timestamps and system history in one transaction. This deliberately trades a short per-ticket lock for simple serialization. Successful delivery is terminal; failure preserves final approval in history and makes the ticket eligible for retry, not review.

HTTP replies record their status and message. Connection exceptions have no HTTP status; diagnostics record the exception type without potentially sensitive exception text. A worker crash before the local commit can leave an unrecorded remote attempt; real receivers need idempotency.
