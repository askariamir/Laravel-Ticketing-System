# Retry mechanism

Planned. Persist every attempt and the next eligible time. A scheduler will redispatch failed tickets hourly until success. Prevent overlapping attempts and ensure repeated requests cannot deliver a successful ticket twice.
