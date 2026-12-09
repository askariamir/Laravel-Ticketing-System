# Delivery strategies

`TicketDeliveryStrategy::deliver(Ticket): DeliveryResult` separates interchangeable delivery behavior from persistence.
The default `MockTicketDeliveryStrategy` posts ID, title and description (never a private attachment path) through
Nginx. The stateless mock receiver randomly returns 200 or 500 with a JSON message and has no external side effects.
HTTP redirects are disabled and requests time out after five seconds.

To replace it, implement the contract and set `TICKET_DELIVERY_STRATEGY` to the implementation’s fully qualified class
name. Restart the worker after changing configuration. The real receiver must honor the stable
`Idempotency-Key: ticket-{id}` across retries: a remote acceptance and a local database commit cannot be made atomic.
