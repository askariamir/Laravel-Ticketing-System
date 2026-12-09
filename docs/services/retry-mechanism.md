# Retry mechanism

Final approval dispatches after the outer transaction commits, including bulk approval. `tickets:retry-delivery` scans approved or delivery-failed tickets in ID chunks of 100. It recovers never-attempted approvals and excludes completed tickets, future retry times and attempts less than one hour old. Jobs repeat this check under lock. A 500 or transport exception completes the job normally; business retries have no count limit.

The scheduler runs at the top of each hour with overlap prevention. A failure at 10:15 is eligible at 11:15 and will normally be picked up at 12:00. Queue delays can add time.

Run `docker compose up -d queue scheduler` after migrations. Inspect the schedule with `docker compose exec app php artisan schedule:list`; trigger an eligibility scan with `docker compose exec app php artisan tickets:retry-delivery`. Inspect processes with `docker compose logs queue scheduler`. Restart long-running workers after code changes.
