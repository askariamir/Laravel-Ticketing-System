# Delivery strategies

Planned. Bind TicketDeliveryStrategy through configuration. HttpDeliveryStrategy calls the internal mock endpoint, which will randomly return 200 or 500. FakeDeliveryStrategy supplies deterministic outcomes in tests. Both return a DeliveryResult DTO.
