# Ticket delivery service

Planned. SendTicketToWebService will delegate to TicketDeliveryService. The service will claim eligible tickets, invoke the configured strategy with a stable idempotency key and persist the outcome and attempt record.
